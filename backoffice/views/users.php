      <!-- ========================================== -->
      <!-- VIEW 2: USERS MANAGEMENT VIEW              -->
      <!-- ========================================== -->
      <div id="view-users" class="view-section space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
          <div>
            <h2 class="text-xl font-bold text-slate-900">👥 จัดการบัญชีผู้ใช้งาน (User Management)</h2>
            <p class="text-xs text-slate-500">ตรวจสอบและจัดการสิทธิ์สมาชิก ผู้ประกอบการ และผู้ดูแลระบบ</p>
          </div>
          <button onclick="openModal('modal-create-user')" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-md transition-all">
            + เพิ่มผู้ใช้งานใหม่
          </button>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
          <div id="userFilterTabs" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <button onclick="setUserFilter('all', this)" class="user-filter-btn bg-emerald-600 text-white text-xs font-semibold px-3 py-1.5 rounded-xl">ทั้งหมด</button>
            <button onclick="setUserFilter('member', this)" class="user-filter-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl">สมาชิก</button>
            <button onclick="setUserFilter('vendor', this)" class="user-filter-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl">เจ้าของร้าน</button>
            <button onclick="setUserFilter('suspended', this)" class="user-filter-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl">ถูกระงับ</button>
          </div>
          <div class="w-full sm:w-72">
            <input id="userSearchInput" oninput="renderUsersTable()" type="text" placeholder="🔍 ค้นหาชื่อ, อีเมล, เบอร์โทร..." class="w-full text-xs bg-slate-50 rounded-xl px-3 py-1.5 border border-slate-200 outline-none focus:ring-2 focus:ring-emerald-500">
          </div>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden overflow-x-auto">
          <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase">
              <tr>
                <th class="py-3.5 px-4">ผู้ใช้งาน</th>
                <th class="py-3.5 px-4">อีเมล / เบอร์โทร</th>
                <th class="py-3.5 px-4">ประเภทสิทธิ์</th>
                <th class="py-3.5 px-4">วันที่สมัคร</th>
                <th class="py-3.5 px-4 text-center">สถานะ</th>
                <th class="py-3.5 px-4 text-right">การจัดการ</th>
              </tr>
            </thead>
            <tbody id="usersTableBody" class="divide-y divide-slate-100">
              <!-- Populated dynamically -->
            </tbody>
          </table>
        </div>
      </div>
