<?php
$kpis = $initialData['kpis'] ?? [];
$pendingCount = (int)($kpis['pending_approvals'] ?? 0);
$openReports = (int)($kpis['open_reports'] ?? 0);
?>
  <!-- Mobile Sidebar Backdrop -->
  <div id="sidebarBackdrop" onclick="toggleMobileSidebar(false)" class="fixed inset-0 bg-slate-950/50 z-30 hidden lg:hidden"></div>

  <!-- SIDEBAR NAVIGATION (Light Modern Tree UI + Collapsible Mini Rail) -->
  <aside id="sidebarDrawer" class="fixed inset-y-0 left-0 lg:static w-[268px] bg-white border-r border-slate-200/90 text-slate-700 flex flex-col justify-between flex-shrink-0 z-40 shadow-sm transform -translate-x-full lg:translate-x-0 transition-all duration-200">
    <div class="sidebar-scroll overflow-y-auto flex-1 px-3.5 pt-4 pb-5">
      <!-- Sidebar Header / Brand -->
      <div class="sidebar-brand-row flex items-center justify-between px-1 pb-4">
        <div class="flex items-center space-x-2.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-rose-500 to-pink-500 flex items-center justify-center shadow-md shadow-rose-500/20 shrink-0">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-4.35 7-10a7 7 0 1 0-14 0c0 5.65 7 10 7 10Z" />
              <circle cx="12" cy="11" r="2.5" fill="currentColor" stroke="none" />
            </svg>
          </div>
          <div class="sidebar-brand-text min-w-0">
            <h1 class="text-sm font-bold text-slate-900 tracking-tight leading-tight truncate"><?= e(GOGO_APP_NAME) ?></h1>
            <p class="text-[11px] text-rose-500 font-semibold truncate"><?= e(GOGO_APP_SUBTITLE) ?></p>
          </div>
        </div>
        <span class="sidebar-version text-[10px] bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full border border-slate-200 font-medium shrink-0"><?= e(GOGO_VERSION) ?></span>
      </div>

      <!-- Search Menu Bar -->
      <div id="sidebarSearchWrap" class="mb-3.5">
        <div class="flex items-center gap-2 bg-white border border-slate-200 rounded-xl px-3 py-2 focus-within:border-rose-300 focus-within:ring-2 focus-within:ring-rose-100 transition-all">
          <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="7" />
            <path stroke-linecap="round" d="m20 20-3.5-3.5" />
          </svg>
          <input
            id="sidebarMenuSearch"
            type="text"
            oninput="filterSidebarMenu(this.value)"
            placeholder="ค้นหาเมนู..."
            class="w-full text-xs text-slate-700 placeholder-slate-400 bg-transparent outline-none"
          >
        </div>
      </div>

      <!-- Navigation Menu Tree -->
      <nav class="space-y-1.5" id="sidebarMenu">
        <!-- Dashboard (Active Top Pill) -->
        <button onclick="switchView('dashboard', '📊 แผงควบคุมหลัก & การติดตามชุมชนสด')" id="nav-dashboard" title="Dashboard (แผงควบคุมหลัก)" data-menu-label="แผงควบคุมหลัก dashboard แผนที่" class="nav-btn nav-top w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-[13px] font-semibold bg-rose-50 text-rose-500 rounded-xl transition-all">
          <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24">
            <path d="M11.47 3.841a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 1 0 1.06-1.061l-8.689-8.69a2.25 2.25 0 0 0-3.182 0l-8.69 8.69a.75.75 0 1 0 1.061 1.06l8.69-8.689Z" />
            <path d="m12 5.432 8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 0 1-.75-.75v-4.5a.75.75 0 0 0-.75-.75h-3a.75.75 0 0 0-.75.75V21a.75.75 0 0 1-.75.75H5.625a1.875 1.875 0 0 1-1.875-1.875v-6.198a2.29 2.29 0 0 0 .091-.086L12 5.432Z" />
          </svg>
          <span class="sidebar-label truncate">Dashboard</span>
        </button>

        <!-- Users -->
        <button onclick="switchView('users', '👥 จัดการบัญชีผู้ใช้งาน')" id="nav-users" title="ผู้ใช้งานระบบ" data-menu-label="ผู้ใช้งาน บัญชี สมาชิก users" class="nav-btn nav-top w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition-all">
          <svg class="w-4 h-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V19" />
            <circle cx="9.5" cy="7.5" r="3" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 19v-1.5a3.5 3.5 0 0 0-2.6-3.38M15.5 4.65a3 3 0 0 1 0 5.7" />
          </svg>
          <span class="sidebar-label truncate">ผู้ใช้งานระบบ</span>
        </button>

        <!-- Collapsible Group 1: ร้านค้า & แผนที่ชุมชน -->
        <div class="sidebar-group pt-1" data-group-id="storesGroup">
          <button type="button" onclick="toggleSidebarGroup('storesGroup')" class="sidebar-group-trigger w-full flex items-center justify-between px-3.5 py-2.5 text-[13px] font-semibold bg-rose-50/75 text-slate-800 rounded-xl transition-all">
            <span class="flex items-center gap-3 min-w-0">
              <svg class="w-4 h-4 shrink-0 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5 4.5 4h15L21 9.5M4 9.5h16v9.5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9.5Z" />
                <path stroke-linecap="round" d="M9 20v-5h6v5" />
              </svg>
              <span class="truncate">ร้านค้า &amp; แผนที่</span>
            </span>
            <span class="flex items-center gap-1.5 shrink-0">
              <span id="badgePendingStores" class="bg-rose-100 text-rose-600 text-[10px] px-1.5 py-0.5 rounded-full font-bold"><?= $pendingCount ?></span>
              <svg id="chevron-storesGroup" class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200 rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
              </svg>
            </span>
          </button>

          <div id="group-storesGroup" class="tree-submenu">
            <div class="tree-branch">
              <button onclick="switchView('stores', '🏪 จัดการร้านค้า & Verified')" id="nav-stores" title="จัดการร้านค้า & Verified" data-group="storesGroup" data-menu-label="จัดการร้านค้า verified เปิดปิดร้าน อัปโหลดรูป stores" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5 4.5 4h15L21 9.5M4 9.5h16v9.5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9.5Z" />
                  <path stroke-linecap="round" d="M9 20v-5h6v5" />
                </svg>
                <span class="sidebar-label truncate">ร้านค้า &amp; Verified</span>
              </button>
            </div>
            <div class="tree-branch">
              <button onclick="switchView('pins', '📍 จัดการหมุดพิกัด & โฆษณา')" id="nav-pins" title="จัดการหมุดพิกัด & โฆษณา" data-group="storesGroup" data-menu-label="จัดการหมุดพิกัด โฆษณา pins" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-4.35 7-10a7 7 0 1 0-14 0c0 5.65 7 10 7 10Z" />
                  <circle cx="12" cy="11" r="2.2" />
                </svg>
                <span class="sidebar-label truncate">หมุดพิกัด &amp; โฆษณา</span>
              </button>
            </div>
            <div class="tree-branch">
              <button onclick="switchView('categories', '🏷️ หมวดหมู่สินค้า & บริการ')" id="nav-categories" title="หมวดหมู่สินค้า & บริการ" data-group="storesGroup" data-menu-label="หมวดหมู่ สินค้า บริการ categories" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                </svg>
                <span class="sidebar-label truncate">หมวดหมู่สินค้า &amp; บริการ</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Collapsible Group 2: การตลาด & ตรวจสอบคุณภาพ -->
        <div class="sidebar-group pt-1" data-group-id="marketingGroup">
          <button type="button" onclick="toggleSidebarGroup('marketingGroup')" class="sidebar-group-trigger w-full flex items-center justify-between px-3.5 py-2.5 text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition-all">
            <span class="flex items-center gap-3 min-w-0">
              <svg class="w-4 h-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 12v8a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-8M2 7h20v5H2V7Zm10 0v14M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7Zm0 0h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7Z" />
              </svg>
              <span class="truncate">การตลาด &amp; คุณภาพ</span>
            </span>
            <span class="flex items-center gap-1.5 shrink-0">
              <span id="badgeOpenReports" class="bg-amber-100 text-amber-700 text-[10px] px-1.5 py-0.5 rounded-full font-bold"><?= $openReports ?></span>
              <svg id="chevron-marketingGroup" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
              </svg>
            </span>
          </button>

          <div id="group-marketingGroup" class="tree-submenu hidden">
            <div class="tree-branch">
              <button onclick="switchView('reviews', '⭐ รีวิวและคะแนนร้านค้า')" id="nav-reviews" title="รีวิวและคะแนนร้านค้า" data-group="marketingGroup" data-menu-label="รีวิว คะแนน ร้านค้า reviews" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                </svg>
                <span class="sidebar-label truncate">รีวิวและคะแนนร้านค้า</span>
              </button>
            </div>
            <div class="tree-branch">
              <button onclick="switchView('promotions', '📢 จัดการโปรโมชั่น')" id="nav-promotions" title="จัดการโปรโมชั่น" data-group="marketingGroup" data-menu-label="โปรโมชั่น แนะนำ promotions" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.855 2.668M10.34 6.66a23.847 23.847 0 0 0 8.855-2.668m0 11.998a23.94 23.94 0 0 1 0-11.998" />
                </svg>
                <span class="sidebar-label truncate">จัดการโปรโมชั่น</span>
              </button>
            </div>
            <div class="tree-branch">
              <button onclick="switchView('reports', '🚨 เรื่องร้องเรียน & หมุดหลอก')" id="nav-reports" title="เรื่องร้องเรียน & หมุดหลอก" data-group="marketingGroup" data-menu-label="เรื่องร้องเรียน หมุดหลอก reports" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <span class="sidebar-label truncate">เรื่องร้องเรียน &amp; หมุดหลอก</span>
              </button>
            </div>
          </div>
        </div>

        <!-- Collapsible Group 3: ระบบ & เอกสารโครงการ -->
        <div class="sidebar-group pt-1" data-group-id="systemGroup">
          <button type="button" onclick="toggleSidebarGroup('systemGroup')" class="sidebar-group-trigger w-full flex items-center justify-between px-3.5 py-2.5 text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition-all">
            <span class="flex items-center gap-3 min-w-0">
              <svg class="w-4 h-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37 1 .608 2.296.07 2.572-1.065Z" />
                <circle cx="12" cy="12" r="3" />
              </svg>
              <span class="truncate">ระบบ &amp; เอกสาร</span>
            </span>
            <svg id="chevron-systemGroup" class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
            </svg>
          </button>

          <div id="group-systemGroup" class="tree-submenu hidden">
            <div class="tree-branch">
              <button onclick="switchView('documents', '📁 เอกสารโครงการ สัญญา & Requirement')" id="nav-documents" title="เอกสาร & สัญญาโครงการ" data-group="systemGroup" data-menu-label="เอกสาร สัญญา requirement pdf docx documents" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
                <span class="sidebar-label truncate">เอกสาร &amp; สัญญาโครงการ</span>
              </button>
            </div>
            <div class="tree-branch">
              <button onclick="switchView('audit', '📜 บันทึกการทำงาน (Audit Logs)')" id="nav-audit" title="บันทึกการทำงาน (Audit Logs)" data-group="systemGroup" data-menu-label="บันทึกการทำงาน audit logs" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                </svg>
                <span class="sidebar-label truncate">บันทึกการทำงาน (Audit)</span>
              </button>
            </div>
            <div class="tree-branch">
              <button onclick="switchView('settings', '⚙️ ตั้งค่าระบบ & API Keys')" id="nav-settings" title="ตั้งค่าระบบ & API Keys" data-group="systemGroup" data-menu-label="ตั้งค่าระบบ api keys mysql supabase settings" class="nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all">
                <svg class="nav-child-icon w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37 1 .608 2.296.07 2.572-1.065Z" />
                  <circle cx="12" cy="12" r="3" />
                </svg>
                <span class="sidebar-label truncate">ตั้งค่าระบบ &amp; API Keys</span>
              </button>
            </div>
          </div>
        </div>
      </nav>
    </div>

    <!-- Sidebar Footer Profile -->
    <div class="p-3.5 border-t border-slate-100 bg-slate-50/70">
      <div class="sidebar-footer-row flex items-center justify-between space-x-2">
        <div class="flex items-center space-x-2.5 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center border border-rose-200/80 shrink-0 font-bold text-xs">
            <?= e($currentUser['initials'] ?? 'AD') ?>
          </div>
          <div class="sidebar-footer-info flex-1 min-w-0">
            <p class="text-xs font-semibold text-slate-800 truncate"><?= e($currentUser['name'] ?? 'Super Admin') ?></p>
            <p class="text-[10px] text-slate-400 truncate"><?= e($currentUser['email'] ?? 'admin@becare.go.th') ?></p>
          </div>
        </div>
        <a href="<?= e(gogo_url('logout')) ?>" title="ออกจากระบบ" class="text-slate-400 hover:text-rose-500 p-2 rounded-xl hover:bg-rose-50 transition-all shrink-0">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
          </svg>
        </a>
      </div>
    </div>
  </aside>
