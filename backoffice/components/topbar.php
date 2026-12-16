<?php
$dataMode = $initialData['data_mode'] ?? 'local';
$openReports = (int)($initialData['kpis']['open_reports'] ?? 0);
$pendingCount = (int)($initialData['kpis']['pending_approvals'] ?? 0);
$notifCount = $openReports + $pendingCount;
?>
    <!-- TOP NAVBAR -->
    <header class="h-16 bg-white/95 backdrop-blur border-b border-slate-200/80 px-4 sm:px-6 flex items-center justify-between z-10">
      <!-- Dynamic Title & Search -->
      <div class="flex items-center space-x-3 sm:space-x-4">
        <button type="button" onclick="handleSidebarToggle()" title="พับ / ขยายเมนูด้านข้าง" class="p-2 rounded-xl text-rose-500 hover:bg-rose-50 border border-transparent hover:border-rose-200/70 transition-all">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h2 id="currentNavTitle" class="text-sm font-bold text-slate-800 hidden md:block">แผงควบคุมหลัก &amp; การติดตามชุมชนสด</h2>
        <div class="w-48 sm:w-72 relative">
          <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="11" cy="11" r="7" />
              <path stroke-linecap="round" d="m20 20-3.5-3.5" />
            </svg>
          </span>
          <input
            id="searchInput"
            type="text"
            oninput="handleGlobalSearch(this.value)"
            placeholder="ค้นหาผู้ใช้, ร้านค้า, พิกัด..."
            class="w-full text-xs bg-slate-50/90 rounded-xl pl-9 pr-4 py-2 border border-slate-200 outline-none focus:bg-white focus:border-rose-300 focus:ring-2 focus:ring-rose-100 transition-all"
          >
        </div>
      </div>

      <!-- Header Action Controls -->
      <div class="flex items-center space-x-3 sm:space-x-4">
        <!-- Live System Status Pill -->
        <?php if ($dataMode === 'hybrid'): ?>
          <div id="realtimeStatusPill" title="เชื่อมต่อทั้ง MySQL (<?= e($initialData['mysql_db'] ?? GOGO_MYSQL_DATABASE) ?>) และ Supabase (papvuygusherfbzziyyj)" class="hidden sm:flex items-center space-x-2 bg-emerald-50 text-emerald-700 border border-emerald-200/70 px-3 py-1.5 rounded-full text-xs font-medium">
            <span id="realtimeStatusDot" class="w-2 h-2 rounded-full bg-emerald-500 pulse-green"></span>
            <span id="realtimeStatusText">Hybrid Live: MySQL + Supabase</span>
          </div>
        <?php elseif ($dataMode === 'mysql'): ?>
          <div id="realtimeStatusPill" title="เชื่อมต่อฐานข้อมูล MySQL ท้องถิ่น: <?= e($initialData['mysql_db'] ?? GOGO_MYSQL_DATABASE) ?>" class="hidden sm:flex items-center space-x-2 bg-emerald-50 text-emerald-700 border border-emerald-200/70 px-3 py-1.5 rounded-full text-xs font-medium">
            <span id="realtimeStatusDot" class="w-2 h-2 rounded-full bg-emerald-500 pulse-green"></span>
            <span id="realtimeStatusText">MySQL Local: <?= e($initialData['mysql_db'] ?? GOGO_MYSQL_DATABASE) ?></span>
          </div>
        <?php elseif ($dataMode === 'supabase'): ?>
          <div id="realtimeStatusPill" class="hidden sm:flex items-center space-x-2 bg-emerald-50 text-emerald-700 border border-emerald-200/70 px-3 py-1.5 rounded-full text-xs font-medium">
            <span id="realtimeStatusDot" class="w-2 h-2 rounded-full bg-emerald-500 pulse-green"></span>
            <span id="realtimeStatusText">Supabase Realtime: Online</span>
          </div>
        <?php else: ?>
          <div id="realtimeStatusPill" title="กำลังทำงานในโหมด Local JSON Fallback" class="hidden sm:flex items-center space-x-2 bg-amber-50 text-amber-700 border border-amber-200/70 px-3 py-1.5 rounded-full text-xs font-medium">
            <span id="realtimeStatusDot" class="w-2 h-2 rounded-full bg-amber-500"></span>
            <span id="realtimeStatusText">Back Office: Local Fallback</span>
          </div>
        <?php endif; ?>

        <!-- Dark / Light Mode Toggle -->
        <button type="button" id="themeToggleBtn" onclick="toggleTheme()" title="สลับโหมดสว่าง / มืด (Light / Dark Mode)" class="p-2 text-slate-500 hover:text-rose-500 hover:bg-rose-50 rounded-xl border border-slate-200/80 transition-all">
          <svg id="themeIconMoon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
          </svg>
          <svg id="themeIconSun" class="w-4 h-4 hidden text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
          </svg>
        </button>

        <!-- Notification Bell -->
        <button onclick="showToast('🔔 มี <?= $pendingCount ?> ร้านรอ Verified และ <?= $openReports ?> เคสร้องเรียนรอตรวจสอบ')" class="relative p-2 text-slate-500 hover:text-rose-500 hover:bg-rose-50 rounded-xl transition-all">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
          </svg>
          <span id="notifBadge" class="absolute top-1 right-1 w-4 h-4 bg-rose-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center border-2 border-white"><?= $notifCount ?></span>
        </button>

        <div class="h-6 w-px bg-slate-200"></div>

        <!-- User Profile Badge -->
        <div class="flex items-center space-x-2.5">
          <div class="text-right hidden sm:block">
            <p class="text-xs font-bold text-slate-800"><?= e($currentUser['role'] ?? 'ผู้ดูแลระบบสูงสุด') ?></p>
            <p class="text-[10px] text-emerald-600 font-semibold">● ออนไลน์</p>
          </div>
          <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-rose-500 to-pink-500 text-white flex items-center justify-center font-bold text-xs shadow-sm shadow-rose-500/20">
            <?= e($currentUser['initials'] ?? 'AD') ?>
          </div>
        </div>
      </div>
    </header>
