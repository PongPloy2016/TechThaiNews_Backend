<!-- MODALS -->

<!-- Modal: Create Store -->
<div id="modal-create-store" class="modal-overlay fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[4500] hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-sm text-slate-900">🏪 ลงทะเบียนร้านค้าใหม่</h3>
      <button onclick="closeModal('modal-create-store')" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
    </div>
    <form onsubmit="submitCreateStore(event)" class="p-6 space-y-3 text-xs">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">ชื่อร้านค้า / บริการ *</label>
          <input name="name" required placeholder="เช่น ร้านกาแฟชุมชน GoGo" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">หมวดหมู่</label>
          <select name="category_name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="ร้านอาหารแท้">🍜 ร้านอาหารแท้</option>
            <option value="สินค้าทั่วไป">🛒 สินค้าทั่วไป</option>
            <option value="สถานที่ท่องเที่ยว">🏞️ สถานที่ท่องเที่ยว</option>
            <option value="บริการช่าง & ซ่อม">🛠️ บริการช่าง &amp; ซ่อม</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">ไอคอนร้าน</label>
          <input name="category_icon" value="🏪" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">ชื่อเจ้าของร้าน</label>
          <input name="owner_name" required placeholder="ชื่อ-นามสกุล" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">เบอร์โทรศัพท์</label>
          <input name="phone" placeholder="08x-xxx-xxxx" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">ละติจูด (Lat)</label>
          <input id="createStoreLat" name="lat" type="number" step="any" value="13.7563" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono outline-none focus:ring-2 focus:ring-rose-400">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">ลองจิจูด (Lng)</label>
          <input id="createStoreLng" name="lng" type="number" step="any" value="100.5018" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono outline-none focus:ring-2 focus:ring-rose-400">
        </div>
        <div class="sm:col-span-2">
          <div class="flex items-center justify-between mb-1">
            <label class="block font-semibold text-slate-700">ที่อยู่ร้านค้า</label>
            <button type="button" onclick="geocodeCreateStoreAddress()" class="text-[10px] font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-lg transition-all">📍 ดึงพิกัดจากที่อยู่</button>
          </div>
          <input id="createStoreAddress" name="address" placeholder="เช่น 123 ถนนสุขุมวิท คลองเตย กรุงเทพมหานคร 10110" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-rose-400">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">สถานะ Verified เริ่มต้น</label>
          <select name="verified_status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="pending">⏳ รออนุมัติ (Pending)</option>
            <option value="verified">🟢 อนุมัติทันที (Verified)</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">สถานะสตรีมสด</label>
          <select name="live_status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="online">🟢 เปิดสตรีมสด (Online)</option>
            <option value="offline">🔴 ปิดร้าน (Offline)</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">รูปปกร้านค้า (อัปโหลดลง uploads/stores/ หรือใส่ URL)</label>
          <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 rounded-xl p-2.5">
            <img id="createStoreCoverPreview" src="" alt="" class="w-16 h-12 rounded-lg object-cover bg-slate-200 hidden shrink-0">
            <div class="flex-1 space-y-1.5 min-w-0">
              <div class="flex items-center gap-2">
                <label class="cursor-pointer bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg font-semibold text-[11px] inline-flex items-center space-x-1 transition-all">
                  <span>📤 อัปโหลดรูปภาพ</span>
                  <input id="createStoreFileInput" type="file" accept="image/jpeg,image/png,image/webp,image/gif" onchange="handleModalImageUpload(this, 'createStoreCoverUrl', 'createStoreCoverPreview')" class="hidden">
                </label>
                <span class="text-[10px] text-slate-400">JPG, PNG, WEBP ≤ 5MB</span>
              </div>
              <input id="createStoreCoverUrl" name="cover_image_url" oninput="updateImagePreview('createStoreCoverUrl', 'createStoreCoverPreview')" placeholder="หรือวาง URL รูปภาพ เช่น /gogoApp_admin_panel/uploads/stores/..." class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] font-mono outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
          </div>
        </div>
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">รายละเอียด</label>
          <input name="description" placeholder="คำอธิบายร้านค้าสั้นๆ" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
      </div>
      <div class="pt-3 flex justify-end space-x-2">
        <button type="button" onclick="closeModal('modal-create-store')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">ยกเลิก</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">บันทึกร้านค้า</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Edit Store -->
<div id="modal-edit-store" class="modal-overlay fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[4500] hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
      <div>
        <h3 class="font-bold text-sm text-slate-900">✏️ แก้ไขข้อมูลร้านค้า</h3>
        <p id="editStoreSourceLabel" class="text-[11px] text-slate-400 mt-0.5"></p>
      </div>
      <button onclick="closeModal('modal-edit-store')" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
    </div>
    <form onsubmit="submitEditStore(event)" class="p-6 space-y-3 text-xs max-h-[80vh] overflow-y-auto">
      <input type="hidden" id="editStoreId" name="id">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">ชื่อร้านค้า / บริการ *</label>
          <input id="editStoreName" name="name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">หมวดหมู่</label>
          <input id="editStoreCategory" name="category_name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">ไอคอนร้าน</label>
          <input id="editStoreIcon" name="category_icon" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">ชื่อเจ้าของร้าน</label>
          <input id="editStoreOwner" name="owner_name" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">เบอร์โทรศัพท์</label>
          <input id="editStorePhone" name="phone" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">ละติจูด (Lat)</label>
          <input id="editStoreLat" name="lat" type="number" step="any" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">ลองจิจูด (Lng)</label>
          <input id="editStoreLng" name="lng" type="number" step="any" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div class="sm:col-span-2">
          <div class="flex items-center justify-between mb-1">
            <label class="block font-semibold text-slate-700">ที่อยู่ร้านค้า (สำหรับเทียบพิกัดแผนที่)</label>
            <div class="flex items-center gap-1.5">
              <button type="button" onclick="geocodeStoreAddress()" class="text-[10px] font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-lg transition-all">📍 ดึงพิกัดจากที่อยู่</button>
              <button type="button" onclick="reverseGeocodeStoreCoords()" class="text-[10px] font-semibold bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 px-2 py-0.5 rounded-lg transition-all">🧭 ดึงที่อยู่จากพิกัด</button>
            </div>
          </div>
          <input id="editStoreAddress" name="address" placeholder="เช่น 14/3 ถนนสาทรใต้ ทุ่งมหาเมฆ สาทร กรุงเทพมหานคร 10120" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">สถานะ Verified</label>
          <select id="editStoreVerified" name="verified_status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="pending">⏳ รออนุมัติ (Pending)</option>
            <option value="verified">🟢 Verified แล้ว</option>
            <option value="rejected">🛑 ปฏิเสธ (Rejected)</option>
          </select>
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">สถานะสตรีมสด</label>
          <select id="editStoreLive" name="live_status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
            <option value="online">🟢 เปิดสตรีมสด (Online)</option>
            <option value="offline">🔴 ปิดร้าน (Offline)</option>
          </select>
        </div>
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">รูปปกร้านค้า (อัปโหลดลง uploads/stores/ หรือใส่ URL)</label>
          <div class="flex items-center gap-3 bg-slate-50 border border-slate-200 rounded-xl p-2.5">
            <img id="editStoreCoverPreview" src="" alt="" class="w-16 h-12 rounded-lg object-cover bg-slate-200 hidden shrink-0">
            <div class="flex-1 space-y-1.5 min-w-0">
              <div class="flex items-center gap-2">
                <label class="cursor-pointer bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg font-semibold text-[11px] inline-flex items-center space-x-1 transition-all">
                  <span>📤 อัปโหลดรูปใหม่</span>
                  <input id="editStoreFileInput" type="file" accept="image/jpeg,image/png,image/webp,image/gif" onchange="handleModalImageUpload(this, 'editStoreCoverUrl', 'editStoreCoverPreview')" class="hidden">
                </label>
                <span class="text-[10px] text-slate-400">บันทึกที่ uploads/stores/</span>
              </div>
              <input id="editStoreCoverUrl" name="cover_image_url" oninput="updateImagePreview('editStoreCoverUrl', 'editStoreCoverPreview')" placeholder="URL รูปภาพร้านค้า" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] font-mono outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
          </div>
        </div>
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">โปรโมชั่น / แท็ก</label>
          <input id="editStorePromo" name="promo_text" placeholder="เช่น ลด 10% เมนูแนะนำ" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
        <div class="sm:col-span-2">
          <label class="block font-semibold text-slate-700 mb-1">รายละเอียดร้าน</label>
          <textarea id="editStoreDescription" name="description" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500"></textarea>
        </div>
      </div>
      <div class="pt-3 flex justify-end space-x-2">
        <button type="button" onclick="closeModal('modal-edit-store')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">ยกเลิก</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">💾 บันทึกการแก้ไข</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Create User -->
<div id="modal-create-user" class="modal-overlay fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[4500] hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-sm text-slate-900">👥 เพิ่มผู้ใช้งานใหม่</h3>
      <button onclick="closeModal('modal-create-user')" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
    </div>
    <form onsubmit="submitCreateUser(event)" class="p-6 space-y-3 text-xs">
      <div>
        <label class="block font-semibold text-slate-700 mb-1">ชื่อ - นามสกุล *</label>
        <input name="full_name" required placeholder="เช่น กิตติ ใจงาม" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <div>
        <label class="block font-semibold text-slate-700 mb-1">อีเมล</label>
        <input name="email" type="email" placeholder="user@email.com" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <div>
        <label class="block font-semibold text-slate-700 mb-1">เบอร์โทรศัพท์</label>
        <input name="phone" placeholder="08x-xxx-xxxx" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <div>
        <label class="block font-semibold text-slate-700 mb-1">ประเภทสิทธิ์</label>
        <select name="role" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
          <option value="member">สมาชิกทั่วไป (Member)</option>
          <option value="vendor">เจ้าของร้าน (Vendor)</option>
          <option value="admin">ผู้ดูแลระบบ (Admin)</option>
        </select>
      </div>
      <div class="pt-3 flex justify-end space-x-2">
        <button type="button" onclick="closeModal('modal-create-user')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">ยกเลิก</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">สร้างบัญชี</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Create Pin Ad -->
<div id="modal-create-pin" class="modal-overlay fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[4500] hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-sm text-slate-900">📍 สร้างหมุดโฆษณาใหม่</h3>
      <button onclick="closeModal('modal-create-pin')" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
    </div>
    <form onsubmit="submitCreatePin(event)" class="p-6 space-y-3 text-xs">
      <div>
        <label class="block font-semibold text-slate-700 mb-1">หัวข้อแบนเนอร์ / หมุดโปรโมชั่น *</label>
        <input name="title" required placeholder="เช่น ลดพิเศษ 20% ร้านในชุมชน" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Lat</label>
          <input name="lat" type="number" step="any" value="13.7563" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Lng</label>
          <input name="lng" type="number" step="any" value="100.5018" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono">
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">รัศมีแสดงผล</label>
          <input name="radius_note" value="รัศมี 5km" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">วันหมดอายุ</label>
          <input name="expires_at" type="date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
        </div>
      </div>
      <div class="pt-3 flex justify-end space-x-2">
        <button type="button" onclick="closeModal('modal-create-pin')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">ยกเลิก</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">สร้างหมุด</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Create Category -->
<div id="modal-create-category" class="modal-overlay fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[4500] hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-sm text-slate-900">🏷️ เพิ่มหมวดหมู่ใหม่</h3>
      <button onclick="closeModal('modal-create-category')" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
    </div>
    <form onsubmit="submitCreateCategory(event)" class="p-6 space-y-3 text-xs">
      <div>
        <label class="block font-semibold text-slate-700 mb-1">ชื่อหมวดหมู่ *</label>
        <input name="name" required placeholder="เช่น คลินิก & สุขภาพ" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">Emoji ไอคอน</label>
          <input name="icon" value="🏥" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">โทนสี</label>
          <select name="color_class" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
            <option value="bg-emerald-100 text-emerald-600">เขียว (Emerald)</option>
            <option value="bg-blue-100 text-blue-600">น้ำเงิน (Blue)</option>
            <option value="bg-amber-100 text-amber-600">เหลืองอำพัน (Amber)</option>
            <option value="bg-purple-100 text-purple-600">ม่วง (Purple)</option>
          </select>
        </div>
      </div>
      <div class="pt-3 flex justify-end space-x-2">
        <button type="button" onclick="closeModal('modal-create-category')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">ยกเลิก</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">เพิ่มหมวดหมู่</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Create Promotion -->
<div id="modal-create-promotion" class="modal-overlay fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[4500] hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
      <h3 class="font-bold text-sm text-slate-900">📢 สร้างโค้ดส่วนลดใหม่</h3>
      <button onclick="closeModal('modal-create-promotion')" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
    </div>
    <form onsubmit="submitCreatePromotion(event)" class="p-6 space-y-3 text-xs">
      <div>
        <label class="block font-semibold text-slate-700 mb-1">รหัสคูปอง (Code) *</label>
        <input name="code" required placeholder="เช่น BECARE50" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 font-mono uppercase outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <div>
        <label class="block font-semibold text-slate-700 mb-1">ชื่อแคมเปญ / รายละเอียด *</label>
        <input name="title" required placeholder="เช่น ส่วนลด 50 บาท สำหรับลูกค้าใหม่" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-emerald-500">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block font-semibold text-slate-700 mb-1">มูลค่าส่วนลด</label>
          <input name="discount_text" value="ลด 15%" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
        </div>
        <div>
          <label class="block font-semibold text-slate-700 mb-1">จำนวนสิทธิ์สูงสุด</label>
          <input name="max_quota" type="number" value="1000" min="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
        </div>
      </div>
      <div class="pt-3 flex justify-end space-x-2">
        <button type="button" onclick="closeModal('modal-create-promotion')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">ยกเลิก</button>
        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">สร้างคูปอง</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Detail Preview -->
<div id="modal-detail" class="modal-overlay fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[4500] hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
      <h3 id="detailModalTitle" class="font-bold text-sm text-slate-900">รายละเอียดข้อมูล</h3>
      <button onclick="closeModal('modal-detail')" class="text-slate-400 hover:text-slate-600 text-lg">✕</button>
    </div>
    <div id="detailModalBody" class="p-6 text-xs space-y-2.5 text-slate-700 max-h-[75vh] overflow-y-auto"></div>
    <div id="detailModalFooter" class="px-6 py-3 bg-slate-50 border-t border-slate-100 flex justify-end space-x-2">
      <button onclick="closeModal('modal-detail')" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold">ปิดหน้าต่าง</button>
    </div>
  </div>
</div>

<!-- Modal: Requirement Document Image Lightbox -->
<div id="modal-doc-image" class="modal-overlay fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-[4600] hidden items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-4xl overflow-hidden flex flex-col max-h-[92vh]">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between gap-3">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <span id="docLightboxBadge" class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded-full">ภาพที่ 1</span>
          <span id="docLightboxPage" class="text-[11px] font-mono text-slate-400">หน้า 2</span>
        </div>
        <h3 id="docLightboxTitle" class="font-bold text-sm text-slate-900 mt-1 truncate">ภาพประกอบ Requirement</h3>
      </div>
      <button onclick="closeModal('modal-doc-image')" class="text-slate-400 hover:text-slate-700 text-xl px-2">✕</button>
    </div>
    <div class="flex-1 bg-slate-100 p-4 flex items-center justify-center overflow-auto min-h-[280px]">
      <img id="docLightboxImg" src="" alt="" class="max-h-[65vh] w-auto object-contain rounded-xl shadow-md bg-white">
    </div>
    <div class="px-5 py-3 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
      <p id="docLightboxDesc" class="text-slate-600 flex-1 min-w-[200px]"></p>
      <div class="flex items-center gap-2 shrink-0">
        <button onclick="stepDocLightbox(-1)" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-semibold">⬅️ ก่อนหน้า</button>
        <button onclick="stepDocLightbox(1)" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-semibold">ถัดไป ➡️</button>
        <a id="docLightboxDownload" href="#" target="_blank" download class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">⬇️ เปิดภาพเต็ม</a>
      </div>
    </div>
  </div>
</div>

<!-- Hidden Quick Image Upload Input for Store Cards -->
<input id="quickStoreUploadInput" type="file" accept="image/jpeg,image/png,image/webp,image/gif" onchange="handleQuickStoreImageChange(this)" class="hidden">
