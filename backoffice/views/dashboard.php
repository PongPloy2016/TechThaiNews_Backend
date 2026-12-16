<?php
$kpis = $initialData['kpis'] ?? [];
$stores = $initialData['stores'] ?? [];
$liveLocations = $initialData['live_locations'] ?? [];
?>
      <!-- ========================================== -->
      <!-- VIEW 1: DASHBOARD VIEW                     -->
      <!-- ========================================== -->
      <div id="view-dashboard" class="view-section active space-y-6">
        <!-- PAGE TITLE & BREADCRUMB -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
          <div>
            <h2 class="text-xl font-bold text-slate-900 tracking-tight">แผงควบคุมหลัก &amp; การติดตามชุมชนสด</h2>
            <p class="text-xs text-slate-500 mt-0.5">Real-time Community, Store Live Status &amp; Location Discovery</p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button onclick="syncSupabaseToMySql()" class="bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3.5 py-2 rounded-xl border border-slate-200/90 shadow-sm inline-flex items-center space-x-1.5 transition-all">
              <svg class="w-3.5 h-3.5 text-sky-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z"/></svg>
              <span>ซิงก์ Supabase → MySQL</span>
            </button>
            <button onclick="exportStoresCsv()" class="bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3.5 py-2 rounded-xl border border-slate-200/90 shadow-sm inline-flex items-center space-x-1.5 transition-all">
              <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
              <span>Export CSV</span>
            </button>
            <button onclick="refreshData()" class="bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3.5 py-2 rounded-xl border border-slate-200/90 shadow-sm inline-flex items-center space-x-1.5 transition-all">
              <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 0 0 4.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 0 1-15.357-2m15.357 2H15"/></svg>
              <span>รีเฟรช</span>
            </button>
            <button onclick="openModal('modal-create-store')" class="bg-rose-500 hover:bg-rose-600 text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-sm shadow-rose-500/20 inline-flex items-center space-x-1.5 transition-all">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
              <span>ลงทะเบียนร้านค้าใหม่</span>
            </button>
          </div>
        </div>

        <!-- 4 KPI SUMMARY CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <!-- Card 1: Total Users -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:border-slate-300 hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-500">สมาชิกทั้งหมด</span>
              <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1.5a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4V19"/><circle cx="9.5" cy="7.5" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 19v-1.5a3.5 3.5 0 0 0-2.6-3.38"/></svg>
              </div>
            </div>
            <h3 id="statTotalUsers" class="text-2xl font-bold text-slate-900 mt-2"><?= number_format((int)($kpis['total_users'] ?? 0)) ?> <span class="text-xs font-normal text-slate-500">บัญชี</span></h3>
            <div class="mt-2 flex items-center text-[11px] text-emerald-600 font-medium">
              <span>▲ กำลังเติบโต</span>
              <span class="text-slate-300 mx-1.5">•</span>
              <span class="text-slate-500">ซิงก์ล่าสุด</span>
            </div>
          </div>

          <!-- Card 2: Active Stores -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:border-emerald-200 hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-500">ร้านเปิดให้บริการสด</span>
              <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9.5 4.5 4h15L21 9.5M4 9.5h16v9.5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9.5Z"/><path stroke-linecap="round" d="M9 20v-5h6v5"/></svg>
              </div>
            </div>
            <h3 id="statActiveStores" class="text-2xl font-bold text-emerald-600 mt-2"><?= number_format((int)($kpis['active_stores'] ?? 0)) ?> <span class="text-xs font-normal text-slate-500">แห่ง (สด)</span></h3>
            <div class="mt-2 flex items-center text-[11px] text-emerald-600 font-medium">
              <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5 pulse-green"></span>
              <span>สตรีมสถานะเปิด-ปิดเรียลไทม์</span>
            </div>
          </div>

          <!-- Card 3: Pending Approvals -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:border-amber-200 hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-500">คำขอรออนุมัติ Verified</span>
              <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5v4.8l3 1.7"/></svg>
              </div>
            </div>
            <h3 id="statPendingCount" class="text-2xl font-bold text-amber-500 mt-2"><?= number_format((int)($kpis['pending_approvals'] ?? 0)) ?> <span class="text-xs font-normal text-slate-500">รายการ</span></h3>
            <div class="mt-2 flex items-center text-[11px] text-amber-600 font-medium">
              <span>รอเจ้าหน้าที่ตรวจสอบเอกสาร</span>
            </div>
          </div>

          <!-- Card 4: Flagged Cases -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm hover:border-rose-200 hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
              <span class="text-xs font-semibold text-slate-500">เรื่องร้องเรียน / หมุดหลอก</span>
              <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 7.5h.008v.008H12v-.008Z"/></svg>
              </div>
            </div>
            <h3 id="statOpenReports" class="text-2xl font-bold text-rose-500 mt-2"><?= number_format((int)($kpis['open_reports'] ?? 0)) ?> <span class="text-xs font-normal text-slate-500">เคส (รอด่วน)</span></h3>
            <div class="mt-2 flex items-center text-[11px] text-rose-600 font-medium">
              <span>ต้องการการตรวจสอบ</span>
            </div>
          </div>
        </div>

        <!-- LIVE MONITORING MAP & STREAM ACTIVITY SECTION -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

          <!-- Interactive Google Map Cluster (2 Cols) -->
          <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col h-[530px]">
            <!-- Row 1: Title + Map Style Switcher -->
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498 4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 0 0-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0Z"/></svg>
                </div>
                <h4 class="font-bold text-slate-900 text-sm whitespace-nowrap">แผนที่พิกัดร้านค้า &amp; ตำแหน่งสด</h4>
                <span class="bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-semibold px-2.5 py-0.5 rounded-full whitespace-nowrap">Live Presence</span>
              </div>

              <div class="inline-flex bg-slate-100/90 border border-slate-200/80 rounded-xl p-0.5 shrink-0">
                <button type="button" id="btnMapGoogleStreet" onclick="setMapBaseLayer('google_street')" class="map-layer-btn px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-rose-500 text-white shadow-sm transition-all">Google ถนน</button>
                <button type="button" id="btnMapGoogleSat" onclick="setMapBaseLayer('google_satellite')" class="map-layer-btn px-2.5 py-1 rounded-lg text-[11px] font-medium text-slate-600 hover:text-slate-900 transition-all">ดาวเทียม</button>
                <button type="button" id="btnMapGoogleTraffic" onclick="setMapBaseLayer('google_traffic')" class="map-layer-btn px-2.5 py-1 rounded-lg text-[11px] font-medium text-slate-600 hover:text-slate-900 transition-all">จราจร</button>
                <button type="button" id="btnMapOsm" onclick="setMapBaseLayer('osm')" class="map-layer-btn px-2.5 py-1 rounded-lg text-[11px] font-medium text-slate-600 hover:text-slate-900 transition-all">OSM</button>
              </div>
            </div>

            <!-- Row 2: Clean Single-Line Filter Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 bg-slate-50/90 border border-slate-200/70 px-3 py-1.5 rounded-xl text-[11px]">
              <div class="flex flex-wrap items-center gap-1.5">
                <label class="flex items-center space-x-1.5 cursor-pointer px-2 py-1 rounded-lg bg-white border border-slate-200/70 hover:border-emerald-300 transition-all whitespace-nowrap">
                  <input type="checkbox" id="filterOpenShops" checked onchange="toggleMapFilter()" class="accent-emerald-600 rounded">
                  <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                  <span class="text-slate-700 font-medium">ร้านเปิด</span>
                </label>
                <label class="flex items-center space-x-1.5 cursor-pointer px-2 py-1 rounded-lg bg-white border border-slate-200/70 hover:border-blue-300 transition-all whitespace-nowrap">
                  <input type="checkbox" id="filterMembers" checked onchange="toggleMapFilter()" class="accent-blue-600 rounded">
                  <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                  <span class="text-slate-700 font-medium">สมาชิกเคลื่อนที่</span>
                </label>
                <label class="flex items-center space-x-1.5 cursor-pointer px-2 py-1 rounded-lg bg-white border border-slate-200/70 hover:border-rose-300 transition-all whitespace-nowrap">
                  <input type="checkbox" id="filterClosedShops" checked onchange="toggleMapFilter()" class="accent-rose-500 rounded">
                  <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                  <span class="text-slate-700 font-medium">ร้านปิด</span>
                </label>
                <label class="flex items-center space-x-1.5 cursor-pointer px-2 py-1 rounded-lg bg-white border border-slate-200/70 hover:border-amber-300 transition-all whitespace-nowrap">
                  <input type="checkbox" id="filterVerifiedOnly" onchange="toggleMapFilter()" class="accent-rose-500 rounded">
                  <span class="text-slate-700 font-medium">เฉพาะ Verified</span>
                </label>
              </div>
              <select id="mapCategoryFilter" onchange="toggleMapFilter()" class="bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-[11px] font-medium text-slate-700 outline-none focus:border-rose-300">
                <option value="all">ทุกหมวดหมู่</option>
              </select>
            </div>

            <!-- Leaflet Map Container -->
            <div class="flex-1 w-full rounded-xl overflow-hidden relative border border-slate-200/90 z-0">
              <div id="map" class="w-full h-full"></div>

              <!-- Current Device Location Badge (Bottom-Left) -->
              <div id="myLocationBadge" class="hidden absolute bottom-4 left-4 z-[400] max-w-[260px] bg-white/95 backdrop-blur border border-blue-200 shadow-lg rounded-xl px-3 py-2 text-[11px] flex items-center gap-2 cursor-pointer hover:bg-blue-50 transition-all" onclick="focusMyLocation()" title="คลิกเพื่อกลับไปยังตำแหน่งปัจจุบันของเครื่องคุณ">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-600 animate-ping shrink-0"></span>
                <div class="min-w-0">
                  <p class="font-bold text-slate-900 truncate">ตำแหน่งเครื่องของคุณ</p>
                  <p id="myLocationCoordsText" class="text-[10px] font-mono text-blue-700 truncate">-</p>
                </div>
              </div>

              <!-- Floating Map Navigation Control Overlay -->
              <div class="absolute bottom-4 right-4 z-[400] flex flex-col space-y-1.5">
                <button type="button" id="btnLocateMe" onclick="locateMyPosition(false)" title="หาตำแหน่งพิกัดตัวเองในเครื่อง (My Location)" class="w-9 h-9 bg-blue-600 hover:bg-blue-700 text-white rounded-xl shadow-md shadow-blue-600/25 flex items-center justify-center transition-all">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-4.35 7-10a7 7 0 1 0-14 0c0 5.65 7 10 7 10Z"/><circle cx="12" cy="11" r="2.5" fill="currentColor" stroke="none"/></svg>
                </button>
                <button type="button" id="btnPickMyLoc" onclick="enablePickMyLocationOnMap()" title="จิ้มเลือก/ย้ายตำแหน่งตัวเองบนแผนที่ (เช่น ราชบุรี)" class="w-9 h-9 bg-amber-500 hover:bg-amber-600 text-white rounded-xl shadow-md shadow-amber-500/25 flex items-center justify-center transition-all">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 3l6 6-9 9-4 1 1-4 9-9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13 5l6 6"/></svg>
                </button>
                <button onclick="map && map.zoomIn()" title="ซูมเข้า" class="w-9 h-9 bg-white/95 backdrop-blur hover:bg-white text-slate-700 font-bold rounded-xl shadow-md border border-slate-200 flex items-center justify-center text-base transition-all">
                  +
                </button>
                <button onclick="map && map.zoomOut()" title="ซูมออก" class="w-9 h-9 bg-white/95 backdrop-blur hover:bg-white text-slate-700 font-bold rounded-xl shadow-md border border-slate-200 flex items-center justify-center text-base transition-all">
                  -
                </button>
                <button onclick="recenterMap()" title="จัดมุมกล้องให้เห็นหมุดทั้งหมด" class="w-9 h-9 bg-rose-500 hover:bg-rose-600 text-white rounded-xl shadow-md shadow-rose-500/25 flex items-center justify-center transition-all">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><path stroke-linecap="round" d="M12 2v3m0 14v3M2 12h3m14 0h3"/><circle cx="12" cy="12" r="2" fill="currentColor" stroke="none"/></svg>
                </button>
              </div>
            </div>
          </div>

          <!-- Realtime Store Open/Close & Activity Stream (1 Col) -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col h-[530px]">
            <div class="flex items-start justify-between mb-3 border-b border-slate-100 pb-3 gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.348 14.652a3.75 3.75 0 0 1 0-5.304m5.304 0a3.75 3.75 0 0 1 0 5.304m-7.425 2.121a6.75 6.75 0 0 1 0-9.546m9.546 0a6.75 6.75 0 0 1 0 9.546M5.106 18.894c-3.808-3.807-3.808-9.98 0-13.788m13.788 0c3.808 3.807 3.808 9.98 0 13.788M12 12h.008v.008H12V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
                </div>
                <div class="min-w-0">
                  <h4 class="font-bold text-slate-900 text-sm truncate">สถานะเปิด-ปิดร้าน (Realtime)</h4>
                  <p id="realtimeFeedSubtitle" class="text-[11px] text-slate-500 truncate">Supabase Sync • กำลังเชื่อมต่อ</p>
                </div>
              </div>
              <span id="realtimeFeedBadge" class="text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200/80 px-2.5 py-0.5 rounded-full font-bold shrink-0 whitespace-nowrap">Live</span>
            </div>

            <!-- Live Open / Closed Store Summary Strip -->
            <div class="grid grid-cols-2 gap-2 mb-3">
              <div class="bg-emerald-50/80 border border-emerald-200/70 rounded-xl px-3 py-2 flex items-center justify-between">
                <span class="text-[11px] font-semibold text-emerald-800 inline-flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-emerald-500 pulse-green"></span> เปิดร้านอยู่
                </span>
                <span id="dashboardLiveOpenCount" class="text-xs font-bold text-emerald-700">0</span>
              </div>
              <div class="bg-rose-50/80 border border-rose-200/70 rounded-xl px-3 py-2 flex items-center justify-between">
                <span class="text-[11px] font-semibold text-rose-800 inline-flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-rose-500"></span> ปิดร้าน
                </span>
                <span id="dashboardLiveClosedCount" class="text-xs font-bold text-rose-700">0</span>
              </div>
            </div>

            <!-- Activity Stream Ticker List -->
            <div id="streamTickerList" class="space-y-2.5 overflow-y-auto flex-1 pr-1">
              <!-- Populated by JS renderStreamTicker() -->
            </div>
          </div>
        </div>

        <!-- USAGE ANALYTICS & PROVINCE BREAKDOWN ROW -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
          <!-- Category Bar Chart (2 Cols) -->
          <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 flex flex-col">
            <div class="flex items-center justify-between mb-3">
              <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                </div>
                <div>
                  <h4 class="font-bold text-slate-900 text-sm">สถิติร้านค้าแยกตามหมวดหมู่ &amp; สถานะเปิด-ปิด</h4>
                  <p class="text-[11px] text-slate-500">Usage Report • เปรียบเทียบจำนวนร้านเปิดสดและปิดร้านในแต่ละประเภทธุรกิจ</p>
                </div>
              </div>
              <button onclick="switchView('categories', '🏷️ หมวดหมู่สินค้า & บริการ')" class="text-xs font-semibold text-rose-500 hover:text-rose-600">ดูหมวดหมู่ทั้งหมด →</button>
            </div>
            <div class="relative h-56 w-full">
              <canvas id="dashboardCategoryChart"></canvas>
            </div>
          </div>

          <!-- Top Provinces Breakdown (1 Col) -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 flex flex-col">
            <div class="flex items-center justify-between mb-3">
              <div>
                <h4 class="font-bold text-slate-900 text-sm">สัดส่วนร้านค้าตามจังหวัด / พื้นที่</h4>
                <p class="text-[11px] text-slate-500">จังหวัดที่พบร้านค้าและจุดท่องเที่ยวมากที่สุด</p>
              </div>
              <span id="dashboardProvinceCountBadge" class="text-[10px] font-bold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">0 พื้นที่</span>
            </div>
            <div id="dashboardProvinceList" class="space-y-3 flex-1 overflow-y-auto pr-1">
              <!-- Populated by renderDashboardAnalytics() -->
            </div>
          </div>
        </div>

        <!-- QUICK OVERVIEW WIDGETS (REPORTS / REVIEWS / PROMOTIONS) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
          <!-- Widget 1: Latest Reports -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between mb-3">
                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                  <span>เรื่องร้องเรียน &amp; หมุดหลอกล่าสุด</span>
                </h4>
                <button onclick="switchView('reports', '🚨 เรื่องร้องเรียน & หมุดหลอก')" class="text-[11px] font-semibold text-rose-500 hover:underline">จัดการทั้งหมด →</button>
              </div>
              <div id="dashboardQuickReports" class="space-y-2 text-xs"></div>
            </div>
          </div>

          <!-- Widget 2: Latest Reviews -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between mb-3">
                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                  <span>รีวิว &amp; คะแนนร้านค้าล่าสุด</span>
                </h4>
                <button onclick="switchView('reviews', '⭐ รีวิวและคะแนนร้านค้า')" class="text-[11px] font-semibold text-rose-500 hover:underline">ดูรีวิวทั้งหมด →</button>
              </div>
              <div id="dashboardQuickReviews" class="space-y-2 text-xs"></div>
            </div>
          </div>

          <!-- Widget 3: Active Promotions -->
          <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between mb-3">
                <h4 class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                  <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                  <span>โปรโมชั่นที่กำลังทำงาน</span>
                </h4>
                <button onclick="switchView('promotions', '📢 จัดการโปรโมชั่น')" class="text-[11px] font-semibold text-rose-500 hover:underline">จัดการแคมเปญ →</button>
              </div>
              <div id="dashboardQuickPromos" class="space-y-2 text-xs"></div>
            </div>
          </div>
        </div>

        <!-- PENDING STORE VERIFICATION TABLE SECTION -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">

          <!-- Table Header -->
          <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start gap-3">
              <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
              </div>
              <div>
                <h3 class="font-bold text-slate-900 text-sm flex flex-wrap items-center gap-2">
                  <span>รายการร้านค้าขออนุมัติตรา Verified และตรวจสอบหมุดล่าสุด</span>
                  <span class="bg-amber-50 text-amber-700 border border-amber-200/80 text-[10px] font-bold px-2.5 py-0.5 rounded-full">Pending Verification</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">ตรวจสอบเอกสารการลงทะเบียนพาร์ทเนอร์ ที่อยู่ และตำแหน่งจริงบนแผนที่</p>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <span class="text-xs text-slate-500">แสดงผล:</span>
              <select id="dashboardVerifyFilter" onchange="renderVerificationTable()" class="text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 outline-none focus:border-rose-300 focus:ring-2 focus:ring-rose-100">
                <option value="all">ทั้งหมด (<?= count($stores) ?> รายการ)</option>
                <option value="pending">รอการตรวจสอบ (<?= (int)($kpis['pending_approvals'] ?? 0) ?>)</option>
                <option value="verified">อนุมัติแล้ว (<?= (int)($kpis['verified_stores'] ?? 0) ?>)</option>
                <option value="online">🟢 เปิดร้านอยู่ (Online)</option>
                <option value="offline">🔴 ปิดร้าน (Offline)</option>
              </select>
              <button onclick="exportStoresCsv()" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-xl transition-all">📥 CSV</button>
            </div>
          </div>

          <!-- Data Table -->
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
              <thead class="bg-slate-50/80 text-slate-500 font-semibold border-b border-slate-200/80 uppercase tracking-wider">
                <tr>
                  <th class="py-3.5 px-4 w-14 text-center">รูปปก</th>
                  <th class="py-3.5 px-4">ชื่อร้าน / ที่อยู่</th>
                  <th class="py-3.5 px-4">หมวดหมู่</th>
                  <th class="py-3.5 px-4">เจ้าของ / เบอร์โทร</th>
                  <th class="py-3.5 px-4">พิกัด GPS</th>
                  <th class="py-3.5 px-4 text-center">เปิด/ปิดร้าน</th>
                  <th class="py-3.5 px-4 text-center">สถานะ Verified</th>
                  <th class="py-3.5 px-4 text-right">การจัดการ</th>
                </tr>
              </thead>
              <tbody id="verificationTableBody" class="divide-y divide-slate-100">
                <!-- Populated dynamically from state -->
              </tbody>
            </table>
          </div>
        </div>

        <!-- REQUIREMENT DOCUMENTATION & VISUAL GALLERY SECTION (12/2026) -->
        <div id="requirementDocsSection" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
          <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex items-start gap-3">
              <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
              </div>
              <div>
                <h3 class="font-bold text-slate-900 text-sm flex flex-wrap items-center gap-2">
                  <span>เอกสารระบบ &amp; ภาพประกอบ Requirement (Updated 12/2026)</span>
                  <span class="bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-bold px-2.5 py-0.5 rounded-full">v2.7 • 18 ภาพ</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">แผนภาพสถาปัตยกรรม Workflow และภาพหน้าจอระบบจาก <span class="font-mono text-slate-600">GoldGold_Help_BeCare_Requirement_Updated_12_2026.pdf</span></p>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <button type="button" id="btnToggleDocGallery" onclick="toggleDocGalleryCollapse()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 py-2 rounded-xl transition-all">
                ซ่อนแกลเลอรี (18 ภาพ)
              </button>
              <a href="<?= e(gogo_url('doc/' . rawurlencode('สัญญาจ้างพัฒนาระบบ_Gold_Gold_Help_BeCare.pdf'))) ?>" target="_blank" rel="noopener" class="bg-rose-500 hover:bg-rose-600 text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-sm shadow-rose-500/20 inline-flex items-center space-x-1.5 transition-all">
                <span>เปิดสัญญาจ้าง (PDF)</span>
              </a>
              <button onclick="switchView('documents', '📁 เอกสารโครงการ สัญญา & Requirement')" class="bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold px-3.5 py-2 rounded-xl shadow-sm inline-flex items-center space-x-1.5 transition-all">
                <span>หน้าเอกสาร &amp; สัญญา</span>
              </button>
              <a href="<?= e(gogo_url('doc/GoldGold_Help_BeCare_Requirement_Updated_12_2026.pdf')) ?>" target="_blank" rel="noopener" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-sm inline-flex items-center space-x-1.5 transition-all">
                <span>อ่าน PDF ฉบับเต็ม (34 หน้า)</span>
              </a>
            </div>
          </div>

          <div id="docGalleryBody">
            <!-- Filter Tabs -->
          <div class="px-5 py-3 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
              <button onclick="setDocGalleryFilter('all', this)" class="doc-filter-btn bg-rose-500 text-white text-xs font-semibold px-3 py-1.5 rounded-xl transition-all">ทั้งหมด (18 ภาพ)</button>
              <button onclick="setDocGalleryFilter('architecture', this)" class="doc-filter-btn bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">แผนภาพระบบ &amp; Workflow (4)</button>
              <button onclick="setDocGalleryFilter('mobile', this)" class="doc-filter-btn bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">หน้าจอ Mobile App (13)</button>
              <button onclick="setDocGalleryFilter('admin', this)" class="doc-filter-btn bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">Back Office (1)</button>
            </div>
            <span id="docGalleryCountLabel" class="text-[11px] font-medium text-slate-500">แสดง 18 ภาพประกอบ</span>
          </div>

            <!-- Gallery Grid -->
            <div id="docGalleryGrid" class="p-5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
              <!-- Populated dynamically by renderDocGallery() -->
            </div>
          </div>
        </div>
      </div>
