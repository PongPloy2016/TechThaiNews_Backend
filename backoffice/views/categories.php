      <!-- ========================================== -->
      <!-- VIEW 5: CATEGORIES VIEW                    -->
      <!-- ========================================== -->
      <div id="view-categories" class="view-section space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
          <div>
            <h2 class="text-xl font-bold text-slate-900">🏷️ หมวดหมู่สินค้า &amp; บริการ (Category Management)</h2>
            <p class="text-xs text-slate-500">จัดการประเภทธุรกิจและหมวดหมู่ร้านค้าชุมชน</p>
          </div>
          <button onclick="openModal('modal-create-category')" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-xl shadow-md">
            + เพิ่มหมวดหมู่ใหม่
          </button>
        </div>

        <div id="categoriesGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          <!-- Populated dynamically -->
        </div>
      </div>
