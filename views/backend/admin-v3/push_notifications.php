<?php
/**
 * View: Push Notification Studio (FCM HTTP v1 Sender + Live Android/iOS Preview)
 * Path: views/backend/admin-v3/push_notifications.php
 */

$pushStatus     = $pushStatus ?? [];
$recentArticles = array_slice($recentArticles ?? [], 0, 15);
$saReady        = !empty($pushStatus['service_account_ready']);
$defaultTopic   = $pushStatus['fcm_topic'] ?? 'all';
$recentLogs     = $pushStatus['recent_logs'] ?? [];

$defaultTitle = 'มีข่าวใหม่ให้อัปเดต • TechThaiNews';
$defaultBody  = 'อัปเดตข่าวเทคโนโลยี ปัญญาประดิษฐ์ และแกดเจ็ตล่าสุด อ่านรายละเอียดได้เลย';
$defaultImage = '';
$defaultLink  = defined('BASE_URL') ? rtrim(BASE_URL, '/') . '/' : 'https://www.pongploydev.xyz/TechThaiNews/';
if (!empty($recentArticles[0])) {
    $first = $recentArticles[0];
    $defaultTitle = 'มีข่าวใหม่ให้อัปเดต • ' . ($first['source_label'] ?? 'TechThaiNews');
    $defaultBody  = $first['title'] ?? $defaultBody;
    $defaultImage = RssFeedService::getThumbnail($first, 0);
    $defaultLink  = (defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://www.pongploydev.xyz/TechThaiNews')
        . '/news_detail.php?id=' . urlencode((string)($first['id'] ?? ''))
        . '&group=' . urlencode((string)($first['group_key'] ?? 'tech-business'));
}
?>

<style>
.push-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #0ea5e9 100%);
    border-radius: 20px;
    padding: 26px 30px;
    color: #ffffff;
    margin-bottom: 24px;
    box-shadow: 0 14px 34px -10px rgba(14, 165, 233, 0.35);
    position: relative;
    overflow: hidden;
}
.push-hero h2 { margin: 0 0 6px; font-size: 24px; font-weight: 800; color: #fff; }
.push-hero p { margin: 0 0 14px; font-size: 13.5px; color: #bae6fd; }
.push-chips { display: flex; gap: 10px; flex-wrap: wrap; }
.push-chip {
    background: rgba(255,255,255,0.12);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 999px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 700;
    color: #fff;
}
.push-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 24px 26px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 18px rgba(0,0,0,0.03);
    margin-bottom: 22px;
}
.push-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 14px;
    margin-bottom: 16px;
    border-bottom: 1px solid #f1f5f9;
}
.push-card-title {
    margin: 0;
    font-size: 16.5px;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 8px;
}
.preset-btn-group {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}
.preset-pill {
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #1e293b;
    border-radius: 999px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
}
.preset-pill:hover {
    background: #eff6ff;
    border-color: #3b82f6;
    color: #1d4ed8;
}
/* Live Phone Notification Mockup */
.notif-preview-stage {
    background: linear-gradient(160deg, #0f172a 0%, #1e293b 50%, #334155 100%);
    border-radius: 24px;
    padding: 22px 18px;
    color: #fff;
    box-shadow: 0 18px 40px rgba(15, 23, 42, 0.35);
}
.notif-platform-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    color: #94a3b8;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.android-notif-card {
    background: #ffffff;
    color: #0f172a;
    border-radius: 16px;
    padding: 14px 16px;
    box-shadow: 0 8px 22px rgba(0,0,0,0.22);
    margin-bottom: 18px;
}
.android-notif-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 11.5px;
    color: #64748b;
    margin-bottom: 6px;
}
.android-app-icon {
    width: 18px;
    height: 18px;
    border-radius: 4px;
    object-fit: cover;
}
.android-notif-title {
    font-size: 14px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 3px;
    line-height: 1.35;
}
.android-notif-body {
    font-size: 12.5px;
    color: #475569;
    line-height: 1.45;
}
.android-notif-image {
    width: 100%;
    max-height: 150px;
    object-fit: cover;
    border-radius: 10px;
    margin-top: 10px;
}
.ios-notif-card {
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(12px);
    color: #0f172a;
    border-radius: 18px;
    padding: 12px 14px;
    display: flex;
    gap: 11px;
    align-items: flex-start;
    box-shadow: 0 8px 22px rgba(0,0,0,0.2);
}
.ios-app-icon {
    width: 38px;
    height: 38px;
    border-radius: 9px;
    object-fit: cover;
    flex-shrink: 0;
}
</style>

<div class="content-wrapper">
    <section class="content-header">
        <h1>ยิงแจ้งเตือนมือถือ (Push Notification Studio)</h1>
        <ol class="breadcrumb">
            <li><a href="<?= admin_url("") ?>"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li class="active">Push Notification Studio</li>
        </ol>
    </section>

    <section class="content">
        <?php if ($this->session->flashdata('success')): ?>
            <div class="alert alert-success alert-dismissible" style="border-radius: 12px;">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fa fa-check-circle"></i> <?= htmlspecialchars($this->session->flashdata('success')) ?>
            </div>
        <?php endif; ?>
        <?php if ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible" style="border-radius: 12px;">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                <i class="fa fa-exclamation-triangle"></i> <?= htmlspecialchars($this->session->flashdata('error')) ?>
            </div>
        <?php endif; ?>

        <!-- Hero Banner -->
        <div class="push-hero">
            <h2><i class="fa fa-paper-plane"></i> TechThaiNews Push Notification Studio</h2>
            <p>สร้างและยิงแจ้งเตือนมือถือผ่าน Firebase Cloud Messaging (FCM HTTP v1) พร้อมตัวอย่างหน้าจอก่อนส่งจริง</p>
            <div class="push-chips">
                <span class="push-chip">
                    <i class="fa <?= $saReady ? 'fa-check-circle text-success' : 'fa-exclamation-circle text-warning' ?>"></i>
                    Firebase: <?= $saReady ? htmlspecialchars($pushStatus['firebase_project_id']) : 'ยังไม่พร้อมใช้งาน' ?>
                </span>
                <span class="push-chip"><i class="fa fa-rss"></i> Default Topic: <?= htmlspecialchars($defaultTopic) ?></span>
                <span class="push-chip"><i class="fa fa-clock-o"></i> Cron ล่าสุด: <?= htmlspecialchars(!empty($pushStatus['last_run_at']) ? $pushStatus['last_run_at'] : 'ยังไม่เคยรัน') ?></span>
                <span class="push-chip"><i class="fa fa-database"></i> ติดตามแล้ว: <?= (int)($pushStatus['notified_count'] ?? 0) ?> ข่าว</span>
            </div>
        </div>

        <div class="row">
            <!-- Left Column: Compose & Templates -->
            <div class="col-lg-7 col-md-12">
                <div class="push-card">
                    <div class="push-card-head">
                        <h3 class="push-card-title"><i class="fa fa-edit" style="color: #2563eb;"></i> สร้างแจ้งเตือนใหม่ (Compose Push)</h3>
                        <a href="<?= admin_url('broadcast') ?>" class="btn btn-xs btn-default" style="border-radius: 8px;">ไปหน้า Broadcast Studio</a>
                    </div>

                    <!-- Quick Template Presets -->
                    <div style="margin-bottom: 14px;">
                        <label style="font-size: 12.5px; font-weight: 700; color: #475569; display: block; margin-bottom: 8px;">
                            <i class="fa fa-magic text-primary"></i> ตัวอย่างข้อความแจ้งเตือน (คลิกเพื่อเติมอัตโนมัติ):
                        </label>
                        <div class="preset-btn-group">
                            <button type="button" class="preset-pill" onclick="applyPushPreset('breaking')">🔴 ข่าวด่วนเทคโนโลยี</button>
                            <button type="button" class="preset-pill" onclick="applyPushPreset('app_update')">✨ อัปเดตเวอร์ชันใหม่</button>
                            <button type="button" class="preset-pill" onclick="applyPushPreset('digest')">🔥 สรุปข่าวเด่นวันนี้</button>
                            <button type="button" class="preset-pill" onclick="applyPushPreset('video')">🎬 วิดีโอแนะนำใหม่</button>
                        </div>
                    </div>

                    <!-- Pick from Real RSS Articles -->
                    <?php if (!empty($recentArticles)): ?>
                    <div class="form-group" style="background: #f8fafc; padding: 12px 14px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 18px;">
                        <label style="font-size: 12.5px; font-weight: 700; color: #1e293b;">
                            <i class="fa fa-newspaper-o text-success"></i> หรือเลือกจากข่าวจริงล่าสุดในระบบ:
                        </label>
                        <select id="selectLiveArticle" class="form-control" style="border-radius: 8px;" onchange="applySelectedArticle(this)">
                            <option value="">-- เลือกข่าวเพื่อดึงหัวข้อ รูปภาพ และลิงก์อัตโนมัติ --</option>
                            <?php foreach ($recentArticles as $idx => $art):
                                $artImg = RssFeedService::getThumbnail($art, $idx);
                                $artDetailUrl = (defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://www.pongploydev.xyz/TechThaiNews')
                                    . '/news_detail.php?id=' . urlencode((string)($art['id'] ?? ''))
                                    . '&group=' . urlencode((string)($art['group_key'] ?? 'tech-business'));
                            ?>
                                <option value="<?= htmlspecialchars($art['id'] ?? '') ?>"
                                        data-title="<?= htmlspecialchars('มีข่าวใหม่ให้อัปเดต • ' . ($art['source_label'] ?? 'TechThaiNews')) ?>"
                                        data-body="<?= htmlspecialchars($art['title'] ?? '') ?>"
                                        data-image="<?= htmlspecialchars($artImg) ?>"
                                        data-link="<?= htmlspecialchars($artDetailUrl) ?>"
                                        data-group="<?= htmlspecialchars($art['group_key'] ?? 'tech-business') ?>">
                                    [<?= htmlspecialchars($art['source_label'] ?? 'News') ?>] <?= htmlspecialchars(mb_substr($art['title'] ?? '', 0, 85, 'UTF-8')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= admin_url('push_notifications') ?>">
                        <input type="hidden" name="send_custom_push" value="1">
                        <input type="hidden" name="push_article_id" id="inputPushArticleId" value="<?= htmlspecialchars($recentArticles[0]['id'] ?? '') ?>">
                        <input type="hidden" name="push_group_key" id="inputPushGroupKey" value="<?= htmlspecialchars($recentArticles[0]['group_key'] ?? 'tech-business') ?>">

                        <div class="row">
                            <div class="col-sm-4 form-group">
                                <label style="font-weight: 700; font-size: 13px; color: #334155;">รูปแบบปลายทาง (Target)</label>
                                <select name="target_type" id="inputTargetType" class="form-control" style="border-radius: 10px; height: 40px;" onchange="toggleTargetPlaceholder()">
                                    <option value="topic">FCM Topic (ส่งถึงทุกคน)</option>
                                    <option value="token">Device Token (ส่งเฉพาะเครื่องทดสอบ)</option>
                                </select>
                            </div>
                            <div class="col-sm-8 form-group">
                                <label style="font-weight: 700; font-size: 13px; color: #334155;">ชื่อ Topic หรือ Device Token</label>
                                <input type="text" name="target_value" id="inputTargetValue" class="form-control" value="<?= htmlspecialchars($defaultTopic) ?>" placeholder="เช่น all" style="border-radius: 10px; height: 40px;">
                            </div>
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 700; font-size: 13px; color: #334155;">หัวข้อแจ้งเตือน (Notification Title)</label>
                            <input type="text" name="push_title" id="inputPushTitle" class="form-control" required value="<?= htmlspecialchars($defaultTitle) ?>" style="border-radius: 10px; height: 42px; font-weight: 700;" oninput="updatePushPreview()">
                        </div>

                        <div class="form-group">
                            <label style="font-weight: 700; font-size: 13px; color: #334155;">ข้อความแจ้งเตือน (Notification Body)</label>
                            <textarea name="push_body" id="inputPushBody" rows="3" class="form-control" required style="border-radius: 10px;" oninput="updatePushPreview()"><?= htmlspecialchars($defaultBody) ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-sm-6 form-group">
                                <label style="font-weight: 700; font-size: 13px; color: #334155;">รูปภาพประกอบ (HTTPS Image URL - ไม่บังคับ)</label>
                                <input type="url" name="push_image" id="inputPushImage" class="form-control" value="<?= htmlspecialchars($defaultImage) ?>" placeholder="https://..." style="border-radius: 10px; height: 40px;" oninput="updatePushPreview()">
                            </div>
                            <div class="col-sm-6 form-group">
                                <label style="font-weight: 700; font-size: 13px; color: #334155;">ลิงก์ปลายทางเมื่อกดแจ้งเตือน (Link / Deep Link)</label>
                                <input type="url" name="push_link" id="inputPushLink" class="form-control" value="<?= htmlspecialchars($defaultLink) ?>" placeholder="https://..." style="border-radius: 10px; height: 40px;">
                            </div>
                        </div>

                        <div class="checkbox" style="margin-bottom: 18px;">
                            <label style="font-weight: 600; color: #334155;">
                                <input type="checkbox" name="sync_breaking_news" value="1">
                                อัปเดตแถบข่าวด่วน (Breaking News) ใน Supabase ให้ตรงกับข้อความนี้ด้วย
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg btn-block" style="border-radius: 12px; font-weight: 800; padding: 13px; background: linear-gradient(135deg, #2563eb, #0ea5e9); border: none; box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);">
                            <i class="fa fa-paper-plane"></i> ยิงแจ้งเตือน Push Notification ทันที
                        </button>
                    </form>
                </div>

                <!-- Quick Cron Controls & Logs -->
                <div class="push-card">
                    <div class="push-card-head">
                        <h3 class="push-card-title"><i class="fa fa-history" style="color: #10b981;"></i> เครื่องมือ Cron &amp; ประวัติการส่งล่าสุด</h3>
                    </div>

                    <form method="POST" action="<?= admin_url('push_notifications') ?>" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px;">
                        <button type="submit" name="test_mobile_push" value="1" class="btn btn-success btn-sm" style="border-radius: 10px; font-weight: 700; padding: 8px 16px;">
                            <i class="fa fa-bolt"></i> ยิงทดสอบข่าวล่าสุด 1 ข่าว (Test Cron)
                        </button>
                        <button type="submit" name="seed_mobile_push" value="1" class="btn btn-default btn-sm" style="border-radius: 10px; font-weight: 700; padding: 8px 16px;">
                            <i class="fa fa-database"></i> รีเซ็ตจุดเริ่มต้นข่าวปัจจุบัน (Seed)
                        </button>
                    </form>

                    <?php if (!empty($recentLogs)): ?>
                        <div style="max-height: 240px; overflow-y: auto;">
                            <?php foreach (array_slice($recentLogs, 0, 10) as $log): ?>
                                <div style="font-size: 12px; color: #475569; padding: 7px 0; border-bottom: 1px dashed #e2e8f0;">
                                    <span class="label <?= ($log['status'] ?? '') === 'error' ? 'label-danger' : (($log['status'] ?? '') === 'manual_sent' ? 'label-primary' : 'label-info') ?>">
                                        <?= htmlspecialchars($log['status'] ?? '') ?>
                                    </span>
                                    <span style="color: #64748b;"><?= htmlspecialchars($log['time'] ?? '') ?></span><br>
                                    <strong><?= htmlspecialchars($log['title'] ?? $log['message'] ?? '') ?></strong>
                                    <?php if (!empty($log['title']) && !empty($log['message'])): ?>
                                        <span style="color: #64748b;">— <?= htmlspecialchars($log['message']) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted small" style="margin: 0;">ยังไม่มีประวัติการส่งแจ้งเตือน</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column: Live Notification Preview (Android + iOS) -->
            <div class="col-lg-5 col-md-12">
                <div class="push-card" style="position: sticky; top: 20px;">
                    <div class="push-card-head">
                        <h3 class="push-card-title"><i class="fa fa-mobile" style="color: #ef4444; font-size: 22px;"></i> ตัวอย่างแจ้งเตือนบนมือถือ (Live Preview)</h3>
                    </div>

                    <div class="notif-preview-stage">
                        <!-- Android Preview -->
                        <div class="notif-platform-label"><i class="fa fa-android" style="color: #4ade80;"></i> Android Notification</div>
                        <div class="android-notif-card">
                            <div class="android-notif-meta">
                                <img src="<?= base_url('assets/images/logo-mark.png') ?>" class="android-app-icon" alt="TN">
                                <strong style="color: #1e293b;">TechThaiNews</strong>
                                <span>&bull; now</span>
                            </div>
                            <div class="android-notif-title" id="previewAndroidTitle"><?= htmlspecialchars($defaultTitle) ?></div>
                            <div class="android-notif-body" id="previewAndroidBody"><?= htmlspecialchars($defaultBody) ?></div>
                            <img id="previewAndroidImg" src="<?= htmlspecialchars($defaultImage) ?>" class="android-notif-image" style="<?= !empty($defaultImage) ? '' : 'display: none;' ?>" alt="Preview" onerror="this.style.display='none';">
                        </div>

                        <!-- iOS Preview -->
                        <div class="notif-platform-label"><i class="fa fa-apple" style="color: #e2e8f0;"></i> iOS Lock Screen</div>
                        <div class="ios-notif-card">
                            <img src="<?= base_url('assets/images/logo-mark.png') ?>" class="ios-app-icon" alt="TN">
                            <div style="flex: 1; min-width: 0;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2px;">
                                    <span style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">TechThaiNews</span>
                                    <span style="font-size: 11px; color: #64748b;">now</span>
                                </div>
                                <div class="android-notif-title" id="previewIosTitle" style="font-size: 13px;"><?= htmlspecialchars($defaultTitle) ?></div>
                                <div class="android-notif-body" id="previewIosBody" style="font-size: 12px;"><?= htmlspecialchars($defaultBody) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
var pushPresets = {
    breaking: {
        title: '🔴 ข่าวด่วนเทคโนโลยี • TechThaiNews',
        body: 'อัปเดตเหตุการณ์สำคัญวงการไอทีและ AI ล่าสุด คลิกเพื่ออ่านรายละเอียดเลย',
        image: 'https://images.unsplash.com/photo-1518770660439-4636190af475?w=800&auto=format&fit=crop&q=80'
    },
    app_update: {
        title: '✨ อัปเดตเวอร์ชันใหม่! รวดเร็วและใช้งานง่ายกว่าเดิม',
        body: 'อัปเดตการแสดงผลข่าวให้อ่านง่าย สบายตา พร้อมปรับปรุงประสิทธิภาพการทำงานของแอป โหลดไว ไม่มีสะดุด',
        image: ''
    },
    digest: {
        title: '🔥 สรุปข่าวไอทีเด่นประจำวัน • TechThaiNews',
        body: 'รวม 5 ข่าวเทคโนโลยี มือถือ และ AI ที่คนอ่านมากที่สุดวันนี้ อัปเดตให้ครบจบในที่เดียว',
        image: 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?w=800&auto=format&fit=crop&q=80'
    },
    video: {
        title: '🎬 วิดีโอแนะนำใหม่ • TechThaiNews',
        body: 'รับชมคลิปสรุปข่าวเทคโนโลยีและรีวิวแกดเจ็ตล่าสุดบนหน้าแรกได้เลย',
        image: 'https://images.unsplash.com/photo-1538481199705-c710c4e965fc?w=800&auto=format&fit=crop&q=80'
    }
};

function applyPushPreset(key) {
    var p = pushPresets[key];
    if (!p) return;
    document.getElementById('inputPushTitle').value = p.title;
    document.getElementById('inputPushBody').value = p.body;
    document.getElementById('inputPushImage').value = p.image;
    document.getElementById('inputPushArticleId').value = '';
    updatePushPreview();
}

function applySelectedArticle(sel) {
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    document.getElementById('inputPushArticleId').value = opt.value;
    document.getElementById('inputPushGroupKey').value = opt.getAttribute('data-group') || 'tech-business';
    document.getElementById('inputPushTitle').value = opt.getAttribute('data-title') || '';
    document.getElementById('inputPushBody').value = opt.getAttribute('data-body') || '';
    document.getElementById('inputPushImage').value = opt.getAttribute('data-image') || '';
    document.getElementById('inputPushLink').value = opt.getAttribute('data-link') || '';
    updatePushPreview();
}

function toggleTargetPlaceholder() {
    var type = document.getElementById('inputTargetType').value;
    var input = document.getElementById('inputTargetValue');
    if (type === 'token') {
        if (input.value === '<?= htmlspecialchars($defaultTopic) ?>') input.value = '';
        input.placeholder = 'วาง FCM Registration Token ของเครื่องทดสอบ';
    } else {
        if (!input.value) input.value = '<?= htmlspecialchars($defaultTopic) ?>';
        input.placeholder = 'เช่น all';
    }
}

function updatePushPreview() {
    var title = document.getElementById('inputPushTitle').value || 'หัวข้อแจ้งเตือน';
    var body  = document.getElementById('inputPushBody').value || 'ข้อความแจ้งเตือน...';
    var img   = document.getElementById('inputPushImage').value.trim();

    document.getElementById('previewAndroidTitle').textContent = title;
    document.getElementById('previewAndroidBody').textContent = body;
    document.getElementById('previewIosTitle').textContent = title;
    document.getElementById('previewIosBody').textContent = body;

    var imgEl = document.getElementById('previewAndroidImg');
    if (img && img.indexOf('https://') === 0) {
        imgEl.src = img;
        imgEl.style.display = 'block';
    } else {
        imgEl.style.display = 'none';
    }
}
</script>
