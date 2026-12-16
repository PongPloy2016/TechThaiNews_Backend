      <!-- ========================================== -->
      <!-- VIEW 6: REVIEWS VIEW                       -->
      <!-- ========================================== -->
      <div id="view-reviews" class="view-section space-y-6">
        <div>
          <h2 class="text-xl font-bold text-slate-900">⭐ รีวิวและคะแนนร้านค้า (Reviews &amp; Ratings)</h2>
          <p class="text-xs text-slate-500">ตรวจสอบความคิดเห็น คะแนนรีวิว และจัดการข้อความสแปม</p>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
          <div class="flex items-center space-x-4 border-b border-slate-100 pb-4">
            <div class="text-center px-4">
              <h3 id="reviewsAvgScore" class="text-4xl font-bold text-slate-900">4.8</h3>
              <p class="text-xs text-amber-500 font-bold mt-1">⭐⭐⭐⭐⭐</p>
              <p id="reviewsTotalCount" class="text-[10px] text-slate-400 mt-0.5">0 รีวิวทั้งหมด</p>
            </div>
            <div id="reviewsRatingBars" class="flex-1 space-y-1 text-xs">
              <div class="flex items-center space-x-2"><span class="w-8">5 ดาว</span><div class="flex-1 bg-slate-100 rounded-full h-2 overflow-hidden"><div class="bg-amber-400 h-full w-[78%]"></div></div><span class="w-8 text-right text-slate-400">78%</span></div>
              <div class="flex items-center space-x-2"><span class="w-8">4 ดาว</span><div class="flex-1 bg-slate-100 rounded-full h-2 overflow-hidden"><div class="bg-amber-400 h-full w-[15%]"></div></div><span class="w-8 text-right text-slate-400">15%</span></div>
            </div>
          </div>

          <div id="reviewsListContainer" class="space-y-3">
            <!-- Populated dynamically -->
          </div>
        </div>
      </div>
