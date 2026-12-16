      <!-- ========================================== -->
      <!-- VIEW 4: PINS & ADS VIEW                    -->
      <!-- ========================================== -->
      <div id="view-pins" class="view-section space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
          <div>
            <h2 class="text-xl font-bold text-slate-900">📍 จัดการหมุดพิกัด &amp; โฆษณา (Pins &amp; Location Ads)</h2>
            <p class="text-xs text-slate-500">จัดการแบนเนอร์โฆษณาและหมุดโปรโมชั่นตามพิกัดบนแผนที่สด</p>
          </div>
          <button onclick="openModal('modal-create-pin')" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-md">
            + สร้างหมุดโฆษณาใหม่
          </button>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
          <h3 class="font-bold text-slate-800 text-sm">รายการป้ายโฆษณาและหมุดโปรโมชั่นที่กำลังแสดงผล</h3>
          <div id="pinAdsGrid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Populated dynamically -->
          </div>
        </div>
      </div>
