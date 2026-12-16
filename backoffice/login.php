<?php
require_once __DIR__ . '/bootstrap.php';

if (AuthService::isAuthenticated()) {
    header('Location: ' . gogo_url('admin'));
    exit;
}

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!AuthService::verifyCsrfToken($csrf)) {
        $error = 'เซสชันหมดอายุ กรุณารีเฟรชหน้าเว็บและลองอีกครั้ง';
    } else {
        $email = (string)($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $res = AuthService::login($email, $password);
        if ($res['ok']) {
            $svc = new BackofficeDataService();
            $svc->addAuditLog(AuthService::currentUser()['name'], 'เข้าสู่ระบบ Back Office สำเร็จ');
            header('Location: ' . gogo_url('admin'));
            exit;
        }
        $error = $res['error'] ?? 'เข้าสู่ระบบไม่สำเร็จ';
    }
}

$csrfToken = AuthService::getCsrfToken();
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>เข้าสู่ระบบ | <?= e(GOGO_APP_NAME . ' - ' . GOGO_APP_SUBTITLE) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Prompt', 'Inter', sans-serif; }
  </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4 relative overflow-hidden">

  <!-- Ambient Gradient Blobs -->
  <div class="absolute -top-32 -left-32 w-96 h-96 bg-emerald-600/20 rounded-full blur-3xl pointer-events-none"></div>
  <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-teal-500/15 rounded-full blur-3xl pointer-events-none"></div>

  <div class="w-full max-w-md relative z-10">
    <!-- Brand Header -->
    <div class="flex items-center justify-center space-x-3 mb-6">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-500 to-teal-400 flex items-center justify-center shadow-lg shadow-emerald-500/30 text-2xl">
        🛡️
      </div>
      <div>
        <h1 class="text-xl font-bold text-white tracking-wide leading-tight"><?= e(GOGO_APP_NAME) ?></h1>
        <p class="text-xs text-emerald-400 font-medium"><?= e(GOGO_APP_SUBTITLE) ?> • <?= e(GOGO_VERSION) ?></p>
      </div>
    </div>

    <!-- Login Card -->
    <div class="bg-slate-900/90 backdrop-blur-xl border border-slate-800 rounded-3xl p-7 shadow-2xl">
      <div class="mb-6">
        <h2 class="text-lg font-bold text-white">เข้าสู่ระบบผู้ดูแล (Admin Login)</h2>
        <p class="text-xs text-slate-400 mt-1">จัดการร้านค้า พิกัดสด สมาชิก และระบบหลังบ้านแบบเรียลไทม์</p>
      </div>

      <?php if ($error): ?>
        <div class="mb-5 p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-300 text-xs flex items-center space-x-2">
          <span>⚠️</span>
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">อีเมลผู้ดูแลระบบ</label>
          <input
            id="loginEmail"
            type="email"
            name="email"
            required
            value="<?= e($_POST['email'] ?? '') ?>"
            placeholder="admin@becare.go.th"
            class="w-full text-sm bg-slate-800/80 border border-slate-700 text-white rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
          >
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-300 mb-1.5">รหัสผ่าน</label>
          <input
            id="loginPassword"
            type="password"
            name="password"
            required
            placeholder="••••••••"
            class="w-full text-sm bg-slate-800/80 border border-slate-700 text-white rounded-xl px-4 py-2.5 outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all"
          >
        </div>

        <button
          type="submit"
          class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm py-3 rounded-xl shadow-lg shadow-emerald-600/25 transition-all cursor-pointer"
        >
          🔐 เข้าสู่แผงควบคุม Back Office
        </button>
      </form>

      <!-- Dev Helper Box -->
      <div class="mt-6 pt-5 border-t border-slate-800">
        <div class="bg-slate-800/60 border border-slate-700/80 rounded-2xl p-3.5 flex items-center justify-between gap-3">
          <div class="text-[11px] text-slate-400">
            <p class="font-semibold text-slate-200">บัญชีผู้ดูแลเริ่มต้น (Dev / Local)</p>
            <p class="font-mono mt-0.5 text-emerald-400"><?= e(GOGO_DEFAULT_ADMIN_EMAIL) ?> / <?= e(GOGO_DEFAULT_ADMIN_PASSWORD) ?></p>
          </div>
          <button
            type="button"
            onclick="fillDemoCredentials()"
            class="shrink-0 bg-slate-700 hover:bg-slate-600 text-white text-[11px] font-semibold px-3 py-1.5 rounded-lg transition-all cursor-pointer"
          >
            กรอกอัตโนมัติ
          </button>
        </div>
      </div>
    </div>

    <p class="text-center text-[11px] text-slate-500 mt-5">
      รองรับการเชื่อมต่อ Supabase Auth &amp; Realtime Database
    </p>
  </div>

  <script>
    function fillDemoCredentials() {
      document.getElementById('loginEmail').value = <?= json_encode(GOGO_DEFAULT_ADMIN_EMAIL) ?>;
      document.getElementById('loginPassword').value = <?= json_encode(GOGO_DEFAULT_ADMIN_PASSWORD) ?>;
    }
  </script>
</body>
</html>
