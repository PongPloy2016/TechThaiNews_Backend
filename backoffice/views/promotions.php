      <!-- ========================================== -->
      <!-- VIEW 7: PROMOTIONS VIEW                    -->
      <!-- ========================================== -->
      <div id="view-promotions" class="view-section space-y-6">
        <div class="flex justify-between items-center">
          <div>
            <h2 class="text-xl font-bold text-slate-900">📢 จัดการโปรโมชั่น (Promotions &amp; Coupons)</h2>
            <p class="text-xs text-slate-500">สร้างคูปองส่วนลดและแคมเปญส่งเสริมการขายในชุมชน</p>
          </div>
          <button onclick="openModal('modal-create-promotion')" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-md">
            + สร้างโค้ดส่วนลด
          </button>
        </div>

        <div id="promotionsListContainer" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
          <!-- Populated dynamically -->
        </div>
      </div>
