<?php
$settings = $initialData['settings'] ?? [];
$svcKey = (string)($settings['supabase_service_key'] ?? '');
$maskedSvcKey = $svcKey !== '' ? (substr($svcKey, 0, 10) . '••••••••' . substr($svcKey, -4)) : '';
$mysqlPass = (string)($settings['mysql_password'] ?? '');
$maskedMysqlPass = $mysqlPass !== '' ? '••••••••' : '';
?>
      <!-- ========================================== -->
      <!-- VIEW 9: SYSTEM SETTINGS VIEW               -->
      <!-- ========================================== -->
      <div id="view-settings" class="view-section space-y-6">
        <div>
          <h2 class="text-xl font-bold text-slate-900">⚙️ ตั้งค่าระบบ &amp; API Keys (System Settings)</h2>
          <p class="text-xs text-slate-500">กำหนดค่าการเชื่อมต่อ MySQL Local (XAMPP/MAMP), การสตรีมพิกัด GPS และ Supabase Connection</p>
        </div>

        <form onsubmit="saveSystemSettings(event)" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5 max-w-3xl">
          <!-- Local MySQL Database Config -->
          <div class="space-y-3">
            <h3 class="font-bold text-sm text-slate-800 border-b pb-2">🗄️ การเชื่อมต่อฐานข้อมูลหลัก (Database Driver &amp; Local MySQL)</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">โหมดฐานข้อมูลหลัก:</label>
                <select id="settingDbDriver" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
                  <option value="hybrid" <?= ($settings['db_driver'] ?? 'hybrid') === 'hybrid' ? 'selected' : '' ?>>Hybrid (MySQL Local + Supabase papvuygusherfbzziyyj)</option>
                  <option value="mysql" <?= ($settings['db_driver'] ?? '') === 'mysql' ? 'selected' : '' ?>>MySQL / MariaDB Local เท่านั้น (gogoapp_travel_db)</option>
                  <option value="supabase" <?= ($settings['db_driver'] ?? '') === 'supabase' ? 'selected' : '' ?>>Supabase REST API เท่านั้น</option>
                  <option value="local" <?= ($settings['db_driver'] ?? '') === 'local' ? 'selected' : '' ?>>Local JSON Fallback</option>
                </select>
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">ชื่อฐานข้อมูล (Database Name):</label>
                <input id="settingMysqlDatabase" type="text" value="<?= e($settings['mysql_database'] ?? 'gogoapp_travel_db') ?>" class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">MySQL Host:</label>
                <input id="settingMysqlHost" type="text" value="<?= e($settings['mysql_host'] ?? '127.0.0.1') ?>" class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">MySQL Port:</label>
                <input id="settingMysqlPort" type="number" value="<?= (int)($settings['mysql_port'] ?? 3306) ?>" class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Username:</label>
                <input id="settingMysqlUsername" type="text" value="<?= e($settings['mysql_username'] ?? 'root') ?>" class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Password:</label>
                <input id="settingMysqlPassword" type="password" value="<?= e($maskedMysqlPass) ?>" placeholder="(ว่างถ้าเป็น XAMPP ค่าเริ่มต้น)" class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
              </div>
            </div>
            <div id="mysqlConnStatusBox" class="hidden text-xs p-3 rounded-xl border"></div>
            <div>
              <button type="button" onclick="testMysqlConnection()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2 rounded-xl border border-slate-200 transition-all">
                🔌 ทดสอบการเชื่อมต่อ MySQL (gogoapp_travel_db)
              </button>
            </div>
          </div>

          <div class="space-y-3 pt-2">
            <h3 class="font-bold text-sm text-slate-800 border-b pb-2">📡 การตั้งค่า Real-time GPS Streaming</h3>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">ความถี่ในการอัปเดต GPS (วินาที):</label>
              <input id="settingGpsInterval" type="number" min="1" max="120" value="<?= (int)($settings['gps_interval_sec'] ?? 3) ?>" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">ระยะคลาดเคลื่อนพิกัดยอมรับได้ (เมตร):</label>
              <input id="settingGpsAccuracy" type="number" min="1" max="500" value="<?= (int)($settings['gps_accuracy_m'] ?? 15) ?>" class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
          </div>

          <div class="space-y-3 pt-2">
            <h3 class="font-bold text-sm text-slate-800 border-b pb-2">🔑 Supabase Project Keys</h3>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Supabase URL:</label>
              <input id="settingSupabaseUrl" type="text" value="<?= e($settings['supabase_url'] ?? '') ?>" placeholder="https://xxxxxx.supabase.co" class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Supabase Anon / Publishable Key:</label>
              <input id="settingSupabaseAnonKey" type="text" value="<?= e($settings['supabase_anon_key'] ?? '') ?>" placeholder="sb_publishable_..." class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Supabase Service Role / Secret Key:</label>
              <input id="settingSupabaseServiceKey" type="text" value="<?= e($maskedSvcKey) ?>" placeholder="sb_secret_..." class="w-full text-xs font-mono bg-slate-50 border border-slate-200 rounded-xl p-2.5 outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div id="supabaseConnStatusBox" class="hidden text-xs p-3 rounded-xl border"></div>
          </div>

          <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-5 py-2.5 rounded-xl shadow-md transition-all">
              💾 บันทึกการตั้งค่า
            </button>
            <button type="button" onclick="testSupabaseConnection()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 rounded-xl border border-slate-200 transition-all">
              🔌 ทดสอบการเชื่อมต่อ Supabase
            </button>
          </div>
        </form>
      </div>
