      <!-- ========================================== -->
      <!-- VIEW 8: FLAGGED REPORTS VIEW               -->
      <!-- ========================================== -->
      <div id="view-reports" class="view-section space-y-6">
        <div>
          <h2 class="text-xl font-bold text-slate-900">🚨 เรื่องร้องเรียน &amp; หมุดหลอก (Flagged Reports)</h2>
          <p class="text-xs text-slate-500">ตรวจสอบและจัดการเรื่องร้องเรียนพิกัดไม่ตรง หมุดหลอก หรือเนื้อหาไม่เหมาะสม</p>
        </div>

        <div id="reportsUrgentBanner" class="bg-rose-50 border border-rose-200 p-4 rounded-2xl flex items-center space-x-3 text-rose-800 text-xs">
          <span class="text-lg">🔥</span>
          <span><strong id="reportsUrgentText">พบเคสหมุดหลอกที่ต้องการการตรวจสอบด่วน</strong> โปรดตรวจสอบและลบหมุดหากพบการกระทำผิดจริง</span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden overflow-x-auto">
          <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase">
              <tr>
                <th class="py-3.5 px-4">รายการที่ถูกแจ้ง</th>
                <th class="py-3.5 px-4">ผู้แจ้งร้องเรียน</th>
                <th class="py-3.5 px-4">สาเหตุที่แจ้ง</th>
                <th class="py-3.5 px-4 text-center">ระดับความสำคัญ</th>
                <th class="py-3.5 px-4 text-right">การจัดการ</th>
              </tr>
            </thead>
            <tbody id="reportsTableBody" class="divide-y divide-slate-100">
              <!-- Populated dynamically -->
            </tbody>
          </table>
        </div>
      </div>
