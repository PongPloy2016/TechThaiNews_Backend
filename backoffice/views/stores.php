      <!-- ========================================== -->
      <!-- VIEW 3: STORES MANAGEMENT VIEW             -->
      <!-- ========================================== -->
      <div id="view-stores" class="view-section space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <h2 class="text-xl font-bold text-slate-900">🏪 จัดการร้านค้า &amp; ตรา Verified (Store Management)</h2>
            <p class="text-xs text-slate-500">ควบคุมสถานะร้านค้าพาร์ทเนอร์จาก Supabase &amp; MySQL Local อนุมัติตรา Verified แก้ไขพิกัด และสวิตช์สตรีมสด</p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <button onclick="syncSupabaseToMySql()" class="bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-semibold px-3.5 py-2.5 rounded-xl shadow-sm flex items-center space-x-1.5 transition-all">
              <span>☁️→🗄️</span> <span>Sync Supabase ลง MySQL</span>
            </button>
            <button onclick="refreshData()" class="bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3.5 py-2.5 rounded-xl border border-slate-200 shadow-sm flex items-center space-x-1.5 transition-all">
              <span>🔄</span> <span>ซิงก์ล่าสุด</span>
            </button>
            <button onclick="openModal('modal-create-store')" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-md shadow-emerald-600/20 flex items-center space-x-1.5 transition-all">
              <span>➕</span> <span>ลงทะเบียนร้านค้าใหม่</span>
            </button>
          </div>
        </div>

        <!-- 4 Summary KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold text-slate-500">ร้านค้าทั้งหมดในระบบ</p>
              <span class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-sm">🏪</span>
            </div>
            <h3 id="storesSummaryTotal" class="text-2xl font-bold text-slate-900 mt-2">0 ร้าน</h3>
            <p class="text-[11px] text-slate-400 mt-1">รวม Supabase + MySQL</p>
          </div>

          <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold text-slate-500">ได้ตรา Verified แล้ว</p>
              <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm">✅</span>
            </div>
            <h3 id="storesSummaryVerified" class="text-2xl font-bold text-emerald-600 mt-2">0 ร้านค้า</h3>
            <p class="text-[11px] text-emerald-600/80 mt-1">พาร์ทเนอร์ผ่านการยืนยัน</p>
          </div>

          <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold text-slate-500">คำขอใหม่รอตรวจ</p>
              <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">⏳</span>
            </div>
            <h3 id="storesSummaryPending" class="text-2xl font-bold text-amber-500 mt-2">0 รายการ</h3>
            <p class="text-[11px] text-amber-600/80 mt-1">รอเจ้าหน้าที่อนุมัติ</p>
          </div>

          <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition-all">
            <div class="flex items-center justify-between">
              <p class="text-xs font-semibold text-slate-500">กำลังเปิดสตรีมสด</p>
              <span class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-sm">📡</span>
            </div>
            <h3 id="storesSummaryOnline" class="text-2xl font-bold text-teal-600 mt-2">0 ร้าน</h3>
            <p class="text-[11px] text-teal-600/80 mt-1">แสดงหมุดบนแผนที่เรียลไทม์</p>
          </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm space-y-3">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <!-- Status Filter Tabs -->
            <div class="flex flex-wrap items-center gap-1.5">
              <button onclick="setStoreStatusFilter('all', this)" class="store-status-btn bg-emerald-600 text-white text-xs font-semibold px-3 py-1.5 rounded-xl transition-all">ทั้งหมด</button>
              <button onclick="setStoreStatusFilter('pending', this)" class="store-status-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">⏳ รออนุมัติ</button>
              <button onclick="setStoreStatusFilter('verified', this)" class="store-status-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">🟢 Verified</button>
              <button onclick="setStoreStatusFilter('online', this)" class="store-status-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">🟢 เปิดร้านอยู่</button>
              <button onclick="setStoreStatusFilter('offline', this)" class="store-status-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">🔴 ปิดร้านอยู่</button>
              <button onclick="setStoreStatusFilter('rejected', this)" class="store-status-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">🛑 ปฏิเสธ</button>
            </div>

            <!-- View Mode Toggle -->
            <div class="flex items-center space-x-2">
              <span id="storesFilteredCountBadge" class="text-[11px] font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">0 รายการ</span>
              <div class="inline-flex bg-slate-100 p-1 rounded-xl">
                <button id="storeViewCardsBtn" onclick="setStoreViewMode('cards')" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-white text-slate-900 shadow-sm transition-all">🗂️ การ์ด</button>
                <button id="storeViewTableBtn" onclick="setStoreViewMode('table')" class="px-2.5 py-1 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 transition-all">📋 ตาราง</button>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1 border-t border-slate-100">
            <div>
              <input id="storeSearchInput" oninput="renderStoresList()" type="text" placeholder="🔍 ค้นหาชื่อร้าน, เจ้าของ, เบอร์โทร, หมวดหมู่..." class="w-full text-xs bg-slate-50 rounded-xl px-3 py-2 border border-slate-200 outline-none focus:bg-white focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
              <select id="storeSourceFilter" onchange="renderStoresList()" class="w-full text-xs bg-slate-50 rounded-xl px-3 py-2 border border-slate-200 outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="all">🌐 แหล่งข้อมูล: ทั้งหมด (Supabase + MySQL)</option>
                <option value="supabase:shop_owner">☁️ Supabase • shop_owner</option>
                <option value="supabase:vendor">☁️ Supabase • vendor</option>
                <option value="supabase:location">☁️ Supabase • location</option>
                <option value="mysql:gogo_stores">🗄️ MySQL Local • gogo_stores</option>
              </select>
            </div>
            <div>
              <select id="storeCategoryFilter" onchange="renderStoresList()" class="w-full text-xs bg-slate-50 rounded-xl px-3 py-2 border border-slate-200 outline-none focus:ring-2 focus:ring-emerald-500">
                <option value="all">🏷️ หมวดหมู่: ทั้งหมด</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Stores Dynamic Container (Cards or Table) -->
        <div id="storesListContainer">
          <!-- Populated dynamically -->
        </div>
      </div>
