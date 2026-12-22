<?php
/**
 * RSS & Atom Feed Parser & Cache Service
 * Fetches, normalizes, and caches live news articles from feed_sources
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/SupabaseFeedService.php';

class RssFeedService {

    private static $cacheDir = __DIR__ . '/cache';
    private static $cacheTtl = 1800; // 30 minutes (cron refreshes feeds periodically; web stays fast)

    /**
     * Get articles for a given group key
     *
     * @param string $groupKey
     * @param bool $forceRefresh
     * @param int $maxSources
     * @param bool $skipOgEnrich
     * @return array
     */
    public static function getGroupArticles($groupKey = 'tech-business', $forceRefresh = false, $maxSources = 4, $skipOgEnrich = false) {
        if (!file_exists(self::$cacheDir)) {
            @mkdir(self::$cacheDir, 0777, true);
        }

        $safeGroupKey = preg_replace('/[^a-zA-Z0-9_\-]/', '', $groupKey);
        if (empty($safeGroupKey)) {
            $safeGroupKey = 'tech-business';
        }

        $cacheFile = self::$cacheDir . '/rss_' . $safeGroupKey . '.json';

        // Return from cache if fresh (within cacheTtl) and not forced refresh
        $isFresh = file_exists($cacheFile) && (time() - filemtime($cacheFile) < self::$cacheTtl);
        if (!$forceRefresh && $isFresh) {
            $content = @file_get_contents($cacheFile);
            $cached = $content ? json_decode($content, true) : null;
            if (is_array($cached) && !empty($cached)) {
                return self::normalizeArticles($cached);
            }
        }

        // Prevent thundering herd: if another PHP process is already refreshing this group, return stale cache immediately
        $lockFile = self::$cacheDir . '/refresh_' . $safeGroupKey . '.lock';
        $lockFp = @fopen($lockFile, 'c+');
        if ($lockFp && !@flock($lockFp, LOCK_EX | LOCK_NB)) {
            @fclose($lockFp);
            if (file_exists($cacheFile)) {
                $content = @file_get_contents($cacheFile);
                $cached = $content ? json_decode($content, true) : null;
                if (is_array($cached) && !empty($cached)) {
                    return self::normalizeArticles($cached);
                }
            }
        }

        try {
        // Fetch active feed sources for this group from Supabase
        $allSources = SupabaseFeedService::getFeedSources($safeGroupKey, true);
        if (empty($allSources) && $safeGroupKey !== 'tech-business') {
            // Fallback to active sources across all groups if none for this group
            $allSources = SupabaseFeedService::getFeedSources(null, true);
        }

        $sourcesToFetch = array_slice($allSources, 0, $maxSources);
        $articles = [];

        // Parallel fetch using curl_multi only if supported and permitted by hosting environment
        if (self::isCurlMultiAvailable() && count($sourcesToFetch) > 1) {
            try {
                $articles = self::fetchParallelFeeds($sourcesToFetch, $safeGroupKey);
            } catch (\Throwable $e) {
                $articles = [];
            }
        }

        // If parallel fetch is disabled or returned empty, fallback to sequential fetch (max 2 sources for speed)
        if (empty($articles)) {
            foreach (array_slice($sourcesToFetch, 0, 2) as $src) {
                if (empty($src['url']) || (isset($src['is_active']) && !$src['is_active'])) continue;
                try {
                    $items = self::fetchAndParseFeed($src, $safeGroupKey);
                    if (!empty($items)) {
                        $articles = array_merge($articles, $items);
                    }
                } catch (\Throwable $e) {}
            }
        }

        // Deduplicate articles by unique link or id
        $uniqueArticles = [];
        $seen = [];
        foreach ($articles as $art) {
            $dedupKey = !empty($art['link']) ? $art['link'] : ($art['id'] ?? '');
            if (!isset($seen[$dedupKey])) {
                $seen[$dedupKey] = true;
                $uniqueArticles[] = $art;
            }
        }
        $articles = $uniqueArticles;

        // Fallback 1: If no articles fetched live (e.g. offline/network blocked on InfinityFree), return stale cache
        if (empty($articles) && file_exists($cacheFile)) {
            $content = @file_get_contents($cacheFile);
            $cached = $content ? json_decode($content, true) : null;
            if (is_array($cached) && !empty($cached)) {
                return self::normalizeArticles($cached);
            }
        }

        // Fallback 2: Extract matching group articles from aggregated cache file if available
        if (empty($articles)) {
            $aggFile = self::$cacheDir . '/rss_all_aggregated.json';
            if (file_exists($aggFile)) {
                $content = @file_get_contents($aggFile);
                $aggCached = $content ? json_decode($content, true) : null;
                if (is_array($aggCached) && !empty($aggCached)) {
                    $matchedFromAgg = [];
                    foreach ($aggCached as $art) {
                        if (($art['group_key'] ?? '') === $safeGroupKey) {
                            $matchedFromAgg[] = $art;
                        }
                    }
                    if (!empty($matchedFromAgg)) {
                        return self::normalizeArticles($matchedFromAgg);
                    }
                }
            }
        }

        // Enrich articles with real og:image from the publisher's webpage if image is missing
        if (!$skipOgEnrich && !empty($articles)) {
            self::enrichArticlesWithOgImages($articles, 8);
        }

        // Sort strictly by publication timestamp descending (latest news first)
        usort($articles, function($a, $b) {
            return ($b['pub_date'] ?? 0) - ($a['pub_date'] ?? 0);
        });

        // Save to cache
        if (!empty($articles)) {
            @file_put_contents($cacheFile, json_encode($articles, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        return self::normalizeArticles($articles);
        } finally {
            if (!empty($lockFp)) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

    /**
     * Get aggregated articles from ALL active groups, sorted by pub_date descending
     *
     * @param bool $forceRefresh
     * @param int $maxTotal
     * @param bool $skipOgEnrich
     * @return array
     */
    public static function getAllArticles($forceRefresh = false, $maxTotal = 80, $skipOgEnrich = false) {
        if (!file_exists(self::$cacheDir)) {
            @mkdir(self::$cacheDir, 0777, true);
        }

        $cacheFile = self::$cacheDir . '/rss_all_aggregated.json';

        // Return from cache if fresh (within cacheTtl) and not forced refresh
        $isFresh = file_exists($cacheFile) && (time() - filemtime($cacheFile) < self::$cacheTtl);
        if (!$forceRefresh && $isFresh) {
            $content = @file_get_contents($cacheFile);
            $cached = $content ? json_decode($content, true) : null;
            if (is_array($cached) && !empty($cached)) {
                return self::normalizeArticles($cached);
            }
        }

        // Prevent concurrent full-aggregation stampedes on shared hosting
        $aggLockFile = self::$cacheDir . '/refresh_all.lock';
        $aggLockFp = @fopen($aggLockFile, 'c+');
        if ($aggLockFp && !@flock($aggLockFp, LOCK_EX | LOCK_NB)) {
            @fclose($aggLockFp);
            if (file_exists($cacheFile)) {
                $content = @file_get_contents($cacheFile);
                $cached = $content ? json_decode($content, true) : null;
                if (is_array($cached) && !empty($cached)) {
                    return self::normalizeArticles($cached);
                }
            }
        }

        try {
        $groups = SupabaseFeedService::getFeedGroups(true);
        if (empty($groups)) {
            $groups = SupabaseFeedService::getDefaultFeedGroups();
        }

        $allArticles = [];
        $seen = [];

        if (self::isCurlMultiAvailable()) {
            // Single parallel curl_multi batch across ALL active groups (~3-5s total for all 19 categories)
            $allSources = SupabaseFeedService::getFeedSources(null, true);
            $sourcesByGroup = [];
            foreach ($allSources as $src) {
                $gk = (string)($src['group_key'] ?? '');
                if ($gk !== '') {
                    $sourcesByGroup[$gk][] = $src;
                }
            }

            $batchSources = [];
            $groupsNeedingFetch = [];
            foreach ($groups as $g) {
                $gKey = $g['key'];
                $gCacheFile = self::$cacheDir . '/rss_' . preg_replace('/[^a-zA-Z0-9_\-]/', '', $gKey) . '.json';
                $gFresh = !$forceRefresh && file_exists($gCacheFile) && (time() - filemtime($gCacheFile) < self::$cacheTtl);
                if ($gFresh) {
                    $gCached = json_decode((string)@file_get_contents($gCacheFile), true);
                    if (is_array($gCached) && !empty($gCached)) {
                        foreach (array_slice($gCached, 0, 8) as $art) {
                            $dedupKey = !empty($art['link']) ? $art['link'] : ($art['id'] ?? '');
                            if (!isset($seen[$dedupKey])) {
                                $seen[$dedupKey] = true;
                                if (empty($art['group_key'])) $art['group_key'] = $gKey;
                                if (empty($art['group_label'])) $art['group_label'] = $g['label'];
                                $allArticles[] = $art;
                            }
                        }
                        continue;
                    }
                }
                $groupsNeedingFetch[$gKey] = $g;
                foreach (array_slice($sourcesByGroup[$gKey] ?? [], 0, 2) as $src) {
                    $batchSources[] = ['source' => $src, 'group_key' => $gKey];
                }
            }

            if (!empty($batchSources)) {
                $fetchedByGroup = self::fetchParallelFeedsBatch($batchSources);
                foreach ($groupsNeedingFetch as $gKey => $g) {
                    $groupArts = $fetchedByGroup[$gKey] ?? [];
                    if (!empty($groupArts)) {
                        usort($groupArts, function ($a, $b) {
                            return ($b['pub_date'] ?? 0) - ($a['pub_date'] ?? 0);
                        });
                        if (!$skipOgEnrich) {
                            self::enrichArticlesWithOgImages($groupArts, 4);
                        }
                        $gCacheFile = self::$cacheDir . '/rss_' . preg_replace('/[^a-zA-Z0-9_\-]/', '', $gKey) . '.json';
                        @file_put_contents($gCacheFile, json_encode($groupArts, JSON_UNESCAPED_UNICODE), LOCK_EX);

                        foreach (array_slice($groupArts, 0, 8) as $art) {
                            $dedupKey = !empty($art['link']) ? $art['link'] : ($art['id'] ?? '');
                            if (!isset($seen[$dedupKey])) {
                                $seen[$dedupKey] = true;
                                if (empty($art['group_key'])) $art['group_key'] = $gKey;
                                if (empty($art['group_label'])) $art['group_label'] = $g['label'];
                                $allArticles[] = $art;
                            }
                        }
                    }
                }
            }
        } else {
            foreach ($groups as $g) {
                $gKey = $g['key'];
                $gLabel = $g['label'];
                try {
                    $groupArts = self::getGroupArticles($gKey, $forceRefresh, 2, $skipOgEnrich);
                    if (!empty($groupArts)) {
                        $slice = array_slice($groupArts, 0, 8);
                        foreach ($slice as $art) {
                            $dedupKey = !empty($art['link']) ? $art['link'] : ($art['id'] ?? '');
                            if (!isset($seen[$dedupKey])) {
                                $seen[$dedupKey] = true;
                                if (empty($art['group_key'])) $art['group_key'] = $gKey;
                                if (empty($art['group_label'])) $art['group_label'] = $gLabel;
                                $allArticles[] = $art;
                            }
                        }
                    }
                } catch (\Throwable $e) {}
            }
        }

        // --- RESILIENT FALLBACKS FOR RESTRICTED HOSTS (e.g. InfinityFree) ---
        // 1. Fallback to stale aggregated cache file if live aggregation returned nothing
        if (empty($allArticles) && file_exists($cacheFile)) {
            $content = @file_get_contents($cacheFile);
            $cached = $content ? json_decode($content, true) : null;
            if (is_array($cached) && !empty($cached)) {
                return self::normalizeArticles($cached);
            }
        }

        // 2. If aggregated cache is missing or empty, search and merge all individual group caches
        if (empty($allArticles) && file_exists(self::$cacheDir)) {
            $cacheFiles = glob(self::$cacheDir . '/rss_*.json');
            if (!empty($cacheFiles)) {
                foreach ($cacheFiles as $f) {
                    if (basename($f) === 'rss_all_aggregated.json') continue;
                    $content = @file_get_contents($f);
                    $items = $content ? json_decode($content, true) : null;
                    if (is_array($items) && !empty($items)) {
                        foreach (array_slice($items, 0, 8) as $item) {
                            $dedupKey = !empty($item['link']) ? $item['link'] : ($item['id'] ?? '');
                            if (!isset($seen[$dedupKey])) {
                                $seen[$dedupKey] = true;
                                $allArticles[] = $item;
                            }
                        }
                    }
                }
            }
        }

        // 3. Emergency fallback if server has no cache files or network is fully blocked
        if (empty($allArticles)) {
            $allArticles = self::getFallbackEmergencyArticles();
        }

        // Sort strictly by publication timestamp descending (latest news first)
        usort($allArticles, function($a, $b) {
            return ($b['pub_date'] ?? 0) - ($a['pub_date'] ?? 0);
        });

        if (count($allArticles) > $maxTotal) {
            $allArticles = array_slice($allArticles, 0, $maxTotal);
        }

        if (!empty($allArticles)) {
            @file_put_contents($cacheFile, json_encode($allArticles, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        return self::normalizeArticles($allArticles);
        } finally {
            if (!empty($aggLockFp)) {
                @flock($aggLockFp, LOCK_UN);
                @fclose($aggLockFp);
            }
        }
    }

    /**
     * Find a single article by ID or link, searching preferred group cache or all cached feeds
     *
     * @param string $id
     * @param string|null $groupKey
     * @return array|null
     */
    public static function findArticleById($id, $groupKey = null) {
        if (empty($id)) return null;
        $id = trim($id);

        // 1. If groupKey is provided, check that group cache first
        if (!empty($groupKey)) {
            $articles = self::getGroupArticles($groupKey, false);
            foreach ($articles as $art) {
                if (($art['id'] ?? '') === $id || ($art['link'] ?? '') === $id) {
                    self::enrichArticleDetail($art);
                    $normalized = self::normalizeArticles([$art]);
                    return $normalized[0] ?? $art;
                }
            }
        }

        // 2. Search all existing cache files in self::$cacheDir
        if (file_exists(self::$cacheDir)) {
            $files = glob(self::$cacheDir . '/rss_*.json');
            if ($files) {
                foreach ($files as $file) {
                    $content = @file_get_contents($file);
                    if (!$content) continue;
                    $cached = json_decode($content, true);
                    if (is_array($cached)) {
                        foreach ($cached as $art) {
                            if (($art['id'] ?? '') === $id || ($art['link'] ?? '') === $id) {
                                self::enrichArticleDetail($art);
                                $normalized = self::normalizeArticles([$art]);
                                return $normalized[0] ?? $art;
                            }
                        }
                    }
                }
            }
        }

        // 3. Fallback: Search in default group
        $fallbackArticles = self::getGroupArticles('tech-business', false);
        foreach ($fallbackArticles as $art) {
            if (($art['id'] ?? '') === $id || ($art['link'] ?? '') === $id) {
                self::enrichArticleDetail($art);
                $normalized = self::normalizeArticles([$art]);
                return $normalized[0] ?? $art;
            }
        }

        return null;
    }

    /**
     * Fetch rich article details (lead paragraphs, meta description, full text, embedded video) from source link if needed
     *
     * @param array $article
     * @return void
     */
    public static function enrichArticleDetail(array &$article) {
        // First extract any video already present in RSS raw_content / description / link
        if (empty($article['video_url'])) {
            $fromCache = self::extractVideoFromText(
                ($article['raw_content'] ?? '') . ' ' . ($article['description'] ?? ''),
                $article['link'] ?? ''
            );
            if (!empty($fromCache['video_url'])) {
                self::applyVideoInfo($article, $fromCache);
            }
        }

        $link = $article['link'] ?? '';
        if (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) {
            return;
        }

        // Skip Google News redirects
        if (strpos($link, 'news.google.com') !== false) {
            return;
        }

        $hasParagraphs = !empty($article['paragraphs']) && is_array($article['paragraphs']) && count($article['paragraphs']) >= 2;
        $hasVideo = !empty($article['video_url']);
        if ($hasParagraphs && $hasVideo) {
            return;
        }

        // Return cached enriched detail if available (6h TTL) to avoid repeated scraping by bots
        $detailCacheKey = md5($link);
        $detailCacheFile = self::$cacheDir . '/detail_' . $detailCacheKey . '.json';
        if (file_exists($detailCacheFile) && (time() - filemtime($detailCacheFile) < 21600)) {
            $cachedDetail = json_decode((string)@file_get_contents($detailCacheFile), true);
            if (is_array($cachedDetail)) {
                if (!empty($cachedDetail['video_url']) && empty($article['video_url'])) {
                    self::applyVideoInfo($article, $cachedDetail);
                }
                if (!empty($cachedDetail['image']) && empty($article['image'])) {
                    $article['image'] = $cachedDetail['image'];
                }
                if (!empty($cachedDetail['paragraphs'])) {
                    $article['paragraphs'] = $cachedDetail['paragraphs'];
                }
                if (!empty($cachedDetail['full_text'])) {
                    $article['full_text'] = $cachedDetail['full_text'];
                }
                if (!empty($cachedDetail['lead_summary'])) {
                    $article['lead_summary'] = $cachedDetail['lead_summary'];
                }
                return;
            }
        }

        if (!function_exists('curl_init')) return;

        $ch = curl_init($link);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $html = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!$html || $httpCode >= 400) return;

        // 0. Extract embedded video from source webpage if missing
        if (empty($article['video_url'])) {
            $videoFromPage = self::extractVideoFromHtmlPage($html, $link);
            if (!empty($videoFromPage['video_url'])) {
                self::applyVideoInfo($article, $videoFromPage);
            }
        }

        // 1. og:image if empty
        if (empty($article['image']) || !filter_var($article['image'], FILTER_VALIDATE_URL)) {
            if (preg_match('/<meta\s+property=["\']og:image["\']\s+content=["\']([^"\']+)["\']/i', $html, $m)) {
                $img = trim($m[1]);
                if (filter_var($img, FILTER_VALIDATE_URL)) {
                    $article['image'] = $img;
                }
            }
        }

        if ($hasParagraphs) {
            return;
        }

        // 2. og:description or meta description
        $ogDesc = '';
        if (preg_match('/<meta\s+(?:property=["\']og:description["\']|name=["\']description["\'])\s+content=["\']([^"\']+)["\']/i', $html, $m)) {
            $ogDesc = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
            $ogDesc = trim(preg_replace('/\s+/', ' ', strip_tags($ogDesc)));
        }

        // 3. Extract readable paragraphs from <article> or body
        $paragraphs = [];
        $searchHtml = $html;
        if (preg_match('/<article[^>]*>(.*?)<\/article>/is', $html, $artMatch)) {
            $searchHtml = $artMatch[1];
        }
        // Remove noise tags
        $searchHtml = preg_replace('/<(script|style|nav|header|footer|aside|noscript|figure|form)[^>]*>.*?<\/\1>/is', '', $searchHtml);

        if (preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $searchHtml, $pMatches)) {
            foreach ($pMatches[1] as $p) {
                $cleanP = trim(preg_replace('/\s+/', ' ', strip_tags($p)));
                // Filter out short cookie/advertisement blurbs
                if (mb_strlen($cleanP, 'UTF-8') >= 35 && !preg_match('/(คุ้กกี้|cookie|นโยบายความเป็นส่วนตัว|สงวนลิขสิทธิ์|copyright|สมัครสมาชิก|แชร์ข่าวนี้|ติดตามเรา)/i', $cleanP)) {
                    $paragraphs[] = $cleanP;
                }
                if (count($paragraphs) >= 8) break;
            }
        }

        if (!empty($paragraphs)) {
            $article['paragraphs'] = $paragraphs;
            if (empty($article['full_text']) || mb_strlen($article['full_text'], 'UTF-8') < 200) {
                $article['full_text'] = implode("\n\n", $paragraphs);
            }
        }

        if (!empty($ogDesc)) {
            $article['lead_summary'] = $ogDesc;
            if (empty($article['description']) || mb_strlen($article['description'], 'UTF-8') < 50) {
                $article['description'] = $ogDesc;
            }
        }

        if (file_exists(self::$cacheDir)) {
            @file_put_contents($detailCacheFile, json_encode([
                'video_url'      => $article['video_url'] ?? '',
                'video_type'     => $article['video_type'] ?? '',
                'youtube_id'     => $article['youtube_id'] ?? '',
                'video_duration' => $article['video_duration'] ?? '',
                'image'          => $article['image'] ?? '',
                'paragraphs'     => $article['paragraphs'] ?? [],
                'full_text'      => $article['full_text'] ?? '',
                'lead_summary'   => $article['lead_summary'] ?? '',
            ], JSON_UNESCAPED_UNICODE), LOCK_EX);
        }
    }

    /**
     * Clean up expired detail caches (> 6h) and stale lock files (> 10m) every cycle
     *
     * @return int Number of cleaned files
     */
    public static function cleanupStaleCache(): int {
        if (!file_exists(self::$cacheDir)) {
            return 0;
        }
        $removed = 0;
        $now = time();

        $detailFiles = glob(self::$cacheDir . '/detail_*.json') ?: [];
        foreach ($detailFiles as $file) {
            if (($now - @filemtime($file)) > 21600) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }

        $lockFiles = glob(self::$cacheDir . '/refresh_*.lock') ?: [];
        foreach ($lockFiles as $file) {
            if (($now - @filemtime($file)) > 600) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }

        return $removed;
    }

    /**
     * Enrich articles with real og:image from source webpage if image is empty
     */
    private static function enrichArticlesWithOgImages(array &$articles, int $maxToEnrich = 20): void {
        $needed = [];
        foreach ($articles as $idx => $art) {
            if (!empty($art['image']) && filter_var($art['image'], FILTER_VALIDATE_URL)) {
                continue;
            }
            $link = $art['link'] ?? '';
            if (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) continue;
            // Skip Google News redirected links (they use JS redirects)
            if (strpos($link, 'news.google.com') !== false) continue;

            $needed[$idx] = $link;
            if (count($needed) >= $maxToEnrich) break;
        }

        if (empty($needed) || !self::isCurlMultiAvailable()) {
            return;
        }

        $mh = curl_multi_init();
        $handles = [];
        foreach ($needed as $idx => $url) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) ITNewsReader/2.0');
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_RANGE, '0-25600'); // Download first 25KB to find og:image fast
            curl_multi_add_handle($mh, $ch);
            $handles[$idx] = $ch;
        }

        $running = null;
        try {
            do {
                $mrc = curl_multi_exec($mh, $running);
                if ($running > 0) {
                    curl_multi_select($mh, 0.05);
                }
            } while ($running > 0 && $mrc == CURLM_OK);
        } catch (\Throwable $e) {
            // Hosting does not support curl_multi_exec
        }

        foreach ($handles as $idx => $ch) {
            $html = curl_multi_getcontent($ch);
            $imgUrl = '';
            if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
                $imgUrl = $m[1];
            } elseif (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $m)) {
                $imgUrl = $m[1];
            }

            if (!empty($imgUrl) && self::isValidImg($imgUrl)) {
                $articles[$idx]['image'] = $imgUrl;
            }
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
    }

    /**
     * Parallel fetch feeds across multiple groups in ONE curl_multi batch (keyed by group_key)
     */
    private static function fetchParallelFeedsBatch(array $entries): array {
        $mh = curl_multi_init();
        $handles = [];
        $byGroup = [];

        foreach ($entries as $idx => $entry) {
            $src = $entry['source'] ?? [];
            $groupKey = (string)($entry['group_key'] ?? '');
            if (empty($src['url']) || (isset($src['is_active']) && !$src['is_active']) || $groupKey === '') {
                continue;
            }
            $url = self::normalizeFeedUrl($src['url']);
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) ITNewsReader/2.0');
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_multi_add_handle($mh, $ch);
            $handles[$idx] = [
                'ch'        => $ch,
                'source'    => $src,
                'group_key' => $groupKey,
            ];
        }

        if (empty($handles)) {
            curl_multi_close($mh);
            return [];
        }

        $running = null;
        try {
            do {
                $mrc = curl_multi_exec($mh, $running);
                if ($running > 0) {
                    curl_multi_select($mh, 0.05);
                }
            } while ($running > 0 && $mrc == CURLM_OK);
        } catch (\Throwable $e) {}

        foreach ($handles as $item) {
            $ch = $item['ch'];
            $src = $item['source'];
            $groupKey = $item['group_key'];
            $content = curl_multi_getcontent($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode >= 200 && $httpCode < 400 && !empty($content)) {
                $feedItems = self::parseXmlString($content, $src, $groupKey);
                if (!empty($feedItems)) {
                    foreach ($feedItems as $fi) {
                        $byGroup[$groupKey][] = $fi;
                    }
                }
            }

            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }

        curl_multi_close($mh);
        return $byGroup;
    }

    /**
     * Parallel fetch multiple feeds using curl_multi
     */
    private static function fetchParallelFeeds(array $sources, string $groupKey): array {
        $entries = [];
        foreach ($sources as $src) {
            $entries[] = ['source' => $src, 'group_key' => $groupKey];
        }
        $byGroup = self::fetchParallelFeedsBatch($entries);
        return $byGroup[$groupKey] ?? [];
    }

    /**
     * Normalize URL, especially encoding raw non-ASCII Thai query strings (fixes Google News 400 error)
     */
    private static function normalizeFeedUrl(string $url): string {
        $url = trim($url);
        if (preg_match('/[^\x00-\x7F]/', $url)) {
            $parts = parse_url($url);
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $q);
                $query = http_build_query($q);
                $url = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . ($parts['path'] ?? '') . '?' . $query;
            }
        }
        return $url;
    }

    /**
     * Fetch single RSS/Atom feed sequentially (fallback)
     */
    private static function fetchAndParseFeed($source, $groupKey) {
        $url = self::normalizeFeedUrl($source['url']);
        $xmlStr = null;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) ITNewsReader/2.0');
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
            $xmlStr = curl_exec($ch);
            curl_close($ch);
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'header' => "User-Agent: ITNewsReader/2.0\r\n",
                    'timeout' => 5
                ],
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false
                ]
            ]);
            $xmlStr = @file_get_contents($url, false, $ctx);
        }

        if (!$xmlStr) {
            return [];
        }

        return self::parseXmlString($xmlStr, $source, $groupKey);
    }

    /**
     * Parse XML string into normalized article objects
     */
    private static function parseXmlString($xmlStr, $source, $groupKey) {
        if (empty($xmlStr)) return [];

        libxml_use_internal_errors(true);
        $xml = @simplexml_load_string($xmlStr, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (!$xml) {
            libxml_clear_errors();
            return [];
        }

        $items = [];
        $isAtom = ($xml->getName() === 'feed') || isset($xml->entry);

        if ($isAtom) {
            $entries = isset($xml->entry) ? $xml->entry : [];
            $limit = 12;
            $count = 0;
            foreach ($entries as $entry) {
                if ($count++ >= $limit) break;
                $item = self::parseAtomEntry($entry, $source, $groupKey);
                if ($item) $items[] = $item;
            }
        } else {
            $rssItems = isset($xml->channel->item) ? $xml->channel->item : [];
            $limit = 12;
            $count = 0;
            foreach ($rssItems as $rssItem) {
                if ($count++ >= $limit) break;
                $item = self::parseRssItem($rssItem, $source, $groupKey);
                if ($item) $items[] = $item;
            }
        }

        return $items;
    }

    /**
     * Parse standard RSS 2.0 item
     */
    private static function parseRssItem($item, $source, $groupKey) {
        $title = trim((string)$item->title);
        if (empty($title)) return null;

        $link = trim((string)$item->link);
        if (empty($link) && isset($item->guid)) {
            $link = trim((string)$item->guid);
        }

        $rawDesc = (string)$item->description;
        $content = '';
        $contentEncoded = $item->children('content', true);
        if ($contentEncoded && isset($contentEncoded->encoded)) {
            $content = (string)$contentEncoded->encoded;
        }

        // Author
        $author = '';
        $dc = $item->children('dc', true);
        if ($dc && isset($dc->creator)) {
            $author = trim((string)$dc->creator);
        }
        if (empty($author) && isset($item->author)) {
            $author = trim((string)$item->author);
        }
        if (empty($author)) {
            $author = $source['label'];
        }

        // Date
        $pubDateStr = (string)$item->pubDate;
        $timestamp = !empty($pubDateStr) ? strtotime($pubDateStr) : time();
        if ($timestamp <= 0) $timestamp = time();

        // Image & Video extraction
        $combinedHtml = $rawDesc . ' ' . $content;
        $videoInfo = self::extractVideoInfo($item, $combinedHtml, $link);
        $image = self::extractImage($item, $combinedHtml);
        if (empty($image) && !empty($videoInfo['youtube_id'])) {
            $image = 'https://img.youtube.com/vi/' . $videoInfo['youtube_id'] . '/hqdefault.jpg';
        }

        // Clean snippet
        $rawClean = trim(preg_replace('/\s+/', ' ', strip_tags($rawDesc)));
        if (empty($rawClean) && !empty($content)) {
            $rawClean = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
        }
        $cleanDesc = $rawClean;
        if (mb_strlen($cleanDesc, 'UTF-8') > 160) {
            $cleanDesc = mb_substr($cleanDesc, 0, 157, 'UTF-8') . '...';
        }

        return [
            'id'           => md5($link ?: ($title . $source['key'])),
            'title'        => $title,
            'link'         => $link,
            'description'  => $cleanDesc,
            'full_text'    => $rawClean,
            'raw_content'  => !empty($content) ? $content : $rawDesc,
            'image'        => $image,
            'video_url'      => $videoInfo['video_url'],
            'video_type'     => $videoInfo['video_type'],
            'youtube_id'     => $videoInfo['youtube_id'],
            'video_duration' => $videoInfo['video_duration'],
            'author'       => $author,
            'source_key'   => $source['key'],
            'source_label' => $source['label'],
            'group_key'         => $groupKey,
            'pub_date'          => $timestamp,
            'pub_date_thai'     => self::formatThaiDate($timestamp),
            'pub_time_thai'     => self::formatThaiTime($timestamp),
            'pub_datetime_thai' => self::formatThaiDateTime($timestamp),
            'time_ago'          => self::timeAgo($timestamp),
            'reading_time'      => self::calcReadingTime($rawClean ?: $cleanDesc),
            'is_new'            => (time() - $timestamp) < 86400
        ];
    }

    /**
     * Parse Atom feed entry
     */
    private static function parseAtomEntry($entry, $source, $groupKey) {
        $title = trim((string)$entry->title);
        if (empty($title)) return null;

        $link = '';
        if (isset($entry->link)) {
            foreach ($entry->link as $l) {
                $rel = (string)$l['rel'];
                if ($rel === 'alternate' || empty($rel)) {
                    $link = (string)$l['href'];
                    break;
                }
            }
            if (empty($link) && isset($entry->link[0]['href'])) {
                $link = (string)$entry->link[0]['href'];
            }
        }

        $rawDesc = (string)($entry->summary ?? $entry->content ?? '');

        // Author
        $author = '';
        if (isset($entry->author->name)) {
            $author = trim((string)$entry->author->name);
        }
        if (empty($author)) {
            $author = $source['label'];
        }

        // Date
        $dateStr = (string)($entry->published ?? $entry->updated ?? '');
        $timestamp = !empty($dateStr) ? strtotime($dateStr) : time();
        if ($timestamp <= 0) $timestamp = time();

        $videoInfo = self::extractVideoInfo($entry, $rawDesc, $link);
        $image = self::extractImage($entry, $rawDesc);
        if (empty($image) && !empty($videoInfo['youtube_id'])) {
            $image = 'https://img.youtube.com/vi/' . $videoInfo['youtube_id'] . '/hqdefault.jpg';
        }

        $rawClean = trim(preg_replace('/\s+/', ' ', strip_tags($rawDesc)));
        $cleanDesc = $rawClean;
        if (mb_strlen($cleanDesc, 'UTF-8') > 160) {
            $cleanDesc = mb_substr($cleanDesc, 0, 157, 'UTF-8') . '...';
        }

        return [
            'id'           => md5($link ?: ($title . $source['key'])),
            'title'        => $title,
            'link'         => $link,
            'description'  => $cleanDesc,
            'full_text'    => $rawClean,
            'raw_content'  => $rawDesc,
            'image'        => $image,
            'video_url'      => $videoInfo['video_url'],
            'video_type'     => $videoInfo['video_type'],
            'youtube_id'     => $videoInfo['youtube_id'],
            'video_duration' => $videoInfo['video_duration'],
            'author'       => $author,
            'source_key'   => $source['key'],
            'source_label' => $source['label'],
            'group_key'         => $groupKey,
            'pub_date'          => $timestamp,
            'pub_date_thai'     => self::formatThaiDate($timestamp),
            'pub_time_thai'     => self::formatThaiTime($timestamp),
            'pub_datetime_thai' => self::formatThaiDateTime($timestamp),
            'time_ago'          => self::timeAgo($timestamp),
            'reading_time'      => self::calcReadingTime($rawClean ?: $cleanDesc),
            'is_new'            => (time() - $timestamp) < 86400
        ];
    }

    /**
     * Extract thumbnail image from various RSS tags or HTML content
     */
    private static function extractImage($xmlNode, $htmlContent) {
        // 1. media:content & media:group
        $media = $xmlNode->children('media', true);
        if ($media && isset($media->content)) {
            foreach ($media->content as $mc) {
                $attrs = $mc->attributes();
                $url = (string)($attrs['url'] ?? '');
                $type = strtolower((string)($attrs['type'] ?? ''));
                if ($type !== '' && strpos($type, 'image') === false) {
                    continue;
                }
                if (!empty($url) && self::isValidImg($url)) return $url;
            }
        }
        if ($media && isset($media->group) && isset($media->group->thumbnail)) {
            $url = (string)($media->group->thumbnail->attributes()['url'] ?? '');
            if (!empty($url) && self::isValidImg($url)) return $url;
        }

        // 2. media:thumbnail
        if ($media && isset($media->thumbnail)) {
            $url = (string)$media->thumbnail->attributes()['url'];
            if (!empty($url) && self::isValidImg($url)) return $url;
        }

        // 3. enclosure
        if (isset($xmlNode->enclosure)) {
            $encType = (string)$xmlNode->enclosure['type'];
            if (empty($encType) || strpos($encType, 'image') !== false) {
                $url = (string)$xmlNode->enclosure['url'];
                if (!empty($url) && self::isValidImg($url)) return $url;
            }
        }

        // 4. img tag in HTML content or description
        if (!empty($htmlContent)) {
            if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $htmlContent, $matches)) {
                $url = $matches[1];
                if (self::isValidImg($url)) return $url;
            }
        }

        return '';
    }

    private static function isValidImg($url) {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
        // Ignore tracking pixels and emoticons
        if (preg_match('/(wp-includes\/images\/smilies|pixel\.wp\.com|feeds\.feedburner\.com|1x1|spacer\.gif)/i', $url)) {
            return false;
        }
        return true;
    }

    /**
     * Thai abbreviated months lookup table
     */
    private static $thaiMonthsShort = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 5 => 'พ.ค.', 6 => 'มิ.ย.',
        7 => 'ก.ค.', 8 => 'ส.ค.', 9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];

    /**
     * Normalize articles loaded from feed or cache
     * Ensures consistent Thai Buddhist Era date & time format and extracts video metadata
     */
    public static function normalizeArticles($articles) {
        if (!is_array($articles)) return [];
        foreach ($articles as &$art) {
            $ts = !empty($art['pub_date']) && is_numeric($art['pub_date']) ? (int)$art['pub_date'] : time();
            $art['time_ago']          = self::formatThaiDateTime($ts, true);
            $art['pub_date_thai']     = self::formatThaiDate($ts);
            $art['pub_time_thai']     = self::formatThaiTime($ts);
            $art['pub_datetime_thai'] = $art['time_ago'];
            if (empty($art['video_url'])) {
                $videoInfo = self::extractVideoFromText(
                    ($art['raw_content'] ?? '') . ' ' . ($art['description'] ?? ''),
                    $art['link'] ?? ''
                );
                if (!empty($videoInfo['video_url'])) {
                    self::applyVideoInfo($art, $videoInfo);
                }
            }
            if (empty($art['image']) && !empty($art['youtube_id'])) {
                $art['image'] = 'https://img.youtube.com/vi/' . $art['youtube_id'] . '/hqdefault.jpg';
            }
            if (!empty($art['image'])) {
                $art['image'] = self::formatSafeImageUrl($art['image']);
            }
        }
        unset($art);
        return $articles;
    }

    /**
     * Collect real playable video articles from primary list and all cached feeds
     */
    public static function getRecommendedVideos(array $primaryArticles = [], int $limit = 5): array {
        $candidates = self::normalizeArticles($primaryArticles);

        if (file_exists(self::$cacheDir)) {
            $files = glob(self::$cacheDir . '/rss_*.json');
            if ($files) {
                foreach ($files as $file) {
                    $content = @file_get_contents($file);
                    if (!$content) continue;
                    $cached = json_decode($content, true);
                    if (is_array($cached) && !empty($cached)) {
                        $candidates = array_merge($candidates, self::normalizeArticles($cached));
                    }
                }
            }
        }

        $videos = [];
        $seen = [];
        foreach ($candidates as $art) {
            if (empty($art['video_url'])) {
                continue;
            }
            $dedupKey = !empty($art['youtube_id'])
                ? 'yt_' . $art['youtube_id']
                : (!empty($art['video_url']) ? $art['video_url'] : ($art['id'] ?? ''));
            if (empty($dedupKey) || isset($seen[$dedupKey])) {
                continue;
            }
            $seen[$dedupKey] = true;
            $videos[] = $art;
        }

        usort($videos, function ($a, $b) {
            return ((int)($b['pub_date'] ?? 0)) <=> ((int)($a['pub_date'] ?? 0));
        });

        return array_slice($videos, 0, $limit);
    }

    /**
     * Apply extracted video fields onto an article array
     */
    private static function applyVideoInfo(array &$article, array $videoInfo): void {
        $article['video_url']      = $videoInfo['video_url'] ?? '';
        $article['video_type']     = $videoInfo['video_type'] ?? '';
        $article['youtube_id']     = $videoInfo['youtube_id'] ?? '';
        $article['video_duration'] = $videoInfo['video_duration'] ?? '';
    }

    /**
     * Extract video metadata from XML RSS/Atom node + HTML content
     */
    private static function extractVideoInfo($xmlNode, string $htmlContent, string $link = ''): array {
        $empty = [
            'video_url'      => '',
            'video_type'     => '',
            'youtube_id'     => '',
            'video_duration' => ''
        ];

        // 1. YouTube Atom namespace <yt:videoId>
        $ytNs = $xmlNode->children('http://www.youtube.com/xml/schemas/2015');
        if ($ytNs && !empty($ytNs->videoId)) {
            $ytId = trim((string)$ytNs->videoId);
            if (preg_match('/^[A-Za-z0-9_-]{11}$/', $ytId)) {
                return [
                    'video_url'      => 'https://www.youtube.com/embed/' . $ytId,
                    'video_type'     => 'youtube',
                    'youtube_id'     => $ytId,
                    'video_duration' => ''
                ];
            }
        }

        // 2. <media:content> / <media:group> video or duration
        $durationStr = '';
        $media = $xmlNode->children('media', true);
        $mediaContents = [];
        if ($media && isset($media->content)) {
            foreach ($media->content as $mc) {
                $mediaContents[] = $mc;
            }
        }
        if ($media && isset($media->group) && isset($media->group->content)) {
            foreach ($media->group->content as $mc) {
                $mediaContents[] = $mc;
            }
        }
        foreach ($mediaContents as $mc) {
            $attrs = $mc->attributes();
            $url = trim((string)($attrs['url'] ?? ''));
            $type = strtolower((string)($attrs['type'] ?? ''));
            $durSec = (int)($attrs['duration'] ?? 0);
            if ($durSec > 0 && $durationStr === '') {
                $durationStr = sprintf('%02d:%02d', floor($durSec / 60), $durSec % 60);
            }
            if (!empty($url) && (strpos($type, 'video') !== false || preg_match('/\.(mp4|webm|m4v)(\?|$)/i', $url))) {
                $fromUrl = self::extractVideoFromText($url);
                if (!empty($fromUrl['video_url'])) {
                    $fromUrl['video_duration'] = $durationStr;
                    return $fromUrl;
                }
                return [
                    'video_url'      => $url,
                    'video_type'     => 'mp4',
                    'youtube_id'     => '',
                    'video_duration' => $durationStr
                ];
            }
        }

        // 3. <enclosure type="video/...">
        if (isset($xmlNode->enclosure)) {
            $encType = strtolower((string)$xmlNode->enclosure['type']);
            $encUrl = trim((string)$xmlNode->enclosure['url']);
            if (!empty($encUrl) && (strpos($encType, 'video') !== false || preg_match('/\.(mp4|webm|m4v)(\?|$)/i', $encUrl))) {
                return [
                    'video_url'      => $encUrl,
                    'video_type'     => 'mp4',
                    'youtube_id'     => '',
                    'video_duration' => $durationStr
                ];
            }
        }

        // 4. Fallback: scan HTML content and link
        $fromText = self::extractVideoFromText($htmlContent, $link);
        if (!empty($fromText['video_url'])) {
            if ($durationStr !== '') {
                $fromText['video_duration'] = $durationStr;
            }
            return $fromText;
        }

        return $empty;
    }

    /**
     * Extract embedded video from full HTML webpage (og:video, iframes, video tags)
     */
    private static function extractVideoFromHtmlPage(string $html, string $link = ''): array {
        if (preg_match('/<meta[^>]+(?:property=["\']og:video(?::secure_url|:url)?["\']|name=["\']twitter:player["\'])[^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
            $metaUrl = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
            $parsed = self::extractVideoFromText($metaUrl);
            if (!empty($parsed['video_url'])) {
                return $parsed;
            }
            if (filter_var($metaUrl, FILTER_VALIDATE_URL) && preg_match('/\.(mp4|webm|m4v)(\?|$)/i', $metaUrl)) {
                return [
                    'video_url'      => $metaUrl,
                    'video_type'     => 'mp4',
                    'youtube_id'     => '',
                    'video_duration' => ''
                ];
            }
        }

        return self::extractVideoFromText($html, $link);
    }

    /**
     * Extract YouTube, Vimeo, or direct MP4/WebM video URL from text/HTML
     */
    public static function extractVideoFromText(string $text, string $link = ''): array {
        $empty = [
            'video_url'      => '',
            'video_type'     => '',
            'youtube_id'     => '',
            'video_duration' => ''
        ];

        $haystack = html_entity_decode($link . ' ' . $text, ENT_QUOTES, 'UTF-8');
        $haystack = str_replace('\\/', '/', $haystack);

        // 1. YouTube (embed, shorts, watch?v=, youtu.be)
        $ytPatterns = [
            '#(?:https?:)?//(?:www\.)?youtube\.com/(?:embed|v|shorts)/([A-Za-z0-9_-]{11})#i',
            '#(?:https?:)?//(?:www\.|m\.)?youtube\.com/watch\?(?:[^"\'\s<>]*&)?v=([A-Za-z0-9_-]{11})#i',
            '#(?:https?:)?//youtu\.be/([A-Za-z0-9_-]{11})#i'
        ];
        foreach ($ytPatterns as $pattern) {
            if (preg_match($pattern, $haystack, $m)) {
                $ytId = $m[1];
                return [
                    'video_url'      => 'https://www.youtube.com/embed/' . $ytId,
                    'video_type'     => 'youtube',
                    'youtube_id'     => $ytId,
                    'video_duration' => ''
                ];
            }
        }

        // 2. Vimeo
        if (preg_match('#(?:https?:)?//(?:player\.)?vimeo\.com/(?:video/)?(\d{6,12})#i', $haystack, $m)) {
            return [
                'video_url'      => 'https://player.vimeo.com/video/' . $m[1],
                'video_type'     => 'vimeo',
                'youtube_id'     => '',
                'video_duration' => ''
            ];
        }

        // 3. HTML5 <video> or <source> MP4/WebM
        if (preg_match('/<(?:video|source)[^>]+src=["\']([^"\']+\.(?:mp4|webm|m4v)(?:\?[^"\']*)?)["\']/i', $haystack, $m)) {
            $mp4Url = trim($m[1]);
            if (filter_var($mp4Url, FILTER_VALIDATE_URL)) {
                return [
                    'video_url'      => $mp4Url,
                    'video_type'     => 'mp4',
                    'youtube_id'     => '',
                    'video_duration' => ''
                ];
            }
        }

        return $empty;
    }

    /**
     * Format timestamp as Thai Buddhist Era date & time
     * Displays as: "วันที่ 11 ต.ค. 69 เวลา 12:58"
     *
     * @param int|string $timestamp
     * @param bool $includeTime
     * @return string
     */
    public static function formatThaiDateTime($timestamp, $includeTime = true) {
        if (date_default_timezone_get() !== 'Asia/Bangkok') {
            @date_default_timezone_set('Asia/Bangkok');
        }
        $ts = !empty($timestamp) && is_numeric($timestamp) ? (int)$timestamp : time();
        $d = (int)date('j', $ts);
        $m = (int)date('n', $ts);
        $monthStr = self::$thaiMonthsShort[$m] ?? '';
        $beYearShort = sprintf('%02d', ((int)date('Y', $ts) + 543) % 100);
        $dateStr = "วันที่ {$d} {$monthStr} {$beYearShort}";

        if ($includeTime) {
            $timeStr = date('H:i', $ts);
            return "{$dateStr} เวลา {$timeStr}";
        }
        return $dateStr;
    }

    /**
     * Format timestamp as Thai Buddhist Era date only
     * Example: "วันที่ 11 ต.ค. 69"
     */
    public static function formatThaiDate($timestamp) {
        return self::formatThaiDateTime($timestamp, false);
    }

    /**
     * Format timestamp as Thai time only
     * Example: "เวลา 12:58"
     */
    public static function formatThaiTime($timestamp) {
        if (date_default_timezone_get() !== 'Asia/Bangkok') {
            @date_default_timezone_set('Asia/Bangkok');
        }
        $ts = !empty($timestamp) && is_numeric($timestamp) ? (int)$timestamp : time();
        return 'เวลา ' . date('H:i', $ts);
    }

    /**
     * Relative time or Thai Date Time display
     * Formats strictly as requested: "วันที่ 11 ต.ค. 69 เวลา 12:58"
     */
    public static function timeAgo($timestamp) {
        return self::formatThaiDateTime($timestamp, true);
    }

    /**
     * Estimated reading time
     */
    private static function calcReadingTime($text) {
        $wordCount = mb_strlen($text, 'UTF-8');
        $minutes = max(1, round($wordCount / 300));
        return $minutes . ' นาที';
    }

    /**
     * Format image URL safely:
     * - Fixes YouTube embed URLs into real video thumbnails
     * - Fixes blocked CORS/CORP same-origin images (e.g. thestandard.co) using fast CDN proxy
     */
    public static function formatSafeImageUrl($url) {
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }

        // Fix YouTube embed links
        if (strpos($url, 'youtube.com/embed/') !== false) {
            if (preg_match('#youtube\.com/embed/([^/?&]+)#', $url, $m)) {
                return 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
            }
        }

        // Publishers enforcing CORP same-origin or hotlink blocking
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && preg_match('/(thestandard\.co|khaosod\.co\.th|matichon\.co\.th|thaipost\.net)/i', $host)) {
            return 'https://wsrv.nl/?url=' . urlencode($url) . '&w=1000&q=82';
        }

        return $url;
    }

    /**
     * Get best thumbnail for an article with intelligent contextual matching
     */
    public static function getThumbnail($article, $fallbackIndex = 0) {
        if (!empty($article['image']) && filter_var($article['image'], FILTER_VALIDATE_URL)) {
            return self::formatSafeImageUrl($article['image']);
        }

        $text = mb_strtolower(($article['title'] ?? '') . ' ' . ($article['description'] ?? ''), 'UTF-8');

        // 1. Apple / iPhone / iOS / iPad / Mac
        if (preg_match('/(iphone|apple|ipad|macbook|ios|airpods|watchos|tim cook)/i', $text)) {
            return 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=1000&auto=format&fit=crop&q=80';
        }

        // 2. Smartphone / Android / OnePlus / Samsung / Xiaomi / Vivo / Oppo
        if (preg_match('/(oneplus|android|samsung|galaxy|xiaomi|oppo|vivo|มือถือ|สมาร์ทโฟน|coloros|hyperos|oxygenos|hmd|helio|snapdragon|ชาร์จไว|หน้าจอพับ)/i', $text)) {
            return 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=1000&auto=format&fit=crop&q=80';
        }

        // 3. Gaming
        if (preg_match('/(เกม|game|gaming|genshin|resident evil|capcom|playstation|nintendo|xbox|steam|โค้ด|game-ded)/i', $text)) {
            return 'https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=1000&auto=format&fit=crop&q=80';
        }

        // 4. Camera
        if (preg_match('/(canon|nikon|fujifilm|leica|dslr|mirrorless|eos|กล้องถ่ายรูป|กล้องฟูลเฟรม|ฟูลเฟรม|เลนส์กล้อง)/i', $text)) {
            return 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=1000&auto=format&fit=crop&q=80';
        }

        // 5. Audio / Headphones
        if (preg_match('/(ลำโพง|หูฟัง|speaker|headphone|audio|bluetooth|บลูทูธ|earbuds|cmf)/i', $text)) {
            return 'https://images.unsplash.com/photo-1545454675-3531b543be5d?w=1000&auto=format&fit=crop&q=80';
        }

        // 6. SpaceX / Satellite
        if (preg_match('/(spacex|ดาวเทียม|starlink|อวกาศ|จรวด|nasa|คลื่นความถี่)/i', $text)) {
            return 'https://images.unsplash.com/photo-1516849841032-87cbac4d88f7?w=1000&auto=format&fit=crop&q=80';
        }

        // 7. EV / Car
        if (preg_match('/(รถยนต์|ยานยนต์|ev|tesla|byd|มอเตอร์|gwm|tank|hybrid|รถไฟฟ้า)/i', $text)) {
            return 'https://images.unsplash.com/photo-1563720223185-11003d516935?w=1000&auto=format&fit=crop&q=80';
        }

        // 8. AI
        if (preg_match('/(ai|ปัญญาประดิษฐ์|gemini|chatgpt|openai|โมเดล|deepseek|llm|copilot)/i', $text)) {
            return 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?w=1000&auto=format&fit=crop&q=80';
        }

        // 9. Crypto
        if (preg_match('/(bitcoin|crypto|เหรียญ|คริปโต|blockchain|บล็อกเชน|btc|eth)/i', $text)) {
            return 'https://images.unsplash.com/photo-1621416894569-0f39ed31d247?w=1000&auto=format&fit=crop&q=80';
        }

        // 10. Cybersecurity
        if (preg_match('/(ไซเบอร์|cyber|แฮก|hack|มิจฉาชีพ|security|ความปลอดภัย|malware)/i', $text)) {
            return 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?w=1000&auto=format&fit=crop&q=80';
        }

        // 11. Weather
        if (preg_match('/(ฝน|พายุ|น้ำท่วม|สภาพอากาศ|พยากรณ์|pm2\.5|อากาศ)/i', $text)) {
            return 'https://images.unsplash.com/photo-1534088568595-a066f410bcda?w=1000&auto=format&fit=crop&q=80';
        }

        // 12. Computer
        if (preg_match('/(windows|microsoft|pc|โน้ตบุ๊ก|laptop|คอมพิวเตอร์|ชิป|intel|amd)/i', $text)) {
            return 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=1000&auto=format&fit=crop&q=80';
        }

        $curatedPhotos = [
            'https://images.unsplash.com/photo-1519389950473-47ba0277781c?w=1000&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1531403009284-440f080d1e12?w=1000&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?w=1000&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1451187580459-43490279c0fa?w=1000&auto=format&fit=crop&q=80'
        ];
        return $curatedPhotos[$fallbackIndex % count($curatedPhotos)];
    }

    /**
     * Check if curl_multi functions are available and permitted by hosting environment
     * Returns false on InfinityFree or shared hosts where curl_multi_exec is disabled
     */
    public static function isCurlMultiAvailable(): bool {
        if (!function_exists('curl_multi_init') || !function_exists('curl_multi_exec')) {
            return false;
        }
        $disabled = (string)@ini_get('disable_functions');
        if (!empty($disabled)) {
            $disabledList = array_map('trim', explode(',', strtolower($disabled)));
            if (in_array('curl_multi_exec', $disabledList) || in_array('curl_multi_init', $disabledList)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Built-in fallback articles to guarantee zero empty states when host restricts external network completely
     */
    public static function getFallbackEmergencyArticles(): array {
        $now = time();
        return [
            [
                'id' => 'emer-1',
                'title' => 'เจาะลึกนวัตกรรมปัญญาประดิษฐ์ AI และโมเดลประมวลผลภาษาไทยยุคใหม่',
                'description' => 'การพัฒนาโมเดลภาษาขนาดใหญ่ (LLMs) และ AI เจเนอเรชันใหม่ที่ออกแบบมาเพื่อรองรับบริบทและภาษาไทยอย่างแม่นยำ พร้อมประยุกต์ใช้งานในภาคธุรกิจ',
                'link' => 'https://www.blognone.com',
                'image' => 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?w=1000&auto=format&fit=crop&q=80',
                'pub_date' => $now - 300,
                'source_key' => 'blognone',
                'source_label' => 'Blognone',
                'group_key' => 'tech-business',
                'group_label' => 'ข่าวเทคโนโลยีและธุรกิจดิจิทัล'
            ],
            [
                'id' => 'emer-2',
                'title' => 'เปิดตัวสมาร์ทโฟนเรือธงรุ่นใหม่ พร้อมชิปเซ็ต 3 นาโนเมตรและฟีเจอร์ AI อัจฉริยะ',
                'description' => 'อัปเกรดความเร็วแรงด้วยสถาปัตยกรรมชิปขนาด 3nm พร้อมระบบประมวลผลกล้องถ่ายภาพอัจฉริยะและการจัดการพลังงานแบตเตอรี่ที่ยาวนานขึ้น',
                'link' => 'https://droidsans.com',
                'image' => 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=1000&auto=format&fit=crop&q=80',
                'pub_date' => $now - 900,
                'source_key' => 'droidsans',
                'source_label' => 'Droidsans',
                'group_key' => 'mobile',
                'group_label' => 'ข่าวมือถือและอุปกรณ์'
            ],
            [
                'id' => 'emer-3',
                'title' => 'เตือนภัยไซเบอร์: พบมัลแวร์ดูดเงินและลิงก์ปลอมระบาด แนะวิธีตรวจสอบและป้องกัน 5 ขั้นตอน',
                'description' => 'ศูนย์เฝ้าระวังความมั่นคงปลอดภัยไซเบอร์แจ้งเตือนประชาชนระวังการกดลิงก์แปลกปลอมใน SMS และข้อความแชต พร้อมวิธีสังเกตแอปพลิเคชันดูดเงิน',
                'link' => 'https://www.beartai.com',
                'image' => 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?w=1000&auto=format&fit=crop&q=80',
                'pub_date' => $now - 1800,
                'source_key' => 'beartai',
                'source_label' => 'แบไต๋',
                'group_key' => 'cybersecurity',
                'group_label' => 'ความปลอดภัยไซเบอร์และเตือนภัย'
            ],
            [
                'id' => 'emer-4',
                'title' => 'วงการเกมคอนโซลและพีซีคึกคัก เปิดตัวการ์ดจอและเอนจินเกมกราฟิกระดับเสมือนจริง',
                'description' => 'ผู้พัฒนาเกมระดับโลกเตรียมปล่อยผลงานชิ้นเอกรับครึ่งปีหลัง ชูจุดเด่น Ray Tracing แบบเรียลไทม์ และระบบฟิสิกส์ตอบสนองสมจริง',
                'link' => 'https://techsauce.co',
                'image' => 'https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=1000&auto=format&fit=crop&q=80',
                'pub_date' => $now - 3600,
                'source_key' => 'techsauce',
                'source_label' => 'Techsauce',
                'group_key' => 'computer-games',
                'group_label' => 'ข่าวคอมพิวเตอร์และเกม'
            ],
            [
                'id' => 'emer-5',
                'title' => 'กระทรวงดิจิทัลฯ เดินหน้ายกระดับโครงสร้างพื้นฐาน Sovereign Cloud และ Data Center ไทย',
                'description' => 'ภาครัฐจับมือพันธมิตรเทคโนโลยีชั้นนำ ดึงดูดการลงทุนดาต้าเซ็นเตอร์ระดับภูมิภาค หนุนไทยเป็นศูนย์กลางเศรษฐกิจดิจิทัลอาเซียน',
                'link' => 'https://www.thairath.co.th',
                'image' => 'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?w=1000&auto=format&fit=crop&q=80',
                'pub_date' => $now - 7200,
                'source_key' => 'thairath-pol',
                'source_label' => 'ไทยรัฐ การเมือง',
                'group_key' => 'thai-news',
                'group_label' => 'ข่าวสำนักข่าวไทย'
            ],
            [
                'id' => 'emer-6',
                'title' => 'Big Tech สหรัฐฯ ทุ่มงบมหาศาลขยายโครงข่าย AI Data Center และพลังงานสะอาดทั่วโลก',
                'description' => 'ความต้องการประมวลผล Generative AI ผลักดันให้ยักษ์ใหญ่เทคโนโลยีลงทุนในดาต้าเซ็นเตอร์พลังงานหมุนเวียนเพื่อตอบโจทย์ Net Zero',
                'link' => 'https://www.theverge.com',
                'image' => 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?w=1000&auto=format&fit=crop&q=80',
                'pub_date' => $now - 10800,
                'source_key' => 'the-verge',
                'source_label' => 'The Verge',
                'group_key' => 'international',
                'group_label' => 'ข่าวไอทีต่างประเทศ'
            ],
            [
                'id' => 'emer-7',
                'title' => 'กรมอุตุนิยมวิทยาประกาศเตือนสภาพอากาศแปรปรวน ฝนตกหนักและลมกระโชกแรงในหลายพื้นที่',
                'description' => 'พยากรณ์อากาศ 24 ชั่วโมงข้างหน้า ประเทศไทยตอนบนมีฝนฟ้าคะนองเพิ่มขึ้น ขอให้ประชาชนระวังอันตรายจากฝนตกหนักและติดตามข่าวสารใกล้ชิด',
                'link' => 'https://www.tmd.go.th',
                'image' => 'https://images.unsplash.com/photo-1534088568595-a066f410bcda?w=1000&auto=format&fit=crop&q=80',
                'pub_date' => $now - 14400,
                'source_key' => 'tmd-weather',
                'source_label' => 'กรมอุตุนิยมวิทยา',
                'group_key' => 'weather-forecast',
                'group_label' => 'สภาพอากาศและฟ้าฝน'
            ],
            [
                'id' => 'emer-8',
                'title' => 'เทคโนโลยีเกษตรแม่นยำ (Smart Farming) ยกระดับผลผลิตและช่วยเกษตรกรบริหารจัดการน้ำ',
                'description' => 'การนำเซนเซอร์ IoT และการวิเคราะห์ภาพถ่ายดาวเทียมมาประยุกต์ใช้ในการเพาะปลูก ช่วยลดต้นทุนปุ๋ยและเพิ่มผลผลิตทางการเกษตรอย่างยั่งยืน',
                'link' => 'https://www.blognone.com',
                'image' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?w=1000&auto=format&fit=crop&q=80',
                'pub_date' => $now - 18000,
                'source_key' => 'blognone',
                'source_label' => 'Blognone',
                'group_key' => 'agriculture',
                'group_label' => 'ข่าวเกษตร'
            ]
        ];
    }
}
