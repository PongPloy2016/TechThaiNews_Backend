      <!-- ========================================== -->
      <!-- VIEW 10: AUDIT LOGS VIEW                   -->
      <!-- ========================================== -->
      <div id="view-audit" class="view-section space-y-6">
        <div>
          <h2 class="text-xl font-bold text-slate-900">📜 บันทึกการทำงานของระบบ (Audit Logs)</h2>
          <p class="text-xs text-slate-500">ตรวจสอบประวัติการทำรายการของผู้ดูแลระบบและกิจกรรมความปลอดภัย</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden overflow-x-auto">
          <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase">
              <tr>
                <th class="py-3.5 px-4">เวลาทำรายการ</th>
                <th class="py-3.5 px-4">ผู้ทำรายการ</th>
                <th class="py-3.5 px-4">กิจกรรม (Action)</th>
                <th class="py-3.5 px-4">IP Address</th>
                <th class="py-3.5 px-4 text-center">ผลลัพธ์</th>
              </tr>
            </thead>
            <tbody id="auditLogsTableBody" class="divide-y divide-slate-100">
              <!-- Populated dynamically -->
            </tbody>
          </table>
        </div>
      </div>
