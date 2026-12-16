<?php
/**
 * Back Office Unified Data Service
 * Supports Hybrid (MySQL Local + Supabase papvuygusherfbzziyyj), MySQL Local, Supabase REST API, and Local JSON Fallback.
 */

class BackofficeDataService
{
    private MySqlClient $mysql;
    private SupabaseClient $sb;
    private ?bool $mysqlReady = null;
    private ?string $supabaseSchemaType = null;

    public function __construct(?SupabaseClient $sb = null, ?MySqlClient $mysql = null)
    {
        $this->mysql = $mysql ?? new MySqlClient();
        $this->sb = $sb ?? new SupabaseClient();
        if (!is_dir(GOGO_DATA_DIR)) {
            @mkdir(GOGO_DATA_DIR, 0775, true);
        }
    }

    public function getSupabaseSchemaType(): string
    {
        if ($this->supabaseSchemaType !== null) {
            return $this->supabaseSchemaType;
        }
        if (!$this->sb->isConfigured()) {
            $this->supabaseSchemaType = 'none';
            return 'none';
        }
        $gogoCheck = $this->sb->rest('gogo_stores?select=id&limit=1', 'GET');
        if ($gogoCheck['ok']) {
            $this->supabaseSchemaType = 'gogo';
            return 'gogo';
        }
        $flutterCheck = $this->sb->rest('shop_owner?select=id&limit=1', 'GET');
        if ($flutterCheck['ok']) {
            $this->supabaseSchemaType = 'flutter_legacy';
            return 'flutter_legacy';
        }
        $this->supabaseSchemaType = 'none';
        return 'none';
    }

    public function isMySqlMode(): bool
    {
        if ($this->mysqlReady !== null) {
            return $this->mysqlReady;
        }
        $this->mysqlReady = $this->mysql->tablesReady();
        return $this->mysqlReady;
    }

    public function isSupabaseMode(): bool
    {
        return $this->getSupabaseSchemaType() !== 'none';
    }

    public function getActiveDriver(): string
    {
        $preferred = GOGO_DB_DRIVER;
        if ($preferred === 'local') {
            return 'local';
        }
        if ($preferred === 'mysql') {
            if ($this->isMySqlMode()) {
                return 'mysql';
            }
            return $this->isSupabaseMode() ? 'supabase' : 'local';
        }
        if ($preferred === 'supabase') {
            if ($this->isSupabaseMode()) {
                return 'supabase';
            }
            return $this->isMySqlMode() ? 'mysql' : 'local';
        }

        // 'hybrid' (default): combine MySQL Local + Supabase live data
        $hasMySql = $this->isMySqlMode();
        $hasSb = $this->isSupabaseMode();
        if ($hasMySql && $hasSb) {
            return 'hybrid';
        }
        if ($hasMySql) {
            return 'mysql';
        }
        if ($hasSb) {
            return 'supabase';
        }
        return 'local';
    }

    public function getAllData(): array
    {
        $driver = $this->getActiveDriver();
        $store = $this->readLocalStore();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $mysqlStores = $pdo->query('SELECT * FROM gogo_stores ORDER BY id DESC')->fetchAll();
            foreach ($mysqlStores as &$ms) {
                $ms['source'] = 'mysql:gogo_stores';
            }
            unset($ms);
            $store['stores'] = $mysqlStores;
            $store['users'] = $pdo->query('SELECT * FROM gogo_profiles ORDER BY id DESC')->fetchAll();
            $store['live_locations'] = $pdo->query('SELECT * FROM gogo_live_locations WHERE is_active = 1 ORDER BY updated_at DESC')->fetchAll();
            $store['pin_ads'] = $pdo->query('SELECT * FROM gogo_pin_ads ORDER BY id DESC')->fetchAll();
            $store['categories'] = $pdo->query('SELECT * FROM gogo_categories ORDER BY sort_order ASC, store_count DESC')->fetchAll();
            $store['reviews'] = $pdo->query('SELECT * FROM gogo_reviews ORDER BY id DESC')->fetchAll();
            $store['promotions'] = $pdo->query('SELECT * FROM gogo_promotions ORDER BY id DESC')->fetchAll();
            $store['reports'] = $pdo->query('SELECT * FROM gogo_reports ORDER BY id DESC')->fetchAll();
            $store['audit_logs'] = $pdo->query('SELECT * FROM gogo_audit_logs ORDER BY id DESC LIMIT 50')->fetchAll();
        }

        if ($driver === 'supabase' || $driver === 'hybrid') {
            $sbSchema = $this->getSupabaseSchemaType();
            if ($sbSchema === 'gogo') {
                $sbData = $this->fetchSupabaseGogoData();
                $sbStores = $sbData['stores'] ?? [];
                if ($this->isMySqlMode() && !empty($sbStores)) {
                    $syncRes = $this->upsertStoresIntoMySql($sbStores);
                    foreach ($sbStores as &$sbs) {
                        $extKey = 'sb_gogo:' . (string)$sbs['id'];
                        $sbs['mysql_id'] = $syncRes['map'][$extKey] ?? null;
                        $sbs['synced_to_mysql'] = !empty($sbs['mysql_id']);
                    }
                    unset($sbs);
                }
                if ($driver === 'supabase') {
                    $store = array_merge($store, $sbData);
                    $store['stores'] = $sbStores;
                } else {
                    $nativeMySqlStores = array_values(array_filter($store['stores'], fn($ms) => empty($ms['external_ref'])));
                    $store['stores'] = array_merge($sbStores, $nativeMySqlStores);
                    $store['live_locations'] = array_merge($sbData['live_locations'] ?? [], $store['live_locations']);
                }
            } elseif ($sbSchema === 'flutter_legacy') {
                $sbFlutter = $this->fetchSupabaseFlutterData();
                $sbStores = $this->normalizeStoresCollection($sbFlutter['stores']);
                if ($this->isMySqlMode() && !empty($sbStores)) {
                    $syncRes = $this->upsertStoresIntoMySql($sbStores);
                    foreach ($sbStores as &$sbs) {
                        $extKey = (string)$sbs['id'];
                        $sbs['mysql_id'] = $syncRes['map'][$extKey] ?? null;
                        $sbs['synced_to_mysql'] = !empty($sbs['mysql_id']);
                    }
                    unset($sbs);
                }
                if ($driver === 'supabase') {
                    $store['stores'] = $sbStores;
                    $store['users'] = !empty($sbFlutter['users']) ? $sbFlutter['users'] : $store['users'];
                    $store['live_locations'] = $sbFlutter['live_locations'];
                    if (!empty($sbFlutter['reviews'])) {
                        $store['reviews'] = $sbFlutter['reviews'];
                    }
                    if (!empty($sbFlutter['categories'])) {
                        $store['categories'] = $sbFlutter['categories'];
                    }
                } else {
                    // Hybrid: put live Supabase stores (synced to MySQL) first, then native MySQL stores (no duplicates)
                    $nativeMySqlStores = array_values(array_filter($store['stores'], fn($ms) => empty($ms['external_ref'])));
                    $store['stores'] = array_merge($sbStores, $nativeMySqlStores);
                    $store['live_locations'] = array_merge($sbFlutter['live_locations'], $store['live_locations']);
                    $store['users'] = $this->mergeUniqueUsers($store['users'], $sbFlutter['users']);
                    if (!empty($sbFlutter['reviews'])) {
                        $store['reviews'] = array_merge($sbFlutter['reviews'], $store['reviews']);
                    }
                }
            }
        }

        $store['stores'] = $this->normalizeStoresCollection($store['stores']);

        $store['settings'] = $this->getSettings();
        $store['kpis'] = $this->computeKpis($store);
        $store['map_pins'] = $this->buildMapPins($store);
        $store['data_mode'] = $driver;
        $store['supabase_schema'] = $this->getSupabaseSchemaType();
        $store['mysql_db'] = $this->mysql->getDatabaseName();

        return $store;
    }

    public function approveStore(string $id, string $actor): array
    {
        if (strpos($id, 'sb_') === 0) {
            return $this->mutateFlutterSupabaseStore($id, 'approve', $actor);
        }

        $storeName = $id;
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT name FROM gogo_stores WHERE id = ?');
            $stmt->execute([$id]);
            $storeName = $stmt->fetchColumn() ?: $id;
            $pdo->prepare("UPDATE gogo_stores SET verified_status = 'verified', verified_at = NOW() WHERE id = ?")->execute([$id]);
        } elseif ($driver === 'supabase') {
            $res = $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id), 'PATCH', [
                'verified_status' => 'verified',
                'updated_at' => date('c'),
            ]);
            if ($res['ok'] && !empty($res['data'][0]['name'])) {
                $storeName = $res['data'][0]['name'];
            }
        } else {
            $data = $this->readLocalStore();
            foreach ($data['stores'] as &$s) {
                if ((string)$s['id'] === $id) {
                    $s['verified_status'] = 'verified';
                    $s['updated_at'] = date('c');
                    $storeName = $s['name'];
                    break;
                }
            }
            unset($s);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "อนุมัติตรา Verified ร้านค้า '{$storeName}'");
        return ['ok' => true, 'store_name' => $storeName];
    }

    public function rejectStore(string $id, string $actor): array
    {
        if (strpos($id, 'sb_') === 0) {
            return $this->mutateFlutterSupabaseStore($id, 'reject', $actor);
        }

        $storeName = $id;
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT name FROM gogo_stores WHERE id = ?');
            $stmt->execute([$id]);
            $storeName = $stmt->fetchColumn() ?: $id;
            $pdo->prepare("UPDATE gogo_stores SET verified_status = 'rejected', live_status = 'offline' WHERE id = ?")->execute([$id]);
        } elseif ($driver === 'supabase') {
            $res = $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id), 'PATCH', [
                'verified_status' => 'rejected',
                'live_status' => 'offline',
                'updated_at' => date('c'),
            ]);
            if ($res['ok'] && !empty($res['data'][0]['name'])) {
                $storeName = $res['data'][0]['name'];
            }
        } else {
            $data = $this->readLocalStore();
            foreach ($data['stores'] as &$s) {
                if ((string)$s['id'] === $id) {
                    $s['verified_status'] = 'rejected';
                    $s['live_status'] = 'offline';
                    $s['updated_at'] = date('c');
                    $storeName = $s['name'];
                    break;
                }
            }
            unset($s);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "ปฏิเสธคำขอ Verified ร้านค้า '{$storeName}'");
        return ['ok' => true, 'store_name' => $storeName];
    }

    public function toggleStoreLive(string $id, string $actor): array
    {
        if (strpos($id, 'sb_') === 0) {
            return $this->mutateFlutterSupabaseStore($id, 'toggle_live', $actor);
        }

        $newStatus = 'online';
        $storeName = $id;
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT name, live_status FROM gogo_stores WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                $storeName = $row['name'];
                $newStatus = ($row['live_status'] === 'online') ? 'offline' : 'online';
                $pdo->prepare('UPDATE gogo_stores SET live_status = ? WHERE id = ?')->execute([$newStatus, $id]);
            }
        } elseif ($driver === 'supabase') {
            $curr = $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id) . '&select=name,live_status', 'GET');
            if ($curr['ok'] && !empty($curr['data'][0])) {
                $storeName = $curr['data'][0]['name'];
                $newStatus = ($curr['data'][0]['live_status'] === 'online') ? 'offline' : 'online';
                $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id), 'PATCH', [
                    'live_status' => $newStatus,
                    'updated_at' => date('c'),
                ]);
            }
        } else {
            $data = $this->readLocalStore();
            foreach ($data['stores'] as &$s) {
                if ((string)$s['id'] === $id) {
                    $newStatus = ($s['live_status'] === 'online') ? 'offline' : 'online';
                    $s['live_status'] = $newStatus;
                    $s['updated_at'] = date('c');
                    $storeName = $s['name'];
                    break;
                }
            }
            unset($s);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "อัปเดตสวิตช์สถานะสตรีมพิกัดสด '{$storeName}' -> {$newStatus}");
        return ['ok' => true, 'live_status' => $newStatus, 'store_name' => $storeName];
    }

    public function setStoreLiveStatus(string $id, string $targetStatus, string $actor): array
    {
        $newStatus = ($targetStatus === 'online') ? 'online' : 'offline';
        if (strpos($id, 'sb_') === 0) {
            return $this->mutateFlutterSupabaseStore($id, $newStatus === 'online' ? 'set_online' : 'set_offline', $actor);
        }

        $storeName = $id;
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT name FROM gogo_stores WHERE id = ?');
            $stmt->execute([$id]);
            $storeName = $stmt->fetchColumn() ?: $id;
            $pdo->prepare('UPDATE gogo_stores SET live_status = ? WHERE id = ?')->execute([$newStatus, $id]);
        } elseif ($driver === 'supabase') {
            $curr = $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id) . '&select=name', 'GET');
            if ($curr['ok'] && !empty($curr['data'][0]['name'])) {
                $storeName = $curr['data'][0]['name'];
            }
            $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id), 'PATCH', [
                'live_status' => $newStatus,
                'updated_at' => date('c'),
            ]);
        } else {
            $data = $this->readLocalStore();
            foreach ($data['stores'] as &$s) {
                if ((string)$s['id'] === $id) {
                    $s['live_status'] = $newStatus;
                    $s['updated_at'] = date('c');
                    $storeName = $s['name'];
                    break;
                }
            }
            unset($s);
            $this->writeLocalStore($data);
        }

        $verb = $newStatus === 'online' ? "เปิดร้าน '{$storeName}'" : "ปิดร้าน '{$storeName}'";
        $this->addAuditLog($actor, $verb);
        return ['ok' => true, 'live_status' => $newStatus, 'store_name' => $storeName];
    }

    public function createStore(array $input, string $actor): array
    {
        $verifiedInput = (string)($input['verified_status'] ?? 'pending');
        $liveInput = (string)($input['live_status'] ?? 'online');
        $newStore = [
            'name' => trim($input['name'] ?? ''),
            'description' => trim($input['description'] ?? 'ร้านค้าพาร์ทเนอร์ชุมชน'),
            'category_name' => trim($input['category_name'] ?? 'ร้านอาหารแท้'),
            'category_icon' => trim($input['category_icon'] ?? '🏪'),
            'owner_name' => trim($input['owner_name'] ?? 'พาร์ทเนอร์ใหม่'),
            'phone' => trim($input['phone'] ?? ''),
            'lat' => (float)($input['lat'] ?? 13.7563),
            'lng' => (float)($input['lng'] ?? 100.5018),
            'address' => trim((string)($input['address'] ?? '')),
            'cover_image_url' => trim((string)($input['cover_image_url'] ?? '')) ?: null,
            'verified_status' => in_array($verifiedInput, ['pending', 'verified'], true) ? $verifiedInput : 'pending',
            'live_status' => in_array($liveInput, ['online', 'offline'], true) ? $liveInput : 'online',
            'rating' => 5.0,
            'promo_text' => trim($input['promo_text'] ?? '') ?: null,
        ];

        if ($newStore['name'] === '') {
            return ['ok' => false, 'error' => 'กรุณาระบุชื่อร้านค้า'];
        }

        $driver = $this->getActiveDriver();
        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare(
                'INSERT INTO gogo_stores (name, description, category_name, category_icon, owner_name, phone, address, lat, lng, cover_image_url, verified_status, live_status, rating, promo_text)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $newStore['name'], $newStore['description'], $newStore['category_name'],
                $newStore['category_icon'], $newStore['owner_name'], $newStore['phone'],
                $newStore['address'], $newStore['lat'], $newStore['lng'], $newStore['cover_image_url'],
                $newStore['verified_status'], $newStore['live_status'], $newStore['rating'], $newStore['promo_text'],
            ]);
            $newStore['id'] = $pdo->lastInsertId();

            // Also mirror new store into Supabase `location` table in hybrid mode
            if ($driver === 'hybrid' && $this->getSupabaseSchemaType() === 'flutter_legacy') {
                $this->sb->rest('location', 'POST', [
                    'name' => $newStore['name'],
                    'location_name' => $newStore['name'],
                    'description' => $newStore['description'],
                    'category_name' => $newStore['category_name'],
                    'phone_number' => $newStore['phone'],
                    'image_url' => $newStore['cover_image_url'],
                    'latitude' => $newStore['lat'],
                    'longitude' => $newStore['lng'],
                    'is_verified' => $newStore['verified_status'] === 'verified',
                    'is_live' => $newStore['live_status'] === 'online',
                    'rating' => 5.0,
                ]);
            }
        } elseif ($driver === 'supabase') {
            if ($this->getSupabaseSchemaType() === 'flutter_legacy') {
                $res = $this->sb->rest('location', 'POST', [
                    'name' => $newStore['name'],
                    'location_name' => $newStore['name'],
                    'description' => $newStore['description'],
                    'category_name' => $newStore['category_name'],
                    'phone_number' => $newStore['phone'],
                    'image_url' => $newStore['cover_image_url'],
                    'latitude' => $newStore['lat'],
                    'longitude' => $newStore['lng'],
                    'is_verified' => $newStore['verified_status'] === 'verified',
                    'is_live' => $newStore['live_status'] === 'online',
                    'rating' => 5.0,
                ]);
                if (!$res['ok']) {
                    return ['ok' => false, 'error' => $res['error']];
                }
            } else {
                $newStore['created_at'] = date('c');
                $newStore['updated_at'] = date('c');
                $res = $this->sb->rest('gogo_stores', 'POST', $newStore);
                if (!$res['ok']) {
                    return ['ok' => false, 'error' => $res['error']];
                }
            }
        } else {
            $data = $this->readLocalStore();
            $newStore['id'] = 'st_' . bin2hex(random_bytes(4));
            $newStore['created_at'] = date('c');
            $newStore['updated_at'] = date('c');
            array_unshift($data['stores'], $newStore);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "ลงทะเบียนร้านค้าใหม่ '{$newStore['name']}'");
        return ['ok' => true, 'store' => $newStore];
    }

    public function updateStore(string $id, array $input, string $actor): array
    {
        $name = trim((string)($input['name'] ?? ''));
        if ($name === '') {
            return ['ok' => false, 'error' => 'กรุณาระบุชื่อร้านค้า'];
        }
        $description = trim((string)($input['description'] ?? ''));
        $categoryName = trim((string)($input['category_name'] ?? 'ร้านอาหารแท้'));
        $categoryIcon = trim((string)($input['category_icon'] ?? '🏪')) ?: '🏪';
        $ownerName = trim((string)($input['owner_name'] ?? '-'));
        $phone = trim((string)($input['phone'] ?? ''));
        $lat = (float)($input['lat'] ?? 13.7563);
        $lng = (float)($input['lng'] ?? 100.5018);
        $verifiedInput = (string)($input['verified_status'] ?? 'pending');
        $liveInput = (string)($input['live_status'] ?? 'offline');
        $verifiedStatus = in_array($verifiedInput, ['pending', 'verified', 'rejected'], true) ? $verifiedInput : 'pending';
        $liveStatus = in_array($liveInput, ['online', 'offline'], true) ? $liveInput : 'offline';
        $promoText = trim((string)($input['promo_text'] ?? '')) ?: null;
        $coverImageUrl = trim((string)($input['cover_image_url'] ?? '')) ?: null;
        $address = trim((string)($input['address'] ?? ''));

        if (strpos($id, 'sb_so:') === 0) {
            $uuid = substr($id, 6);
            $payload = [
                'shop_name' => $name,
                'owner_name' => $ownerName,
                'bio' => $description,
                'category' => $categoryName,
                'phone' => $phone,
                'latitude' => $lat,
                'longitude' => $lng,
                'is_verified' => $verifiedStatus === 'verified',
                'status' => $verifiedStatus === 'rejected' ? 'rejected' : ($liveStatus === 'online' ? 'active' : 'suspended'),
                'updated_at' => date('c'),
            ];
            if ($address !== '') {
                $payload['address'] = $address;
            }
            if ($coverImageUrl !== null) {
                $payload['cover_image_url'] = $coverImageUrl;
                $payload['logo_url'] = $coverImageUrl;
            }
            $res = $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid), 'PATCH', $payload);
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error'] ?: 'อัปเดตข้อมูล Supabase ไม่สำเร็จ'];
            }
            $this->syncSingleStoreToMySqlByRef($id, compact('name', 'description', 'categoryName', 'categoryIcon', 'ownerName', 'phone', 'address', 'lat', 'lng', 'verifiedStatus', 'liveStatus', 'promoText', 'coverImageUrl'));
            $this->addAuditLog($actor, "แก้ไขข้อมูลร้านค้า '{$name}' (Supabase shop_owner)");
            return ['ok' => true, 'store_name' => $name];
        }

        if (strpos($id, 'sb_vn:') === 0) {
            $vid = substr($id, 6);
            $payload = [
                'vendor_name' => $name,
                'owner' => $ownerName,
                'description' => $description,
                'vendor_phone' => $phone,
                'lat' => (string)$lat,
                'lng' => (string)$lng,
                'admin_approval' => $verifiedStatus === 'verified' ? 1 : 0,
                'online_status' => $liveStatus === 'online' ? 'ON' : 'OFF',
                'updated_at' => date('c'),
            ];
            if ($address !== '') {
                $payload['vendor_loc'] = $address;
            }
            if ($coverImageUrl !== null) {
                $payload['vendor_logo'] = $coverImageUrl;
            }
            $res = $this->sb->rest('vendor?vendor_id=eq.' . rawurlencode($vid), 'PATCH', $payload);
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error'] ?: 'อัปเดตข้อมูล Supabase ไม่สำเร็จ'];
            }
            $this->syncSingleStoreToMySqlByRef($id, compact('name', 'description', 'categoryName', 'categoryIcon', 'ownerName', 'phone', 'address', 'lat', 'lng', 'verifiedStatus', 'liveStatus', 'promoText', 'coverImageUrl'));
            $this->addAuditLog($actor, "แก้ไขข้อมูลร้านค้า '{$name}' (Supabase vendor)");
            return ['ok' => true, 'store_name' => $name];
        }

        if (strpos($id, 'sb_loc:') === 0) {
            $uuid = substr($id, 7);
            $payload = [
                'name' => $name,
                'location_name' => $name,
                'description' => $description,
                'category_name' => $categoryName,
                'phone_number' => $phone,
                'latitude' => $lat,
                'longitude' => $lng,
                'is_verified' => $verifiedStatus === 'verified',
                'is_live' => $liveStatus === 'online',
                'promotion_tag' => $promoText,
            ];
            if ($address !== '') {
                $payload['address'] = $address;
            }
            if ($coverImageUrl !== null) {
                $payload['image_url'] = $coverImageUrl;
            }
            $res = $this->sb->rest('location?id=eq.' . rawurlencode($uuid), 'PATCH', $payload);
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error'] ?: 'อัปเดตข้อมูล Supabase ไม่สำเร็จ'];
            }
            $this->syncSingleStoreToMySqlByRef($id, compact('name', 'description', 'categoryName', 'categoryIcon', 'ownerName', 'phone', 'address', 'lat', 'lng', 'verifiedStatus', 'liveStatus', 'promoText', 'coverImageUrl'));
            $this->addAuditLog($actor, "แก้ไขข้อมูลร้านค้า '{$name}' (Supabase location)");
            return ['ok' => true, 'store_name' => $name];
        }

        $driver = $this->getActiveDriver();
        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare(
                'UPDATE gogo_stores
                 SET name = ?, description = ?, category_name = ?, category_icon = ?, owner_name = ?, phone = ?, address = COALESCE(NULLIF(?, ""), address), lat = ?, lng = ?, verified_status = ?, live_status = ?, promo_text = ?, cover_image_url = COALESCE(?, cover_image_url)
                 WHERE id = ?'
            );
            $stmt->execute([
                $name, $description, $categoryName, $categoryIcon, $ownerName,
                $phone, $address, $lat, $lng, $verifiedStatus, $liveStatus, $promoText, $coverImageUrl, $id,
            ]);
        } elseif ($driver === 'supabase') {
            $patch = [
                'name' => $name, 'description' => $description, 'category_name' => $categoryName,
                'category_icon' => $categoryIcon, 'owner_name' => $ownerName, 'phone' => $phone,
                'lat' => $lat, 'lng' => $lng, 'verified_status' => $verifiedStatus,
                'live_status' => $liveStatus, 'promo_text' => $promoText, 'updated_at' => date('c'),
            ];
            if ($address !== '') {
                $patch['address'] = $address;
            }
            if ($coverImageUrl !== null) {
                $patch['cover_image_url'] = $coverImageUrl;
            }
            $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id), 'PATCH', $patch);
        } else {
            $data = $this->readLocalStore();
            foreach ($data['stores'] as &$s) {
                if ((string)$s['id'] === $id) {
                    $s['name'] = $name;
                    $s['description'] = $description;
                    $s['category_name'] = $categoryName;
                    $s['category_icon'] = $categoryIcon;
                    $s['owner_name'] = $ownerName;
                    $s['phone'] = $phone;
                    $s['lat'] = $lat;
                    $s['lng'] = $lng;
                    $s['verified_status'] = $verifiedStatus;
                    $s['live_status'] = $liveStatus;
                    $s['promo_text'] = $promoText;
                    if ($coverImageUrl !== null) {
                        $s['cover_image_url'] = $coverImageUrl;
                    }
                    $s['updated_at'] = date('c');
                    break;
                }
            }
            unset($s);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "แก้ไขข้อมูลร้านค้า '{$name}'");
        return ['ok' => true, 'store_name' => $name];
    }

    public function updateStoreCoverImage(string $id, string $coverUrl, string $actor): array
    {
        if (strpos($id, 'sb_so:') === 0) {
            $uuid = substr($id, 6);
            $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid), 'PATCH', ['cover_image_url' => $coverUrl, 'logo_url' => $coverUrl]);
            if ($this->isMySqlMode()) {
                $this->mysql->getPdo()->prepare('UPDATE gogo_stores SET cover_image_url = ? WHERE external_ref = ?')->execute([$coverUrl, $id]);
            }
            $this->addAuditLog($actor, "อัปโหลดรูปภาพร้านค้า ({$id})");
            return ['ok' => true, 'url' => $coverUrl];
        }

        if (strpos($id, 'sb_vn:') === 0) {
            $vid = substr($id, 6);
            $this->sb->rest('vendor?vendor_id=eq.' . rawurlencode($vid), 'PATCH', ['vendor_logo' => $coverUrl]);
            if ($this->isMySqlMode()) {
                $this->mysql->getPdo()->prepare('UPDATE gogo_stores SET cover_image_url = ? WHERE external_ref = ?')->execute([$coverUrl, $id]);
            }
            $this->addAuditLog($actor, "อัปโหลดรูปภาพร้านค้า ({$id})");
            return ['ok' => true, 'url' => $coverUrl];
        }

        if (strpos($id, 'sb_loc:') === 0) {
            $uuid = substr($id, 7);
            $this->sb->rest('location?id=eq.' . rawurlencode($uuid), 'PATCH', ['image_url' => $coverUrl]);
            if ($this->isMySqlMode()) {
                $this->mysql->getPdo()->prepare('UPDATE gogo_stores SET cover_image_url = ? WHERE external_ref = ?')->execute([$coverUrl, $id]);
            }
            $this->addAuditLog($actor, "อัปโหลดรูปภาพร้านค้า ({$id})");
            return ['ok' => true, 'url' => $coverUrl];
        }

        $driver = $this->getActiveDriver();
        if ($driver === 'mysql' || $driver === 'hybrid') {
            $this->mysql->getPdo()->prepare('UPDATE gogo_stores SET cover_image_url = ? WHERE id = ?')->execute([$coverUrl, $id]);
        } elseif ($driver === 'supabase') {
            $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id), 'PATCH', ['cover_image_url' => $coverUrl, 'updated_at' => date('c')]);
        } else {
            $data = $this->readLocalStore();
            foreach ($data['stores'] as &$s) {
                if ((string)$s['id'] === $id) {
                    $s['cover_image_url'] = $coverUrl;
                    break;
                }
            }
            unset($s);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "อัปโหลดรูปภาพร้านค้า #{$id}");
        return ['ok' => true, 'url' => $coverUrl];
    }

    public function deleteStore(string $id, string $actor): array
    {
        $storeName = $id;
        if (strpos($id, 'sb_so:') === 0) {
            $uuid = substr($id, 6);
            $curr = $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid) . '&select=shop_name', 'GET');
            $storeName = $curr['data'][0]['shop_name'] ?? $uuid;
            $res = $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid), 'DELETE');
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error'] ?: 'ลบร้านค้า Supabase ไม่สำเร็จ'];
            }
            $this->deleteSyncedMySqlStore($id);
            $this->addAuditLog($actor, "ลบร้านค้า '{$storeName}' (Supabase shop_owner)");
            return ['ok' => true, 'store_name' => $storeName];
        }

        if (strpos($id, 'sb_vn:') === 0) {
            $vid = substr($id, 6);
            $curr = $this->sb->rest('vendor?vendor_id=eq.' . rawurlencode($vid) . '&select=vendor_name', 'GET');
            $storeName = $curr['data'][0]['vendor_name'] ?? ('Vendor #' . $vid);
            $res = $this->sb->rest('vendor?vendor_id=eq.' . rawurlencode($vid), 'DELETE');
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error'] ?: 'ลบร้านค้า Supabase ไม่สำเร็จ'];
            }
            $this->deleteSyncedMySqlStore($id);
            $this->addAuditLog($actor, "ลบร้านค้า '{$storeName}' (Supabase vendor)");
            return ['ok' => true, 'store_name' => $storeName];
        }

        if (strpos($id, 'sb_loc:') === 0) {
            $uuid = substr($id, 7);
            $curr = $this->sb->rest('location?id=eq.' . rawurlencode($uuid) . '&select=name', 'GET');
            $storeName = $curr['data'][0]['name'] ?? $uuid;
            $res = $this->sb->rest('location?id=eq.' . rawurlencode($uuid), 'DELETE');
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error'] ?: 'ลบหมุด Supabase ไม่สำเร็จ'];
            }
            $this->deleteSyncedMySqlStore($id);
            $this->addAuditLog($actor, "ลบร้านค้า '{$storeName}' (Supabase location)");
            return ['ok' => true, 'store_name' => $storeName];
        }

        $driver = $this->getActiveDriver();
        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT name FROM gogo_stores WHERE id = ?');
            $stmt->execute([$id]);
            $storeName = $stmt->fetchColumn() ?: $id;
            $pdo->prepare('DELETE FROM gogo_stores WHERE id = ?')->execute([$id]);
        } elseif ($driver === 'supabase') {
            $this->sb->rest('gogo_stores?id=eq.' . rawurlencode($id), 'DELETE');
        } else {
            $data = $this->readLocalStore();
            $data['stores'] = array_values(array_filter($data['stores'], function ($s) use ($id, &$storeName) {
                if ((string)$s['id'] === $id) {
                    $storeName = $s['name'];
                    return false;
                }
                return true;
            }));
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "ลบร้านค้า '{$storeName}'");
        return ['ok' => true, 'store_name' => $storeName];
    }

    public function createUser(array $input, string $actor): array
    {
        $fullName = trim($input['full_name'] ?? '');
        if ($fullName === '') {
            return ['ok' => false, 'error' => 'กรุณาระบุชื่อผู้ใช้งาน'];
        }

        $initials = mb_substr($fullName, 0, 2, 'UTF-8');
        $roleInput = (string)($input['role'] ?? 'member');
        $newUser = [
            'user_code' => 'u_' . random_int(100000, 999999),
            'full_name' => $fullName,
            'email' => trim($input['email'] ?? '') ?: null,
            'phone' => trim($input['phone'] ?? ''),
            'role' => in_array($roleInput, ['member', 'vendor', 'admin'], true) ? $roleInput : 'member',
            'status' => 'active',
            'avatar_initials' => $initials,
        ];

        $driver = $this->getActiveDriver();
        if ($driver === 'mysql' || $driver === 'hybrid') {
            try {
                $pdo = $this->mysql->getPdo();
                $stmt = $pdo->prepare(
                    'INSERT INTO gogo_profiles (user_code, full_name, display_name, email, phone, role, status, avatar_initials)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $newUser['user_code'], $newUser['full_name'], $newUser['full_name'],
                    $newUser['email'], $newUser['phone'], $newUser['role'],
                    $newUser['status'], $newUser['avatar_initials'],
                ]);
                $newUser['id'] = $pdo->lastInsertId();
            } catch (Throwable $e) {
                return ['ok' => false, 'error' => $e->getMessage()];
            }
        } elseif ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $newUser['created_at'] = date('c');
            $res = $this->sb->rest('gogo_profiles', 'POST', $newUser);
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error']];
            }
        } else {
            $data = $this->readLocalStore();
            $newUser['id'] = 'usr_' . bin2hex(random_bytes(4));
            $newUser['created_at'] = date('c');
            array_unshift($data['users'], $newUser);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "สร้างบัญชีผู้ใช้งาน '{$fullName}' ({$newUser['role']})");
        return ['ok' => true, 'user' => $newUser];
    }

    public function toggleUserStatus(string $id, string $actor): array
    {
        if (strpos($id, 'sb_so:') === 0) {
            $uuid = substr($id, 6);
            $curr = $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid) . '&select=owner_name,status', 'GET');
            $userName = $curr['data'][0]['owner_name'] ?? $uuid;
            $newStatus = (($curr['data'][0]['status'] ?? 'active') === 'active') ? 'suspended' : 'active';
            $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid), 'PATCH', ['status' => $newStatus]);
            $this->addAuditLog($actor, ($newStatus === 'suspended' ? 'ระงับบัญชีเจ้าของร้าน' : 'ปลดระงับบัญชีเจ้าของร้าน') . " '{$userName}' (Supabase)");
            return ['ok' => true, 'status' => $newStatus, 'full_name' => $userName];
        }

        $newStatus = 'suspended';
        $userName = $id;
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT full_name, status FROM gogo_profiles WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                $userName = $row['full_name'];
                $newStatus = ($row['status'] === 'active') ? 'suspended' : 'active';
                $pdo->prepare('UPDATE gogo_profiles SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
            }
        } elseif ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $curr = $this->sb->rest('gogo_profiles?id=eq.' . rawurlencode($id) . '&select=full_name,status', 'GET');
            if ($curr['ok'] && !empty($curr['data'][0])) {
                $userName = $curr['data'][0]['full_name'];
                $newStatus = ($curr['data'][0]['status'] === 'active') ? 'suspended' : 'active';
                $this->sb->rest('gogo_profiles?id=eq.' . rawurlencode($id), 'PATCH', ['status' => $newStatus]);
            }
        } else {
            $data = $this->readLocalStore();
            foreach ($data['users'] as &$u) {
                if ((string)$u['id'] === $id) {
                    $newStatus = ($u['status'] === 'active') ? 'suspended' : 'active';
                    $u['status'] = $newStatus;
                    $userName = $u['full_name'];
                    break;
                }
            }
            unset($u);
            $this->writeLocalStore($data);
        }

        $actionLabel = $newStatus === 'suspended' ? 'ระงับบัญชีผู้ใช้ชั่วคราว' : 'ปลดระงับบัญชีผู้ใช้';
        $this->addAuditLog($actor, "{$actionLabel} '{$userName}'");
        return ['ok' => true, 'status' => $newStatus, 'full_name' => $userName];
    }

    public function createPinAd(array $input, string $actor): array
    {
        $title = trim($input['title'] ?? '');
        if ($title === '') {
            return ['ok' => false, 'error' => 'กรุณาระบุชื่อแบนเนอร์/หมุดโฆษณา'];
        }

        $badgeColorInput = (string)($input['badge_color'] ?? 'emerald');
        $newPin = [
            'title' => $title,
            'lat' => (float)($input['lat'] ?? 13.7563),
            'lng' => (float)($input['lng'] ?? 100.5018),
            'radius_note' => trim($input['radius_note'] ?? 'รัศมี 5km'),
            'badge_color' => in_array($badgeColorInput, ['emerald', 'blue', 'amber'], true) ? $badgeColorInput : 'emerald',
            'status' => 'active',
            'impressions' => 0,
            'expires_at' => trim($input['expires_at'] ?? date('Y-m-d', strtotime('+30 days'))),
        ];

        $driver = $this->getActiveDriver();
        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare(
                'INSERT INTO gogo_pin_ads (title, lat, lng, radius_note, badge_color, status, impressions, expires_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $newPin['title'], $newPin['lat'], $newPin['lng'], $newPin['radius_note'],
                $newPin['badge_color'], $newPin['status'], $newPin['impressions'], $newPin['expires_at'],
            ]);
            $newPin['id'] = $pdo->lastInsertId();
        } elseif ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $newPin['created_at'] = date('c');
            $res = $this->sb->rest('gogo_pin_ads', 'POST', $newPin);
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error']];
            }
        } else {
            $data = $this->readLocalStore();
            $newPin['id'] = 'pin_' . bin2hex(random_bytes(4));
            $newPin['created_at'] = date('c');
            array_unshift($data['pin_ads'], $newPin);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "สร้างหมุดโฆษณา '{$title}'");
        return ['ok' => true, 'pin' => $newPin];
    }

    public function createCategory(array $input, string $actor): array
    {
        $name = trim($input['name'] ?? '');
        if ($name === '') {
            return ['ok' => false, 'error' => 'กรุณาระบุชื่อหมวดหมู่'];
        }

        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-')) ?: ('cat-' . random_int(100, 999));
        $newCat = [
            'slug' => $slug . '-' . random_int(10, 99),
            'name' => $name,
            'icon' => trim($input['icon'] ?? '🏷️') ?: '🏷️',
            'color_class' => trim($input['color_class'] ?? 'bg-emerald-100 text-emerald-600'),
            'store_count' => (int)($input['store_count'] ?? 0),
        ];

        $driver = $this->getActiveDriver();
        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare(
                'INSERT INTO gogo_categories (slug, name, icon, color_class, store_count) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$newCat['slug'], $newCat['name'], $newCat['icon'], $newCat['color_class'], $newCat['store_count']]);
            $newCat['id'] = $pdo->lastInsertId();
        } elseif ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $newCat['created_at'] = date('c');
            $res = $this->sb->rest('gogo_categories', 'POST', $newCat);
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error']];
            }
        } else {
            $data = $this->readLocalStore();
            $newCat['id'] = 'cat_' . bin2hex(random_bytes(4));
            $newCat['created_at'] = date('c');
            $data['categories'][] = $newCat;
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "เพิ่มหมวดหมู่ธุรกิจ '{$name}'");
        return ['ok' => true, 'category' => $newCat];
    }

    public function createPromotion(array $input, string $actor): array
    {
        $code = strtoupper(trim($input['code'] ?? ''));
        $title = trim($input['title'] ?? '');
        if ($code === '' || $title === '') {
            return ['ok' => false, 'error' => 'กรุณาระบุโค้ดและชื่อโปรโมชั่น'];
        }

        $newPromo = [
            'code' => $code,
            'title' => $title,
            'discount_text' => trim($input['discount_text'] ?? 'ส่วนลดพิเศษ'),
            'used_count' => 0,
            'max_quota' => max(1, (int)($input['max_quota'] ?? 1000)),
            'status' => 'active',
        ];

        $driver = $this->getActiveDriver();
        if ($driver === 'mysql' || $driver === 'hybrid') {
            try {
                $pdo = $this->mysql->getPdo();
                $stmt = $pdo->prepare(
                    'INSERT INTO gogo_promotions (code, title, discount_text, used_count, max_quota, status) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$newPromo['code'], $newPromo['title'], $newPromo['discount_text'], 0, $newPromo['max_quota'], 'active']);
                $newPromo['id'] = $pdo->lastInsertId();
            } catch (Throwable $e) {
                return ['ok' => false, 'error' => $e->getMessage()];
            }
        } elseif ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $newPromo['created_at'] = date('c');
            $res = $this->sb->rest('gogo_promotions', 'POST', $newPromo);
            if (!$res['ok']) {
                return ['ok' => false, 'error' => $res['error']];
            }
        } else {
            $data = $this->readLocalStore();
            $newPromo['id'] = 'prm_' . bin2hex(random_bytes(4));
            $newPromo['created_at'] = date('c');
            array_unshift($data['promotions'], $newPromo);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "สร้างโค้ดโปรโมชั่น '{$code}'");
        return ['ok' => true, 'promotion' => $newPromo];
    }

    public function togglePromotion(string $id, string $actor): array
    {
        $newStatus = 'paused';
        $code = $id;
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT code, status FROM gogo_promotions WHERE id = ?');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row) {
                $code = $row['code'];
                $newStatus = ($row['status'] === 'active') ? 'paused' : 'active';
                $pdo->prepare('UPDATE gogo_promotions SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
            }
        } elseif ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $curr = $this->sb->rest('gogo_promotions?id=eq.' . rawurlencode($id) . '&select=code,status', 'GET');
            if ($curr['ok'] && !empty($curr['data'][0])) {
                $code = $curr['data'][0]['code'];
                $newStatus = ($curr['data'][0]['status'] === 'active') ? 'paused' : 'active';
                $this->sb->rest('gogo_promotions?id=eq.' . rawurlencode($id), 'PATCH', ['status' => $newStatus]);
            }
        } else {
            $data = $this->readLocalStore();
            foreach ($data['promotions'] as &$p) {
                if ((string)$p['id'] === $id) {
                    $newStatus = ($p['status'] === 'active') ? 'paused' : 'active';
                    $p['status'] = $newStatus;
                    $code = $p['code'];
                    break;
                }
            }
            unset($p);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "สลับสถานะโปรโมชั่น '{$code}' -> {$newStatus}");
        return ['ok' => true, 'status' => $newStatus];
    }

    public function resolveReport(string $id, string $action, string $actor): array
    {
        $status = $action === 'dismiss' ? 'dismissed' : 'removed';
        $target = $id;
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT target_title FROM gogo_reports WHERE id = ?');
            $stmt->execute([$id]);
            $target = $stmt->fetchColumn() ?: $id;
            $pdo->prepare('UPDATE gogo_reports SET status = ?, resolved_at = NOW() WHERE id = ?')->execute([$status, $id]);
        } elseif ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $res = $this->sb->rest('gogo_reports?id=eq.' . rawurlencode($id), 'PATCH', ['status' => $status]);
            if ($res['ok'] && !empty($res['data'][0]['target_title'])) {
                $target = $res['data'][0]['target_title'];
            }
        } else {
            $data = $this->readLocalStore();
            foreach ($data['reports'] as &$r) {
                if ((string)$r['id'] === $id) {
                    $r['status'] = $status;
                    $target = $r['target_title'];
                    break;
                }
            }
            unset($r);
            $this->writeLocalStore($data);
        }

        $verb = $status === 'removed' ? 'ลบหมุดพิกัดต้องสงสัย' : 'ปิดเคสร้องเรียน';
        $this->addAuditLog($actor, "{$verb}: {$target}");
        return ['ok' => true, 'status' => $status];
    }

    public function toggleReviewStatus(string $id, string $actor): array
    {
        $newStatus = 'hidden';
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare('SELECT status FROM gogo_reviews WHERE id = ?');
            $stmt->execute([$id]);
            $curr = $stmt->fetchColumn();
            if ($curr !== false) {
                $newStatus = ($curr === 'published') ? 'hidden' : 'published';
                $pdo->prepare('UPDATE gogo_reviews SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
            }
        } elseif ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $curr = $this->sb->rest('gogo_reviews?id=eq.' . rawurlencode($id) . '&select=status', 'GET');
            if ($curr['ok'] && !empty($curr['data'][0])) {
                $newStatus = ($curr['data'][0]['status'] === 'published') ? 'hidden' : 'published';
                $this->sb->rest('gogo_reviews?id=eq.' . rawurlencode($id), 'PATCH', ['status' => $newStatus]);
            }
        } else {
            $data = $this->readLocalStore();
            foreach ($data['reviews'] as &$rv) {
                if ((string)$rv['id'] === $id) {
                    $newStatus = ($rv['status'] === 'published') ? 'hidden' : 'published';
                    $rv['status'] = $newStatus;
                    break;
                }
            }
            unset($rv);
            $this->writeLocalStore($data);
        }

        $this->addAuditLog($actor, "อัปเดตสถานะรีวิว #{$id} -> {$newStatus}");
        return ['ok' => true, 'status' => $newStatus];
    }

    public function getSettings(): array
    {
        $defaults = [
            'db_driver' => GOGO_DB_DRIVER,
            'mysql_host' => GOGO_MYSQL_HOST,
            'mysql_port' => GOGO_MYSQL_PORT,
            'mysql_database' => GOGO_MYSQL_DATABASE,
            'mysql_username' => GOGO_MYSQL_USERNAME,
            'mysql_password' => GOGO_MYSQL_PASSWORD,
            'gps_interval_sec' => 3,
            'gps_accuracy_m' => 15,
            'supabase_url' => GOGO_SUPABASE_URL,
            'supabase_anon_key' => GOGO_SUPABASE_ANON_KEY,
            'supabase_service_key' => GOGO_SUPABASE_SERVICE_KEY,
        ];

        if ($this->isMySqlMode()) {
            try {
                $rows = $this->mysql->getPdo()->query('SELECT setting_key, setting_value FROM gogo_settings')->fetchAll();
                foreach ($rows as $row) {
                    if ($row['setting_key'] === 'gps_interval_sec' || $row['setting_key'] === 'gps_accuracy_m') {
                        $defaults[$row['setting_key']] = (int)$row['setting_value'];
                    }
                }
            } catch (Throwable $e) {
                // Keep defaults
            }
        }

        if (file_exists(GOGO_SETTINGS_FILE)) {
            $saved = json_decode((string)@file_get_contents(GOGO_SETTINGS_FILE), true);
            if (is_array($saved)) {
                return array_merge($defaults, $saved);
            }
        }
        return $defaults;
    }

    public function saveSettings(array $input, string $actor): array
    {
        $current = $this->getSettings();
        $updated = [
            'db_driver' => in_array($input['db_driver'] ?? $current['db_driver'], ['hybrid', 'mysql', 'supabase', 'local'], true)
                ? ($input['db_driver'] ?? $current['db_driver'])
                : $current['db_driver'],
            'mysql_host' => trim((string)($input['mysql_host'] ?? $current['mysql_host'])),
            'mysql_port' => max(1, (int)($input['mysql_port'] ?? $current['mysql_port'])),
            'mysql_database' => trim((string)($input['mysql_database'] ?? $current['mysql_database'])),
            'mysql_username' => trim((string)($input['mysql_username'] ?? $current['mysql_username'])),
            'mysql_password' => (string)($input['mysql_password'] ?? $current['mysql_password']),
            'gps_interval_sec' => max(1, min(120, (int)($input['gps_interval_sec'] ?? $current['gps_interval_sec']))),
            'gps_accuracy_m' => max(1, min(500, (int)($input['gps_accuracy_m'] ?? $current['gps_accuracy_m']))),
            'supabase_url' => rtrim(trim((string)($input['supabase_url'] ?? $current['supabase_url'])), '/'),
            'supabase_anon_key' => trim((string)($input['supabase_anon_key'] ?? $current['supabase_anon_key'])),
            'supabase_service_key' => trim((string)($input['supabase_service_key'] ?? $current['supabase_service_key'])),
            'updated_at' => date('c'),
        ];

        if (strpos($updated['supabase_service_key'], '••••') !== false) {
            $updated['supabase_service_key'] = $current['supabase_service_key'];
        }
        if (strpos($updated['mysql_password'], '••••') !== false) {
            $updated['mysql_password'] = $current['mysql_password'];
        }

        @file_put_contents(GOGO_SETTINGS_FILE, json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if ($this->isMySqlMode()) {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare(
                'INSERT INTO gogo_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            $stmt->execute(['gps_interval_sec', (string)$updated['gps_interval_sec']]);
            $stmt->execute(['gps_accuracy_m', (string)$updated['gps_accuracy_m']]);
        }

        $newClient = new SupabaseClient($updated['supabase_url'], $updated['supabase_anon_key'], $updated['supabase_service_key']);
        $conn = $newClient->testConnection();
        if (($conn['schema_type'] ?? '') === 'gogo') {
            $newClient->rest('gogo_settings', 'POST', [
                ['key' => 'gps_interval_sec', 'value' => (string)$updated['gps_interval_sec']],
                ['key' => 'gps_accuracy_m', 'value' => (string)$updated['gps_accuracy_m']],
            ], ['Prefer: resolution=merge-duplicates,return=representation']);
        }

        $mysqlClient = new MySqlClient(
            $updated['mysql_host'],
            $updated['mysql_port'],
            $updated['mysql_database'],
            $updated['mysql_username'],
            $updated['mysql_password']
        );

        $this->addAuditLog($actor, 'อัปเดตการตั้งค่าระบบฐานข้อมูล, GPS และ API Keys');
        return [
            'ok' => true,
            'settings' => $updated,
            'connection' => $conn,
            'mysql_connection' => $mysqlClient->testConnection(),
        ];
    }

    public function addAuditLog(string $actor, string $action, string $result = 'SUCCESS'): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $driver = $this->getActiveDriver();

        if ($driver === 'mysql' || $driver === 'hybrid') {
            try {
                $stmt = $this->mysql->getPdo()->prepare(
                    'INSERT INTO gogo_audit_logs (actor, action, ip_address, result) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$actor, $action, $ip, $result]);
            } catch (Throwable $e) {
                // ignore logging errors
            }
            return;
        }

        $entry = [
            'actor' => $actor,
            'action' => $action,
            'ip_address' => $ip,
            'result' => $result,
            'created_at' => date('c'),
        ];

        if ($driver === 'supabase' && $this->getSupabaseSchemaType() === 'gogo') {
            $this->sb->rest('gogo_audit_logs', 'POST', $entry);
            return;
        }

        $data = $this->readLocalStore();
        $entry['id'] = 'log_' . bin2hex(random_bytes(4));
        array_unshift($data['audit_logs'], $entry);
        $data['audit_logs'] = array_slice($data['audit_logs'], 0, 100);
        $this->writeLocalStore($data);
    }

    private function mutateFlutterSupabaseStore(string $prefixedId, string $action, string $actor): array
    {
        $storeName = $prefixedId;
        $liveStatus = 'offline';

        if (strpos($prefixedId, 'sb_so:') === 0) {
            $uuid = substr($prefixedId, 6);
            $curr = $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid) . '&select=shop_name,owner_name,status', 'GET');
            $row = $curr['data'][0] ?? [];
            $storeName = $row['shop_name'] ?: ($row['owner_name'] ?? $uuid);
            if ($action === 'approve') {
                $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid), 'PATCH', ['is_verified' => true, 'status' => 'active']);
            } elseif ($action === 'reject') {
                $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid), 'PATCH', ['is_verified' => false, 'status' => 'rejected']);
            } elseif ($action === 'toggle_live' || $action === 'set_online' || $action === 'set_offline') {
                $currOpen = in_array(strtolower(trim((string)($row['status'] ?? 'active'))), ['active', 'open', 'online', 'on', '1', 'true'], true);
                $next = $action === 'set_online'
                    ? 'active'
                    : ($action === 'set_offline' ? 'suspended' : ($currOpen ? 'suspended' : 'active'));
                $liveStatus = $next === 'active' ? 'online' : 'offline';
                $this->sb->rest('shop_owner?id=eq.' . rawurlencode($uuid), 'PATCH', [
                    'status' => $next,
                    'updated_at' => date('c'),
                ]);
            }
        } elseif (strpos($prefixedId, 'sb_vn:') === 0) {
            $vid = substr($prefixedId, 6);
            $curr = $this->sb->rest('vendor?vendor_id=eq.' . rawurlencode($vid) . '&select=vendor_name,online_status', 'GET');
            $row = $curr['data'][0] ?? [];
            $storeName = $row['vendor_name'] ?? ('Vendor #' . $vid);
            if ($action === 'approve') {
                $this->sb->rest('vendor?vendor_id=eq.' . rawurlencode($vid), 'PATCH', ['admin_approval' => 1]);
            } elseif ($action === 'reject') {
                $this->sb->rest('vendor?vendor_id=eq.' . rawurlencode($vid), 'PATCH', ['admin_approval' => 0, 'online_status' => 'OFF']);
            } elseif ($action === 'toggle_live' || $action === 'set_online' || $action === 'set_offline') {
                $currOn = in_array(strtoupper(trim((string)($row['online_status'] ?? 'OFF'))), ['ON', 'OPEN', 'ONLINE', 'ACTIVE', '1', 'TRUE'], true);
                $next = $action === 'set_online'
                    ? 'ON'
                    : ($action === 'set_offline' ? 'OFF' : ($currOn ? 'OFF' : 'ON'));
                $liveStatus = $next === 'ON' ? 'online' : 'offline';
                $this->sb->rest('vendor?vendor_id=eq.' . rawurlencode($vid), 'PATCH', [
                    'online_status' => $next,
                    'updated_at' => date('c'),
                ]);
            }
        } elseif (strpos($prefixedId, 'sb_loc:') === 0) {
            $uuid = substr($prefixedId, 7);
            $curr = $this->sb->rest('location?id=eq.' . rawurlencode($uuid) . '&select=name,location_name,is_live', 'GET');
            $row = $curr['data'][0] ?? [];
            $storeName = $row['name'] ?: ($row['location_name'] ?? $uuid);
            if ($action === 'approve') {
                $this->sb->rest('location?id=eq.' . rawurlencode($uuid), 'PATCH', ['is_verified' => true]);
            } elseif ($action === 'reject') {
                $this->sb->rest('location?id=eq.' . rawurlencode($uuid), 'PATCH', ['is_verified' => false, 'is_live' => false]);
            } elseif ($action === 'toggle_live' || $action === 'set_online' || $action === 'set_offline') {
                $next = $action === 'set_online' ? true : ($action === 'set_offline' ? false : empty($row['is_live']));
                $liveStatus = $next ? 'online' : 'offline';
                $this->sb->rest('location?id=eq.' . rawurlencode($uuid), 'PATCH', ['is_live' => $next]);
            }
        }

        $verb = $action === 'approve'
            ? "อนุมัติตรา Verified ร้านค้า '{$storeName}' (Supabase)"
            : ($action === 'reject'
                ? "ปฏิเสธคำขอ Verified ร้านค้า '{$storeName}' (Supabase)"
                : ($liveStatus === 'online' ? "เปิดร้าน '{$storeName}' (Supabase)" : "ปิดร้าน '{$storeName}' (Supabase)"));

        if ($this->isMySqlMode()) {
            $this->ensureStoreSyncSchema();
            $pdo = $this->mysql->getPdo();
            if ($action === 'approve') {
                $pdo->prepare("UPDATE gogo_stores SET verified_status = 'verified', verified_at = NOW() WHERE external_ref = ?")->execute([$prefixedId]);
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE gogo_stores SET verified_status = 'rejected', live_status = 'offline' WHERE external_ref = ?")->execute([$prefixedId]);
            } elseif ($action === 'toggle_live' || $action === 'set_online' || $action === 'set_offline') {
                $pdo->prepare('UPDATE gogo_stores SET live_status = ? WHERE external_ref = ?')->execute([$liveStatus, $prefixedId]);
            }
        }

        $this->addAuditLog($actor, $verb);

        return ['ok' => true, 'store_name' => $storeName, 'live_status' => $liveStatus];
    }

    public function syncSupabaseToMySql(string $actor): array
    {
        if (!$this->isMySqlMode()) {
            return ['ok' => false, 'error' => 'ไม่พบการเชื่อมต่อ MySQL Local (gogoapp_travel_db)'];
        }
        $sbSchema = $this->getSupabaseSchemaType();
        if ($sbSchema === 'none') {
            return ['ok' => false, 'error' => 'ไม่สามารถเชื่อมต่อ Supabase ได้'];
        }

        $sbStores = [];
        if ($sbSchema === 'gogo') {
            $sbData = $this->fetchSupabaseGogoData();
            $sbStores = $sbData['stores'] ?? [];
        } else {
            $sbFlutter = $this->fetchSupabaseFlutterData();
            $sbStores = $sbFlutter['stores'];
        }

        $sbStores = $this->normalizeStoresCollection($sbStores);
        $res = $this->upsertStoresIntoMySql($sbStores);
        $this->addAuditLog($actor, "Sync ร้านค้าจาก Supabase ลง MySQL สำเร็จ ({$res['total']} รายการ: เพิ่มใหม่ {$res['inserted']}, อัปเดต {$res['updated']})");

        return [
            'ok' => true,
            'inserted' => $res['inserted'],
            'updated' => $res['updated'],
            'total' => $res['total'],
        ];
    }

    private function ensureStoreSyncSchema(): void
    {
        static $checked = false;
        if ($checked || !$this->isMySqlMode()) {
            return;
        }
        $checked = true;
        try {
            $pdo = $this->mysql->getPdo();
            $col = $pdo->query("SHOW COLUMNS FROM gogo_stores LIKE 'external_ref'")->fetch();
            if (!$col) {
                $pdo->exec('ALTER TABLE gogo_stores ADD COLUMN external_ref VARCHAR(120) NULL AFTER id, ADD UNIQUE KEY uq_stores_external_ref (external_ref)');
            }
        } catch (Throwable $e) {
            // Ignore if already exists
        }
    }

    private function upsertStoresIntoMySql(array $sbStores): array
    {
        if (!$this->isMySqlMode() || empty($sbStores)) {
            return ['inserted' => 0, 'updated' => 0, 'total' => 0, 'map' => []];
        }

        $this->ensureStoreSyncSchema();
        $pdo = $this->mysql->getPdo();

        $existingRows = $pdo->query('SELECT id, external_ref FROM gogo_stores WHERE external_ref IS NOT NULL')->fetchAll();
        $existingMap = [];
        foreach ($existingRows as $er) {
            $existingMap[(string)$er['external_ref']] = (int)$er['id'];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO gogo_stores
                (external_ref, name, description, category_name, category_icon, owner_name, phone, province, address, lat, lng, cover_image_url, verified_status, live_status, rating, promo_text)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                name = VALUES(name),
                description = VALUES(description),
                category_name = VALUES(category_name),
                category_icon = VALUES(category_icon),
                owner_name = VALUES(owner_name),
                phone = VALUES(phone),
                province = VALUES(province),
                address = VALUES(address),
                lat = VALUES(lat),
                lng = VALUES(lng),
                cover_image_url = VALUES(cover_image_url),
                verified_status = VALUES(verified_status),
                live_status = VALUES(live_status),
                rating = VALUES(rating),
                promo_text = VALUES(promo_text)'
        );

        $inserted = 0;
        $updated = 0;

        foreach ($sbStores as $s) {
            $rawId = (string)($s['id'] ?? '');
            if ($rawId === '') {
                continue;
            }
            $extRef = strpos($rawId, 'sb_') === 0 ? $rawId : ('sb_gogo:' . $rawId);
            $lat = max(-90.0, min(90.0, (float)($s['lat'] ?? 13.7563)));
            $lng = max(-180.0, min(180.0, (float)($s['lng'] ?? 100.5018)));
            $verified = in_array($s['verified_status'] ?? 'pending', ['pending', 'verified', 'rejected'], true)
                ? $s['verified_status']
                : 'pending';
            $live = in_array($s['live_status'] ?? 'offline', ['online', 'offline'], true)
                ? $s['live_status']
                : 'offline';
            $rating = max(0.0, min(5.0, (float)($s['rating'] ?? 4.8)));
            $cover = (string)($s['cover_image_url'] ?? ($s['logo_url'] ?? ''));

            try {
                $stmt->execute([
                    mb_substr($extRef, 0, 120, 'UTF-8'),
                    mb_substr((string)($s['name'] ?? 'ร้านค้า Supabase'), 0, 200, 'UTF-8'),
                    (string)($s['description'] ?? ''),
                    mb_substr((string)($s['category_name'] ?? 'ร้านค้าชุมชน'), 0, 150, 'UTF-8'),
                    mb_substr((string)($s['category_icon'] ?? '🏪'), 0, 30, 'UTF-8'),
                    mb_substr((string)($s['owner_name'] ?? '-'), 0, 150, 'UTF-8'),
                    mb_substr((string)($s['phone'] ?? ''), 0, 50, 'UTF-8'),
                    mb_substr((string)($s['province'] ?? 'กรุงเทพมหานคร'), 0, 100, 'UTF-8'),
                    mb_substr((string)($s['address'] ?? ''), 0, 500, 'UTF-8'),
                    $lat,
                    $lng,
                    $cover !== '' ? mb_substr($cover, 0, 500, 'UTF-8') : null,
                    $verified,
                    $live,
                    $rating,
                    !empty($s['promo_text']) ? mb_substr((string)$s['promo_text'], 0, 255, 'UTF-8') : null,
                ]);
                if (isset($existingMap[$extRef])) {
                    $updated++;
                } else {
                    $inserted++;
                    $existingMap[$extRef] = (int)$pdo->lastInsertId();
                }
            } catch (Throwable $e) {
                // Skip invalid row without breaking dashboard load
            }
        }

        return [
            'inserted' => $inserted,
            'updated' => $updated,
            'total' => $inserted + $updated,
            'map' => $existingMap,
        ];
    }

    private function syncSingleStoreToMySqlByRef(string $extRef, array $fields): void
    {
        if (!$this->isMySqlMode()) {
            return;
        }
        $this->ensureStoreSyncSchema();
        try {
            $pdo = $this->mysql->getPdo();
            $stmt = $pdo->prepare(
                'UPDATE gogo_stores
                 SET name = ?, description = ?, category_name = ?, category_icon = ?, owner_name = ?, phone = ?, address = COALESCE(NULLIF(?, ""), address), lat = ?, lng = ?, verified_status = ?, live_status = ?, promo_text = ?, cover_image_url = COALESCE(?, cover_image_url)
                 WHERE external_ref = ?'
            );
            $stmt->execute([
                mb_substr((string)$fields['name'], 0, 200, 'UTF-8'),
                (string)$fields['description'],
                mb_substr((string)$fields['categoryName'], 0, 150, 'UTF-8'),
                mb_substr((string)$fields['categoryIcon'], 0, 30, 'UTF-8'),
                mb_substr((string)$fields['ownerName'], 0, 150, 'UTF-8'),
                mb_substr((string)$fields['phone'], 0, 50, 'UTF-8'),
                (string)($fields['address'] ?? ''),
                (float)$fields['lat'],
                (float)$fields['lng'],
                $fields['verifiedStatus'],
                $fields['liveStatus'],
                $fields['promoText'],
                $fields['coverImageUrl'] ?? null,
                $extRef,
            ]);
        } catch (Throwable $e) {
            // Ignore sync error
        }
    }

    private function deleteSyncedMySqlStore(string $extRef): void
    {
        if (!$this->isMySqlMode()) {
            return;
        }
        $this->ensureStoreSyncSchema();
        try {
            $this->mysql->getPdo()->prepare('DELETE FROM gogo_stores WHERE external_ref = ?')->execute([$extRef]);
        } catch (Throwable $e) {
            // Ignore
        }
    }

    private function fetchSupabaseGogoData(): array
    {
        $out = [];
        $map = [
            'stores' => 'gogo_stores?select=*&order=created_at.desc',
            'users' => 'gogo_profiles?select=*&order=created_at.desc',
            'live_locations' => 'gogo_live_locations?select=*&order=updated_at.desc',
            'pin_ads' => 'gogo_pin_ads?select=*&order=created_at.desc',
            'categories' => 'gogo_categories?select=*&order=store_count.desc',
            'reviews' => 'gogo_reviews?select=*&order=created_at.desc',
            'promotions' => 'gogo_promotions?select=*&order=created_at.desc',
            'reports' => 'gogo_reports?select=*&order=created_at.desc',
            'audit_logs' => 'gogo_audit_logs?select=*&order=created_at.desc&limit=50',
        ];
        foreach ($map as $key => $endpoint) {
            $res = $this->sb->rest($endpoint, 'GET');
            if ($res['ok'] && is_array($res['data'])) {
                $out[$key] = $res['data'];
            }
        }
        return $out;
    }

    private function fetchSupabaseFlutterData(): array
    {
        $stores = [];
        $users = [];
        $liveLocations = [];
        $reviews = [];

        $shopOwnerImageById = [];
        $shopOwnerImageByName = [];

        $shopRes = $this->sb->rest('shop_owner?select=*&order=created_at.desc&limit=50', 'GET');
        if ($shopRes['ok'] && is_array($shopRes['data'])) {
            foreach ($shopRes['data'] as $row) {
                $cat = trim((string)($row['category'] ?? 'ร้านค้าพาร์ทเนอร์')) ?: 'ร้านค้าพาร์ทเนอร์';
                $name = trim((string)($row['shop_name'] ?: ($row['display_name'] ?: ($row['owner_name'] ?? 'ร้านค้า'))));
                $rawStatus = strtolower(trim((string)($row['status'] ?? 'active')));
                $isActive = in_array($rawStatus, ['active', 'open', 'online', 'on', '1', 'true'], true);
                $verifiedStatus = !empty($row['is_verified'])
                    ? 'verified'
                    : (($rawStatus === 'rejected') ? 'rejected' : 'pending');

                $lat = (float)($row['latitude'] ?: 13.7563);
                $lng = (float)($row['longitude'] ?: 100.5018);

                $bestImg = $this->pickRenderableImage((string)($row['cover_image_url'] ?? ''), (string)($row['logo_url'] ?? ''));
                if ($bestImg === '') {
                    $bestImg = $this->guessCategoryFallbackImage($cat, $name);
                }
                if (!empty($row['id'])) {
                    $shopOwnerImageById[(string)$row['id']] = $bestImg;
                }
                if ($name !== '') {
                    $shopOwnerImageByName[mb_strtolower($name, 'UTF-8')] = $bestImg;
                }

                $addrParts = array_filter([
                    trim((string)($row['address'] ?? '')),
                    trim((string)($row['subdistrict'] ?? '')),
                    trim((string)($row['district'] ?? '')),
                    trim((string)($row['province'] ?? '')),
                    trim((string)($row['postal_code'] ?? '')),
                ], fn($p) => $p !== '');
                $fullAddress = implode(' ', array_values(array_unique($addrParts)));

                $stores[] = [
                    'id' => 'sb_so:' . $row['id'],
                    'name' => $name,
                    'description' => $row['bio'] ?: ($fullAddress ?: 'พาร์ทเนอร์ Supabase (shop_owner)'),
                    'category_name' => $cat,
                    'category_icon' => $this->guessCategoryIcon($cat),
                    'owner_name' => $row['owner_name'] ?? '-',
                    'phone' => $row['phone'] ?? '-',
                    'email' => $row['email'] ?? '',
                    'address' => $fullAddress,
                    'province' => $row['province'] ?? '',
                    'logo_url' => $this->pickRenderableImage((string)($row['logo_url'] ?? ''), $bestImg),
                    'cover_image_url' => $bestImg,
                    'lat' => $lat,
                    'lng' => $lng,
                    'verified_status' => $verifiedStatus,
                    'live_status' => $isActive ? 'online' : 'offline',
                    'rating' => 4.8,
                    'promo_text' => null,
                    'source' => 'supabase:shop_owner',
                    'updated_at' => $row['updated_at'] ?? ($row['created_at'] ?? date('c')),
                    'created_at' => $row['created_at'] ?? date('c'),
                ];

                if (!empty($row['owner_name'])) {
                    $users[] = [
                        'id' => 'sb_so:' . $row['id'],
                        'user_code' => 'sb_' . substr((string)$row['id'], 0, 6),
                        'full_name' => $row['owner_name'],
                        'email' => $row['email'] ?? '-',
                        'phone' => $row['phone'] ?? '-',
                        'role' => 'vendor',
                        'status' => $isActive ? 'active' : 'suspended',
                        'avatar_initials' => mb_substr($row['owner_name'], 0, 2, 'UTF-8'),
                        'created_at' => $row['created_at'] ?? date('c'),
                    ];
                }

                if ($isActive) {
                    $liveLocations[] = [
                        'id' => 'sb_loc_so_' . $row['id'],
                        'entity_type' => 'store',
                        'entity_name' => $name,
                        'lat' => $lat,
                        'lng' => $lng,
                        'speed_kmh' => 0,
                        'accuracy_m' => 10,
                        'battery_pct' => 95,
                        'event_note' => 'Supabase Live • ' . $cat,
                        'updated_at' => $row['updated_at'] ?? ($row['created_at'] ?? date('c')),
                    ];
                }
            }
        }

        $vendorRes = $this->sb->rest('vendor?select=*&order=vendor_id.desc&limit=50', 'GET');
        if ($vendorRes['ok'] && is_array($vendorRes['data'])) {
            $shopTypeMap = [1 => 'ร้านอาหาร', 2 => 'ร้านกาแฟ/เครื่องดื่ม', 3 => 'มินิมาร์ท', 4 => 'บริการชุมชน'];
            foreach ($vendorRes['data'] as $row) {
                $cat = $shopTypeMap[(int)($row['shop_type'] ?? 3)] ?? 'ร้านค้าพาร์ทเนอร์';
                $rawOnline = strtoupper(trim((string)($row['online_status'] ?? 'OFF')));
                $isOnline = in_array($rawOnline, ['ON', 'OPEN', 'ONLINE', 'ACTIVE', '1', 'TRUE'], true);
                $isApproved = ((int)($row['admin_approval'] ?? 0) === 1);
                $lat = (float)($row['lat'] ?: 13.7563);
                $lng = (float)($row['lng'] ?: 100.5018);

                $stores[] = [
                    'id' => 'sb_vn:' . $row['vendor_id'],
                    'name' => $row['vendor_name'] ?? ('Vendor #' . $row['vendor_id']),
                    'description' => $row['description'] ?: ($row['vendor_loc'] ?? 'Supabase (vendor)'),
                    'category_name' => $cat,
                    'category_icon' => $this->guessCategoryIcon($cat),
                    'owner_name' => $row['owner'] ?? '-',
                    'phone' => $row['vendor_phone'] ?? '-',
                    'email' => $row['vendor_email'] ?? '',
                    'address' => $row['vendor_loc'] ?? '',
                    'logo_url' => $this->pickRenderableImage((string)($row['vendor_logo'] ?? ''), (string)($row['cover_image_url'] ?? ($row['image_url'] ?? ''))),
                    'cover_image_url' => $this->pickRenderableImage((string)($row['cover_image_url'] ?? ($row['image_url'] ?? '')), (string)($row['vendor_logo'] ?? '')),
                    'lat' => $lat,
                    'lng' => $lng,
                    'verified_status' => $isApproved ? 'verified' : 'pending',
                    'live_status' => $isOnline ? 'online' : 'offline',
                    'rating' => 4.7,
                    'promo_text' => null,
                    'source' => 'supabase:vendor',
                    'updated_at' => $row['updated_at'] ?? ($row['created_at'] ?? date('c')),
                    'created_at' => $row['created_at'] ?? date('c'),
                ];

                if ($isOnline) {
                    $liveLocations[] = [
                        'id' => 'sb_loc_vn_' . $row['vendor_id'],
                        'entity_type' => 'store',
                        'entity_name' => $row['vendor_name'] ?? ('Vendor #' . $row['vendor_id']),
                        'lat' => $lat,
                        'lng' => $lng,
                        'speed_kmh' => 0,
                        'accuracy_m' => 10,
                        'battery_pct' => 98,
                        'event_note' => 'Supabase Vendor Live • ' . $cat,
                        'updated_at' => $row['updated_at'] ?? ($row['created_at'] ?? date('c')),
                    ];
                }
            }
        }

        $locRes = $this->sb->rest('location?select=*&order=created_at.desc&limit=50', 'GET');
        if ($locRes['ok'] && is_array($locRes['data'])) {
            foreach ($locRes['data'] as $row) {
                $cat = $row['category_name'] ?: 'จุดปักหมุดชุมชน';
                $locName = trim((string)($row['name'] ?: ($row['location_name'] ?? 'Location')));
                $locImg = $this->pickRenderableImage((string)($row['image_url'] ?? ''), '');
                if ($locImg === '' && !empty($row['shop_owner_id']) && isset($shopOwnerImageById[(string)$row['shop_owner_id']])) {
                    $locImg = $shopOwnerImageById[(string)$row['shop_owner_id']];
                }
                if ($locImg === '' && isset($shopOwnerImageByName[mb_strtolower($locName, 'UTF-8')])) {
                    $locImg = $shopOwnerImageByName[mb_strtolower($locName, 'UTF-8')];
                }
                if ($locImg === '') {
                    $locImg = $this->guessCategoryFallbackImage($cat, $locName);
                }

                $stores[] = [
                    'id' => 'sb_loc:' . $row['id'],
                    'name' => $locName,
                    'description' => $row['description'] ?: ($row['address'] ?? 'Supabase (location)'),
                    'category_name' => $cat,
                    'category_icon' => '📍',
                    'owner_name' => 'Supabase Location',
                    'phone' => $row['phone_number'] ?? '-',
                    'email' => $row['email'] ?? '',
                    'address' => $row['address'] ?? '',
                    'logo_url' => $locImg,
                    'cover_image_url' => $locImg,
                    'lat' => (float)($row['latitude'] ?: 13.7563),
                    'lng' => (float)($row['longitude'] ?: 100.5018),
                    'verified_status' => !empty($row['is_verified']) ? 'verified' : 'pending',
                    'live_status' => !empty($row['is_live']) ? 'online' : 'offline',
                    'rating' => (float)($row['rating'] ?: 4.8),
                    'promo_text' => $row['promotion_tag'] ?? null,
                    'source' => 'supabase:location',
                    'created_at' => $row['created_at'] ?? date('c'),
                ];
            }
        }

        $revRes = $this->sb->rest('review?select=*&limit=30', 'GET');
        if ($revRes['ok'] && is_array($revRes['data'])) {
            foreach ($revRes['data'] as $r) {
                $reviews[] = [
                    'id' => 'sb_rev_' . ($r['id'] ?? uniqid()),
                    'store_name' => $r['store_name'] ?? 'ร้านค้าชุมชน',
                    'reviewer_name' => $r['reviewer_name'] ?? ($r['user_name'] ?? 'สมาชิก'),
                    'rating' => (int)($r['rating'] ?? 5),
                    'comment' => $r['comment'] ?? ($r['review'] ?? ''),
                    'status' => 'published',
                    'created_at' => $r['created_at'] ?? date('c'),
                ];
            }
        }

        return [
            'stores' => $stores,
            'users' => $users,
            'live_locations' => array_slice($liveLocations, 0, 12),
            'reviews' => $reviews,
        ];
    }

    private function mergeUniqueUsers(array $primary, array $secondary): array
    {
        $seen = [];
        $merged = [];
        foreach (array_merge($primary, $secondary) as $u) {
            $key = strtolower(trim((string)($u['email'] ?? '') . '|' . ($u['full_name'] ?? '')));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $merged[] = $u;
        }
        return $merged;
    }

    private function normalizeStoresCollection(array $stores): array
    {
        return array_map(function ($s) {
            $img = $this->pickRenderableImage((string)($s['cover_image_url'] ?? ''), (string)($s['logo_url'] ?? ''));
            if ($img === '') {
                $img = $this->guessCategoryFallbackImage((string)($s['category_name'] ?? ''), (string)($s['name'] ?? ''));
            }
            $s['cover_image_url'] = $img;
            if (empty($s['logo_url']) || $this->pickRenderableImage((string)$s['logo_url'], '') === '') {
                $s['logo_url'] = $img;
            }

            $lat = (float)($s['lat'] ?? 0);
            $lng = (float)($s['lng'] ?? 0);
            if ($lat !== 0.0 && $lng !== 0.0) {
                $matched = $this->reconcileMapMatchedAddress(
                    $lat,
                    $lng,
                    (string)($s['address'] ?? ''),
                    (string)($s['province'] ?? '')
                );
                if (!empty($matched['address'])) {
                    $s['address'] = $matched['address'];
                }
                if (!empty($matched['province'])) {
                    $s['province'] = $matched['province'];
                }
            }

            return $s;
        }, $stores);
    }

    private function reconcileMapMatchedAddress(float $lat, float $lng, string $address, string $province): array
    {
        $combined = $address . ' ' . $province;
        $provinceBounds = [
            'กรุงเทพ' => [13.45, 14.05, 100.28, 100.98],
            'ราชบุรี' => [13.10, 13.98, 99.15, 100.12],
            'นครปฐม' => [13.68, 14.18, 99.88, 100.38],
            'เชียงใหม่' => [17.20, 20.15, 98.00, 99.60],
            'ขอนแก่น' => [15.60, 17.10, 101.70, 103.25],
            'ประจวบ' => [10.90, 12.75, 99.10, 100.05],
            'ลพบุรี' => [14.65, 15.75, 100.35, 101.45],
        ];

        $needsReverse = trim($address) === '';
        if (!$needsReverse) {
            foreach ($provinceBounds as $kw => $b) {
                if (mb_strpos($combined, $kw, 0, 'UTF-8') !== false) {
                    if ($lat < $b[0] || $lat > $b[1] || $lng < $b[2] || $lng > $b[3]) {
                        $needsReverse = true;
                    }
                    break;
                }
            }
        }

        if (!$needsReverse) {
            return ['address' => $address, 'province' => $province];
        }

        $cacheKey = round($lat, 3) . ',' . round($lng, 3);
        $cacheFile = GOGO_DATA_DIR . '/geocode_cache.json';
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            if (file_exists($cacheFile)) {
                $decoded = json_decode((string)@file_get_contents($cacheFile), true);
                if (is_array($decoded)) {
                    $cache = $decoded;
                }
            }
        }

        if (isset($cache[$cacheKey]['address']) && $cache[$cacheKey]['address'] !== '') {
            return [
                'address' => (string)$cache[$cacheKey]['address'],
                'province' => (string)($cache[$cacheKey]['province'] ?? $province),
            ];
        }

        // Fallback reverse lookup via OpenStreetMap Nominatim (short 2s timeout)
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 2.0,
                'header' => "User-Agent: GoGoAppBackOffice/1.0\r\n",
            ],
        ]);
        $url = 'https://nominatim.openstreetmap.org/reverse?format=json&lat=' . rawurlencode((string)$lat) . '&lon=' . rawurlencode((string)$lng) . '&accept-language=th';
        $raw = @file_get_contents($url, false, $ctx);
        $data = $raw ? json_decode($raw, true) : null;
        if (is_array($data) && !empty($data['address'])) {
            $a = $data['address'];
            $parts = array_filter([
                $a['road'] ?? ($a['hamlet'] ?? ($a['village'] ?? '')),
                $a['suburb'] ?? ($a['quarter'] ?? ($a['town'] ?? ($a['city_district'] ?? ''))),
                $a['county'] ?? ($a['district'] ?? ''),
                $a['state'] ?? ($a['city'] ?? ''),
                $a['postcode'] ?? '',
            ], fn($p) => trim((string)$p) !== '');
            $resolvedAddr = implode(' ', array_values(array_unique($parts)));
            $resolvedProv = (string)($a['state'] ?? ($a['city'] ?? $province));
            if ($resolvedAddr !== '') {
                $cache[$cacheKey] = [
                    'address' => $resolvedAddr,
                    'province' => $resolvedProv,
                    'updated_at' => date('c'),
                ];
                @file_put_contents($cacheFile, json_encode($cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return ['address' => $resolvedAddr, 'province' => $resolvedProv];
            }
        }

        return ['address' => $address, 'province' => $province];
    }

    private function pickRenderableImage(string $primary, string $fallback): string
    {
        foreach ([$primary, $fallback] as $url) {
            $u = trim($url);
            if ($u === '') {
                continue;
            }
            $path = strtolower((string)parse_url($u, PHP_URL_PATH));
            if (substr($path, -5) === '.heic' || substr($path, -5) === '.heif') {
                continue;
            }
            return $u;
        }
        return '';
    }

    private function guessCategoryFallbackImage(string $category, string $name = ''): string
    {
        $text = mb_strtolower($category . ' ' . $name, 'UTF-8');
        if (mb_strpos($text, 'เช่ารถ') !== false || mb_strpos($text, 'คาร์เร้นท์') !== false || mb_strpos($text, 'รถ') !== false) {
            return 'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'ต้นไม้') !== false || mb_strpos($text, 'ดอกไม้') !== false || mb_strpos($text, 'สวน') !== false) {
            return 'https://images.unsplash.com/photo-1466692476868-aef1dfb1e735?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'ทัวร์') !== false || mb_strpos($text, 'นำเที่ยว') !== false) {
            return 'https://images.unsplash.com/photo-1528181304800-259b08848526?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'เครป') !== false || mb_strpos($text, 'ขนม') !== false || mb_strpos($text, 'เบเกอรี') !== false) {
            return 'https://images.unsplash.com/photo-1519676867240-f03562e64548?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'ก๋วยเตี๋ยว') !== false || mb_strpos($text, 'ราเมง') !== false || mb_strpos($text, 'อาหาร') !== false || mb_strpos($text, 'ส้มตำ') !== false) {
            return 'https://images.unsplash.com/photo-1555126634-323283e090fa?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'กาแฟ') !== false || mb_strpos($text, 'คาเฟ่') !== false || mb_strpos($text, 'ชา') !== false) {
            return 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'ช่าง') !== false || mb_strpos($text, 'แอร์') !== false || mb_strpos($text, 'ซ่อม') !== false) {
            return 'https://images.unsplash.com/photo-1581092918056-0c4c3acd3789?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'ท่องเที่ยว') !== false || mb_strpos($text, 'ฟาร์ม') !== false || mb_strpos($text, 'เกษตร') !== false || mb_strpos($text, 'รีสอร์ท') !== false) {
            return 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'มินิมาร์ท') !== false || mb_strpos($text, 'สินค้า') !== false || mb_strpos($text, 'ร้านค้า') !== false) {
            return 'https://images.unsplash.com/photo-1534723452862-4c874018d66d?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'สปา') !== false || mb_strpos($text, 'นวด') !== false || mb_strpos($text, 'ความงาม') !== false) {
            return 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=800&q=80';
        }
        if (mb_strpos($text, 'ซัก') !== false) {
            return 'https://images.unsplash.com/photo-1545173168-9f1947eebb7f?auto=format&fit=crop&w=800&q=80';
        }
        return 'https://images.unsplash.com/photo-1555396273-367ea4eb4db5?auto=format&fit=crop&w=800&q=80';
    }

    private function guessCategoryIcon(string $category): string
    {
        if (mb_strpos($category, 'อาหาร') !== false || mb_strpos($category, 'ก๋วยเตี๋ยว') !== false) {
            return '🍜';
        }
        if (mb_strpos($category, 'มินิมาร์ท') !== false || mb_strpos($category, 'สินค้า') !== false) {
            return '🛒';
        }
        if (mb_strpos($category, 'ซัก') !== false) {
            return '🧺';
        }
        if (mb_strpos($category, 'นวด') !== false || mb_strpos($category, 'สปา') !== false) {
            return '💆';
        }
        if (mb_strpos($category, 'ช่าง') !== false || mb_strpos($category, 'ซ่อม') !== false) {
            return '🛠️';
        }
        if (mb_strpos($category, 'ท่องเที่ยว') !== false) {
            return '🏞️';
        }
        return '🏪';
    }

    private function computeKpis(array $store): array
    {
        $stores = $store['stores'] ?? [];
        $users = $store['users'] ?? [];
        $reports = $store['reports'] ?? [];

        $activeStores = 0;
        $pendingApprovals = 0;
        $verifiedStores = 0;
        foreach ($stores as $s) {
            if (($s['live_status'] ?? '') === 'online') {
                $activeStores++;
            }
            if (($s['verified_status'] ?? '') === 'pending') {
                $pendingApprovals++;
            }
            if (($s['verified_status'] ?? '') === 'verified') {
                $verifiedStores++;
            }
        }

        $openReports = 0;
        foreach ($reports as $r) {
            if (($r['status'] ?? 'open') === 'open') {
                $openReports++;
            }
        }

        $vendorsCount = 0;
        $suspendedCount = 0;
        $membersCount = 0;
        foreach ($users as $u) {
            if (($u['status'] ?? '') === 'suspended') {
                $suspendedCount++;
            }
            if (($u['role'] ?? '') === 'vendor') {
                $vendorsCount++;
            } else {
                $membersCount++;
            }
        }

        return [
            'total_users' => count($users),
            'members_count' => $membersCount,
            'vendors_count' => $vendorsCount,
            'suspended_count' => $suspendedCount,
            'total_stores' => count($stores),
            'verified_stores' => $verifiedStores,
            'active_stores' => $activeStores,
            'pending_approvals' => $pendingApprovals,
            'open_reports' => $openReports,
        ];
    }

    private function buildMapPins(array $store): array
    {
        $pins = [];
        foreach ($store['stores'] ?? [] as $s) {
            $pins[] = [
                'id' => $s['id'],
                'name' => $s['name'],
                'category' => $s['category_name'] ?? '',
                'category_icon' => $s['category_icon'] ?? '🏪',
                'owner_name' => $s['owner_name'] ?? '',
                'address' => $s['address'] ?: ($s['province'] ?? ''),
                'province' => $s['province'] ?? '',
                'cover_image_url' => $s['cover_image_url'] ?? '',
                'logo_url' => $s['logo_url'] ?? '',
                'lat' => (float)($s['lat'] ?? 13.7563),
                'lng' => (float)($s['lng'] ?? 100.5018),
                'status' => ($s['live_status'] ?? 'offline') === 'online' ? 'online' : 'offline',
                'phone' => $s['phone'] ?? '',
                'rating' => $s['rating'] ?? null,
                'promo' => $s['promo_text'] ?? null,
                'verified' => ($s['verified_status'] ?? '') === 'verified',
                'updated_at' => $s['updated_at'] ?? ($s['created_at'] ?? null),
            ];
        }

        foreach ($store['live_locations'] ?? [] as $loc) {
            if (($loc['entity_type'] ?? 'member') === 'member') {
                $pins[] = [
                    'id' => $loc['id'],
                    'name' => $loc['entity_name'],
                    'category' => 'สมาชิกเคลื่อนที่',
                    'lat' => (float)($loc['lat'] ?? 13.7480),
                    'lng' => (float)($loc['lng'] ?? 100.5120),
                    'status' => 'member',
                    'speed' => isset($loc['speed_kmh']) ? ($loc['speed_kmh'] . ' km/h') : '12 km/h',
                ];
            }
        }

        return $pins;
    }

    private function readLocalStore(): array
    {
        if (file_exists(GOGO_STORE_FILE)) {
            $decoded = json_decode((string)@file_get_contents(GOGO_STORE_FILE), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        $seed = $this->defaultSeedData();
        $this->writeLocalStore($seed);
        return $seed;
    }

    private function writeLocalStore(array $data): void
    {
        @file_put_contents(GOGO_STORE_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function defaultSeedData(): array
    {
        $now = time();
        return [
            'stores' => [
                [
                    'id' => 'st_1001',
                    'name' => 'วิสาหกิจชุมชนวัลลภาฟาร์ม',
                    'description' => 'ท่องเที่ยวเชิงเกษตร & โฮมสเตย์',
                    'category_name' => 'สถานที่ท่องเที่ยว',
                    'category_icon' => '🏞️',
                    'owner_name' => 'สมชาย ใจดี',
                    'phone' => '089-999-7788',
                    'lat' => 15.2415,
                    'lng' => 101.0254,
                    'verified_status' => 'pending',
                    'live_status' => 'offline',
                    'rating' => 4.7,
                    'promo_text' => null,
                    'created_at' => date('c', $now - 1800),
                ],
                [
                    'id' => 'st_1002',
                    'name' => 'ช่างแอร์บริการด่วน 24 ชม.',
                    'description' => 'บริการช่างซ่อมบำรุงในพื้นที่',
                    'category_name' => 'บริการช่าง & ซ่อม',
                    'category_icon' => '🛠️',
                    'owner_name' => 'วิชัย สุขใจ',
                    'phone' => '062-111-2233',
                    'lat' => 13.7563,
                    'lng' => 100.5018,
                    'verified_status' => 'pending',
                    'live_status' => 'offline',
                    'rating' => 4.6,
                    'promo_text' => null,
                    'created_at' => date('c', $now - 3600),
                ],
            ],
            'users' => [],
            'live_locations' => [],
            'pin_ads' => [],
            'categories' => [],
            'reviews' => [],
            'promotions' => [],
            'reports' => [],
            'audit_logs' => [],
        ];
    }
}
