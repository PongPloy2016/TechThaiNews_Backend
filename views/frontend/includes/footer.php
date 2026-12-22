<?php
/**
 * Editorial Masthead Footer Component
 * 4-Column Publication Footer & Bootstrap Scripts
 */
?>

<footer class="editorial-footer">
    <div class="container-xl">
        <div class="row g-4 pb-4">
            <!-- Col 1: Brand & Publication Statement -->
            <div class="col-12 col-md-6 col-lg-4">
                <a href="index.php" class="brand-logo-wrap text-decoration-none mb-3 d-inline-flex">
                    <span class="brand-mark" style="width: 38px; height: 38px;">
                        <img src="assets/images/logo-mark.png" alt="TechThaiNews">
                    </span>
                    <div class="brand-wordmark" style="font-size: 1.45rem;">
                        <span>TechThai</span><span style="color: var(--accent-brand);">News</span>
                    </div>
                </a>
                <p class="small text-muted mt-2 mb-3" style="line-height: 1.75; font-size: 0.84rem;">
                    พอร์ทัลข่าวสารเทคโนโลยีและนิตยสารดิจิทัล นำเสนอความเคลื่อนไหววงการไอที ปัญญาประดิษฐ์ (AI) เศรษฐกิจดิจิทัล และนวัตกรรมเปลี่ยนโลก คัดกรองจากสำนักข่าวชั้นนำระดับสากลและในประเทศอย่างเป็นกลาง
                </p>
                <div class="d-flex align-items-center gap-3">
                    <span class="small text-muted" style="font-size: 0.78rem;">
                        <i class="bi bi-shield-check text-success"></i> เนื้อหาคัดสรรและอัปเดตแบบเรียลไทม์
                    </span>
                </div>
            </div>

            <!-- Col 2: News Sections -->
            <div class="col-6 col-md-3 col-lg-2">
                <h5>หมวดหมู่ข่าวสาร</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 small" style="font-size: 0.84rem;">
                    <?php 
                    $footGroups = array_slice($groups ?? [], 0, 6);
                    foreach ($footGroups as $fg): 
                        $cleanFootLabel = trim(preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{2600}-\x{26FF}\x{2700}-\x{27BF}]/u', '', $fg['label']));
                    ?>
                        <li>
                            <a href="index.php?group=<?php echo urlencode($fg['key']); ?>" class="text-muted text-decoration-none">
                                <?php echo htmlspecialchars($cleanFootLabel ?: $fg['label']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- Col 3: Editorial Links -->
            <div class="col-6 col-md-3 col-lg-2">
                <h5>ข้อมูลกองบรรณาธิการ</h5>
                <ul class="list-unstyled d-flex flex-column gap-2 small" style="font-size: 0.84rem;">
                    <li><a href="about.php" class="text-muted text-decoration-none">เกี่ยวกับกองบรรณาธิการ</a></li>
                    <li><a href="contact.php" class="text-muted text-decoration-none">ส่งข่าวประชาสัมพันธ์</a></li>
                    <li><a href="privacy.php" class="text-muted text-decoration-none">นโยบายความเป็นส่วนตัว</a></li>
                    <li><a href="index.php?refresh=1" class="text-muted text-decoration-none">อัปเดตฟีดข่าวสด</a></li>
                    <li><a href="admin" class="text-warning text-decoration-none fw-medium"><i class="bi bi-shield-lock me-1"></i> เข้าสู่ระบบแอดมิน (Admin)</a></li>
                </ul>

            </div>

            <!-- Col 4: Contact & Masthead Desk -->
            <div class="col-12 col-md-6 col-lg-4">
                <h5>ติดต่อทีมงาน</h5>
                <p class="small text-muted mb-3" style="font-size: 0.84rem;">สามารถติดต่อทีมงานเพื่อลงข่าวประชาสัมพันธ์ หรือสอบถามข้อมูลเพิ่มเติม:</p>
                <div class="small d-flex flex-column gap-2 mb-3" style="font-size: 0.84rem;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-envelope text-primary"></i>
                        <a href="mailto:pongku71@gmail.com" class="text-white fw-semibold text-decoration-none">pongku71@gmail.com</a>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-telephone text-success"></i>
                        <span class="text-white fw-semibold">083-904-0153</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-geo-alt text-muted"></i>
                        <span class="text-muted">Bangkok, Thailand</span>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-secondary py-1 px-3" onclick="toggleVarientTheme()" title="สลับโหมดมืด/สว่าง" style="border-radius: var(--radius-sm); font-size: 0.8rem;">
                        <i class="bi bi-circle-half me-1"></i> สลับธีมสี
                    </button>
                    <a href="contact.php" class="btn btn-sm text-white fw-medium py-1 px-3" style="background-color: var(--accent-brand); border-radius: var(--radius-sm); font-size: 0.8rem;">
                        ติดต่อเรา
                    </a>
                </div>
            </div>
        </div>

        <!-- Sub Footer -->
        <div class="pt-3 border-top d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 small text-muted" style="border-color: var(--border-subtle) !important; font-size: 0.8125rem;">
            <div>
                &copy; <?php echo date('Y'); ?> <strong>TechThai News</strong> &bull; The Digital & Tech Chronicle.
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="privacy.php" class="text-muted text-decoration-none">Privacy Policy</a>
                <span class="opacity-25">&bull;</span>
                <a href="contact.php" class="text-muted text-decoration-none">Contact Us</a>
                <span class="opacity-25">&bull;</span>
                <a href="index.php" class="text-muted text-decoration-none">Back to Top</a>
            </div>
        </div>
    </div>
</footer>

<!-- Live New-News Update Notification Toast -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1090; max-width: 380px; width: 100%;">
    <div id="liveNewsUpdateToast" class="toast border-0 shadow-lg" role="alert" aria-live="polite" aria-atomic="true" data-bs-autohide="false" style="background-color: var(--bg-surface); color: var(--text-heading); border: 1px solid var(--border-subtle) !important; border-radius: var(--radius-md); overflow: hidden;">
        <div class="toast-header border-bottom" style="background-color: var(--bg-surface-elevated); color: var(--text-heading); border-color: var(--border-subtle) !important;">
            <span class="badge bg-danger me-2" id="liveNewsToastCount">ใหม่</span>
            <strong class="me-auto" id="liveNewsToastHeading" style="font-size: 0.88rem;">ข่าวล่าสุด</strong>
            <small class="text-muted" id="liveNewsToastSource"></small>
            <button type="button" class="btn-close ms-2" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body">
            <div class="fw-semibold mb-2" id="liveNewsToastTitle" style="font-size: 0.86rem; line-height: 1.45;"></div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="index.php?refresh=1" id="liveNewsToastRefreshBtn" class="btn btn-sm text-white fw-semibold px-3" style="background-color: var(--accent-brand); border: none; border-radius: 999px; font-size: 0.78rem;">
                    <i class="bi bi-arrow-clockwise me-1"></i> อัปเดตข่าวเลย
                </a>
                <a href="#" id="liveNewsToastReadBtn" class="btn btn-sm btn-outline-secondary px-3" style="border-radius: 999px; font-size: 0.78rem;">
                    อ่านข่าวนี้
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5.3.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php
$firstRealArticle = null;
foreach (($articles ?? []) as $_artCandidate) {
    $_cid = (string)($_artCandidate['id'] ?? '');
    if ($_cid !== '' && strpos($_cid, 'emer-') !== 0) {
        $firstRealArticle = $_artCandidate;
        break;
    }
}
?>
<script>
(function() {
    var notifyBtn = document.getElementById('btnNewsNotifyToggle');
    var notifyIcon = document.getElementById('newsNotifyIcon');
    var notifyDot = document.getElementById('newsNotifyDot');
    var toastEl = document.getElementById('liveNewsUpdateToast');
    var toastHeading = document.getElementById('liveNewsToastHeading');
    var toastCount = document.getElementById('liveNewsToastCount');
    var toastSource = document.getElementById('liveNewsToastSource');
    var toastTitle = document.getElementById('liveNewsToastTitle');
    var toastReadBtn = document.getElementById('liveNewsToastReadBtn');

    var latestKnownId = <?php echo json_encode((string)($firstRealArticle['id'] ?? '')); ?>;
    var latestKnownTs = <?php echo (int)($firstRealArticle['pub_date'] ?? 0); ?>;
    var lastNotifiedId = latestKnownId;
    var storageKey = 'techthai_notify_enabled';
    var hasPendingUpdates = false;
    var pendingLatest = null;

    function isNotifyEnabled() {
        return localStorage.getItem(storageKey) === '1'
            && typeof Notification !== 'undefined'
            && Notification.permission === 'granted';
    }

    function syncBellIcon() {
        if (!notifyIcon) return;
        if (isNotifyEnabled()) {
            notifyIcon.className = 'bi bi-bell-fill fs-5 text-primary';
        } else {
            notifyIcon.className = 'bi bi-bell fs-5';
        }
    }

    function showToastAlert(heading, countText, source, title, detailUrl, showActions) {
        if (!toastEl || typeof bootstrap === 'undefined' || !bootstrap.Toast) return;
        toastHeading.textContent = heading;
        toastCount.textContent = countText;
        toastSource.textContent = source || '';
        toastTitle.textContent = title || '';
        if (toastReadBtn) {
            if (showActions && detailUrl) {
                toastReadBtn.href = detailUrl;
                toastReadBtn.style.display = 'inline-block';
            } else {
                toastReadBtn.style.display = 'none';
            }
        }
        var refreshBtn = document.getElementById('liveNewsToastRefreshBtn');
        if (refreshBtn) {
            refreshBtn.style.display = showActions ? 'inline-block' : 'none';
        }
        bootstrap.Toast.getOrCreateInstance(toastEl).show();
    }

    function fireBrowserNotification(newCount, latest) {
        if (!isNotifyEnabled() || !latest) return;
        try {
            var src = latest.source_label || 'TechThaiNews';
            var n = new Notification(src + ' : ' + latest.title, {
                body: newCount > 1 ? ('และอีก ' + (newCount - 1) + ' ข่าวใหม่บน TechThaiNews') : 'คลิกเพื่ออ่านข่าวฉบับเต็ม',
                icon: 'assets/images/logo-mark.png',
                tag: 'techthainews-new-article'
            });
            n.onclick = function() {
                window.focus();
                if (latest.detail_url) {
                    window.location.href = latest.detail_url;
                }
                n.close();
            };
        } catch (e) {}
    }

    var lastCheckTs = Date.now();
    var checkIntervalMs = 300000; // 5 minutes to protect shared-host PHP processes

    function checkForNewArticles() {
        if (document.visibilityState === 'hidden') return;
        lastCheckTs = Date.now();
        var url = 'news_updates.php?since_id=' + encodeURIComponent(latestKnownId)
                + '&since_ts=' + encodeURIComponent(String(latestKnownTs));

        fetch(url, { cache: 'no-store' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (!data || !data.success || !data.latest) return;

                if (!latestKnownId && data.latest.id) {
                    latestKnownId = data.latest.id;
                    latestKnownTs = data.latest.pub_date || 0;
                    lastNotifiedId = latestKnownId;
                    return;
                }

                if (data.has_updates && data.new_count > 0 && data.latest.id && data.latest.id !== lastNotifiedId) {
                    lastNotifiedId = data.latest.id;
                    hasPendingUpdates = true;
                    pendingLatest = data.latest;

                    if (notifyDot) {
                        notifyDot.textContent = String(data.new_count);
                        notifyDot.style.display = 'inline-block';
                    }

                    showToastAlert(
                        (data.latest.source_label || 'TechThaiNews') + ' : ข่าวใหม่ (' + data.new_count + ')',
                        '+' + data.new_count,
                        data.latest.time_ago || '',
                        data.latest.title,
                        data.latest.detail_url,
                        true
                    );

                    fireBrowserNotification(data.new_count, data.latest);
                }
            })
            .catch(function() {});
    }

    if (notifyBtn) {
        notifyBtn.addEventListener('click', function() {
            if (hasPendingUpdates && pendingLatest) {
                showToastAlert(
                    (pendingLatest.source_label || 'TechThaiNews') + ' : ข่าวใหม่',
                    notifyDot ? notifyDot.textContent : 'ใหม่',
                    pendingLatest.time_ago || '',
                    pendingLatest.title,
                    pendingLatest.detail_url,
                    true
                );
                return;
            }

            if (typeof Notification === 'undefined') {
                showToastAlert('ระบบแจ้งเตือน', 'Info', 'TechThaiNews', 'เบราว์เซอร์นี้ไม่รองรับการแจ้งเตือนนอกหน้าเว็บ แต่ระบบจะแสดงแถบแจ้งเตือนในหน้าเว็บให้อัตโนมัติเมื่อมีข่าวใหม่', '', false);
                return;
            }

            if (isNotifyEnabled()) {
                localStorage.setItem(storageKey, '0');
                syncBellIcon();
                showToastAlert('ปิดการแจ้งเตือนเบราว์เซอร์แล้ว', 'OFF', 'TechThaiNews', 'ยังคงแสดงแจ้งเตือนในหน้าเว็บเมื่อมีข่าวใหม่ให้อัปเดต', '', false);
                return;
            }

            Notification.requestPermission().then(function(permission) {
                if (permission === 'granted') {
                    localStorage.setItem(storageKey, '1');
                    syncBellIcon();
                    showToastAlert('เปิดแจ้งเตือนข่าวใหม่แล้ว', 'ON', 'TechThaiNews', 'ระบบจะแจ้งเตือนทันทีเมื่อมีข่าวใหม่ให้อัปเดต', '', false);
                } else {
                    showToastAlert('ไม่ได้รับสิทธิ์แจ้งเตือน', 'Notice', 'TechThaiNews', 'กรุณาอนุญาตการแจ้งเตือนในตั้งค่าเบราว์เซอร์ หรือดูแถบแจ้งเตือนในหน้าเว็บ', '', false);
                }
            });
        });
    }

    syncBellIcon();
    setInterval(checkForNewArticles, checkIntervalMs);
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible' && (Date.now() - lastCheckTs) >= checkIntervalMs) {
            checkForNewArticles();
        }
    });
})();
</script>

</body>
</html>
