<?php
$contractPdfUrl = gogo_url('doc/' . rawurlencode('สัญญาจ้างพัฒนาระบบ_Gold_Gold_Help_BeCare.pdf'));
$contractDocxUrl = gogo_url('doc/' . rawurlencode('สัญญาจ้างพัฒนาระบบ_Gold_Gold_Help_BeCare.docx'));
$reqPdfUrl = gogo_url('doc/' . rawurlencode('GoldGold_Help_BeCare_Requirement_Updated_12_2026.pdf'));
$reqOriginalDocxUrl = gogo_url('doc/' . rawurlencode('แอป _Gold Gold Help BeCare_.docx'));
$req072026DocxUrl = gogo_url('doc/' . rawurlencode('GoldGold_Help_BeCare_Requirement 072026.docx'));
?>
      <!-- ========================================== -->
      <!-- VIEW 11: PROJECT DOCUMENTS & CONTRACT      -->
      <!-- ========================================== -->
      <div id="view-documents" class="view-section space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <h2 class="text-xl font-bold text-slate-900">📁 ศูนย์รวมเอกสารโครงการ สัญญา &amp; Requirement (Updated 12/2026)</h2>
            <p class="text-xs text-slate-500">Contract Templates, Requirement v2.7 Specification &amp; Web Back Office Screen Inventory</p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <a href="<?= e($contractPdfUrl) ?>" target="_blank" rel="noopener" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-md shadow-emerald-600/20 inline-flex items-center space-x-1.5 transition-all">
              <span>📜</span> <span>เปิดสัญญาจ้าง (PDF 8 หน้า)</span>
            </a>
            <a href="<?= e($contractDocxUrl) ?>" download class="bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3.5 py-2 rounded-xl border border-slate-200 shadow-sm inline-flex items-center space-x-1.5 transition-all">
              <span>📝</span> <span>ดาวน์โหลดสัญญา (.docx)</span>
            </a>
            <a href="<?= e($reqPdfUrl) ?>" target="_blank" rel="noopener" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-3.5 py-2 rounded-xl shadow-sm inline-flex items-center space-x-1.5 transition-all">
              <span>📘</span> <span>Requirement 12/2026 (34 หน้า)</span>
            </a>
          </div>
        </div>

        <!-- Document Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
          <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-5 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between">
                <span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2.5 py-0.5 rounded-full">ฉบับล่าสุด • 12/2026</span>
                <span class="text-lg">📜</span>
              </div>
              <h3 class="font-bold text-sm text-slate-900 mt-3">สัญญาจ้างพัฒนาระบบซอฟต์แวร์และเว็บแอปพลิเคชัน</h3>
              <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">ครอบคลุม Mobile App (iOS/Android), ระบบท่องเที่ยว ททท., Web Back Office 12 หน้าเว็บ, Hybrid DB และภาคผนวก ก–ข</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
              <button onclick="switchDocPreview('contract', <?= e(json_encode($contractPdfUrl)) ?>)" class="flex-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-all">👁️ พรีวิว PDF</button>
              <a href="<?= e($contractDocxUrl) ?>" download class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-all">⬇️ .DOCX</a>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between">
                <span class="bg-sky-100 text-sky-800 text-[10px] font-bold px-2.5 py-0.5 rounded-full">Spec v2.7 • 34 หน้า</span>
                <span class="text-lg">📘</span>
              </div>
              <h3 class="font-bold text-sm text-slate-900 mt-3">Requirement &amp; UI Spec (Updated 12/2026)</h3>
              <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">ข้อกำหนดระบบฉบับสมบูรณ์ พร้อมแผนภาพระบบ 4 ภาพ และภาพหน้าจอ Mobile + Back Office รวม 18 ภาพ</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
              <button onclick="switchDocPreview('requirement', <?= e(json_encode($reqPdfUrl)) ?>)" class="flex-1 bg-sky-50 hover:bg-sky-100 text-sky-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-all">👁️ พรีวิว PDF</button>
              <a href="<?= e($reqPdfUrl) ?>" target="_blank" rel="noopener" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-all">↗️ แท็บใหม่</a>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between">
                <span class="bg-amber-100 text-amber-800 text-[10px] font-bold px-2.5 py-0.5 rounded-full">ขอบเขตแอปต้นฉบับ</span>
                <span class="text-lg">📄</span>
              </div>
              <h3 class="font-bold text-sm text-slate-900 mt-3">แอป _Gold Gold Help BeCare_.docx</h3>
              <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">เอกสารสรุปวัตถุประสงค์ ฟีเจอร์ 4.1–4.18, ระบบยืนยันร้านค้า และเฟสพัฒนา Phase 1–3</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
              <a href="<?= e($reqOriginalDocxUrl) ?>" download class="flex-1 text-center bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold px-3 py-1.5 rounded-lg transition-all">⬇️ ดาวน์โหลด .DOCX</a>
            </div>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between">
                <span class="bg-slate-100 text-slate-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full">อ้างอิงเดิม 07/2026</span>
                <span class="text-lg">🗂️</span>
              </div>
              <h3 class="font-bold text-sm text-slate-900 mt-3">GoldGold_Help_BeCare_Requirement 072026</h3>
              <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">เอกสารข้อกำหนดรุ่นก่อนหน้า (07/2026) สำหรับเปรียบเทียบการเปลี่ยนแปลงฟีเจอร์กับฉบับ 12/2026</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
              <a href="<?= e($req072026DocxUrl) ?>" download class="flex-1 text-center bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition-all">⬇️ ดาวน์โหลด .DOCX</a>
            </div>
          </div>
        </div>

        <!-- Embedded Live PDF Preview -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-slate-50/70">
            <div class="flex items-center space-x-2">
              <span class="text-base">📑</span>
              <div>
                <h3 id="docViewerTitle" class="font-bold text-sm text-slate-900">พรีวิวเอกสาร: สัญญาจ้างพัฒนาระบบ Gold Gold Help BeCare (v2.7 — 8 หน้า)</h3>
                <p class="text-[11px] text-slate-500">แสดงเอกสาร PDF โดยตรงบนหน้าเว็บ (สลับระหว่างสัญญาและ Requirement 12/2026 ได้ทันที)</p>
              </div>
            </div>
            <div class="flex items-center space-x-2">
              <button id="btnPreviewContract" onclick="switchDocPreview('contract', <?= e(json_encode($contractPdfUrl)) ?>)" class="bg-emerald-600 text-white text-xs font-semibold px-3 py-1.5 rounded-xl transition-all">📜 สัญญาจ้าง (.PDF)</button>
              <button id="btnPreviewRequirement" onclick="switchDocPreview('requirement', <?= e(json_encode($reqPdfUrl)) ?>)" class="bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-medium px-3 py-1.5 rounded-xl transition-all">📘 Requirement 12/2026 (.PDF)</button>
            </div>
          </div>
          <div class="w-full h-[640px] bg-slate-100">
            <iframe id="docPdfPreviewFrame" src="<?= e($contractPdfUrl) ?>" class="w-full h-full border-0" title="PDF Document Preview"></iframe>
          </div>
        </div>

        <!-- Web Back Office Pages Inventory (Appendix B Summary) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
              <h3 class="font-bold text-sm text-slate-900">🖥️ รายการหน้าเว็บในระบบ Back Office (อ้างอิงสัญญา ภาคผนวก ข)</h3>
              <p class="text-xs text-slate-500 mt-0.5">คลิกปุ่ม “เปิดหน้าเว็บ” เพื่อสลับไปยังแต่ละหน้าของระบบบริหารจัดการได้ทันที</p>
            </div>
            <button onclick="switchView('dashboard', '📊 แผงควบคุมหลัก & การติดตามชุมชนสด'); setTimeout(() => document.getElementById('requirementDocsSection')?.scrollIntoView({behavior:'smooth'}), 180);" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-3 py-1.5 rounded-xl transition-all">
              🖼️ ดูแกลเลอรี 18 ภาพประกอบ Requirement
            </button>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
              <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase">
                <tr>
                  <th class="py-3 px-4 w-14 text-center">#</th>
                  <th class="py-3 px-4">ชื่อหน้าเว็บ (Web Page)</th>
                  <th class="py-3 px-4">ฟังก์ชันหลักตาม Requirement v2.7</th>
                  <th class="py-3 px-4">Route / Hash</th>
                  <th class="py-3 px-4 text-right">ทางลัด</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr><td class="py-2.5 px-4 text-center font-mono">1</td><td class="py-2.5 px-4 font-semibold">เข้าสู่ระบบผู้ดูแล (Admin Login)</td><td class="py-2.5 px-4">ยืนยันตัวตนผู้ดูแล, Session &amp; CSRF Protection</td><td class="py-2.5 px-4 font-mono text-slate-500">/login</td><td class="py-2.5 px-4 text-right"><a href="<?= e(gogo_url('login')) ?>" target="_blank" class="text-emerald-700 font-semibold hover:underline">เปิดแท็บ ↗</a></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">2</td><td class="py-2.5 px-4 font-semibold">แผงควบคุมหลัก &amp; Live Map</td><td class="py-2.5 px-4">4 KPI Cards, Live Map Cluster, GPS Feed, ตาราง Verified, แกลเลอรี 18 ภาพ</td><td class="py-2.5 px-4 font-mono text-slate-500">#dashboard</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('dashboard','📊 แผงควบคุมหลัก & การติดตามชุมชนสด')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">3</td><td class="py-2.5 px-4 font-semibold">จัดการบัญชีผู้ใช้งาน</td><td class="py-2.5 px-4">ตรวจสอบสถานะสมาชิก, พาร์ทเนอร์, ระงับ/เปิดใช้งานบัญชี</td><td class="py-2.5 px-4 font-mono text-slate-500">#users</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('users','👥 จัดการบัญชีผู้ใช้งาน')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">4</td><td class="py-2.5 px-4 font-semibold">จัดการร้านค้า, Verified &amp; เปิด/ปิดร้าน</td><td class="py-2.5 px-4">อนุมัติ Verified, เปิด-ปิดร้านสด, อัปโหลดรูปปก, Sync Supabase↔MySQL</td><td class="py-2.5 px-4 font-mono text-slate-500">#stores</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('stores','🏪 จัดการร้านค้า & Verified')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">5</td><td class="py-2.5 px-4 font-semibold">จัดการหมุดพิกัด &amp; ป้ายโฆษณา</td><td class="py-2.5 px-4">กำหนดพิกัด Lat/Lng, วันเริ่มต้น/สิ้นสุดโฆษณา, ลิงก์โซเชียล</td><td class="py-2.5 px-4 font-mono text-slate-500">#pins</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('pins','📍 จัดการหมุดพิกัด & โฆษณา')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">6</td><td class="py-2.5 px-4 font-semibold">หมวดหมู่สินค้า &amp; บริการ</td><td class="py-2.5 px-4">บริหารหมวดหมู่ธุรกิจชุมชนสำหรับกรองบนแอปและเว็บ</td><td class="py-2.5 px-4 font-mono text-slate-500">#categories</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('categories','🏷️ หมวดหมู่สินค้า & บริการ')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">7</td><td class="py-2.5 px-4 font-semibold">รีวิวและคะแนนร้านค้า</td><td class="py-2.5 px-4">ตรวจสอบคะแนน 1–5 ดาว, ซ่อนหรือลบรีวิวไม่เหมาะสม</td><td class="py-2.5 px-4 font-mono text-slate-500">#reviews</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('reviews','⭐ รีวิวและคะแนนร้านค้า')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">8</td><td class="py-2.5 px-4 font-semibold">จัดการโปรโมชั่น &amp; ร้านแนะนำ</td><td class="py-2.5 px-4">กำหนด Tag โปรโมชั่น, วันหมดอายุ และสิทธิ์ Recommended Shop</td><td class="py-2.5 px-4 font-mono text-slate-500">#promotions</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('promotions','📢 จัดการโปรโมชั่น')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">9</td><td class="py-2.5 px-4 font-semibold">เรื่องร้องเรียน &amp; หมุดหลอก</td><td class="py-2.5 px-4">รับแจ้งเตือนหมุดปลอม/รูปไม่เหมาะสม และดำเนินการระงับหมุด</td><td class="py-2.5 px-4 font-mono text-slate-500">#reports</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('reports','🚨 เรื่องร้องเรียน & หมุดหลอก')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">10</td><td class="py-2.5 px-4 font-semibold">ตั้งค่าระบบ API Keys &amp; Hybrid Sync</td><td class="py-2.5 px-4">กำหนด Supabase/MySQL Mode, Heartbeat GPS Interval, API Keys</td><td class="py-2.5 px-4 font-mono text-slate-500">#settings</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('settings','⚙️ ตั้งค่าระบบ & API Keys')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr><td class="py-2.5 px-4 text-center font-mono">11</td><td class="py-2.5 px-4 font-semibold">บันทึกการทำงาน (Audit Logs)</td><td class="py-2.5 px-4">ติดตามประวัติการแก้ไข อนุมัติ และความปลอดภัยระบบ</td><td class="py-2.5 px-4 font-mono text-slate-500">#audit</td><td class="py-2.5 px-4 text-right"><button onclick="switchView('audit','📜 บันทึกการทำงาน (Audit Logs)')" class="text-emerald-700 font-semibold hover:underline">เปิดหน้าเว็บ →</button></td></tr>
                <tr class="bg-emerald-50/40"><td class="py-2.5 px-4 text-center font-mono font-bold text-emerald-700">12</td><td class="py-2.5 px-4 font-bold text-emerald-900">ศูนย์รวมเอกสาร สัญญา &amp; Requirement</td><td class="py-2.5 px-4">เปิดอ่านและดาวน์โหลดสัญญาจ้าง (.pdf/.docx) และ Requirement 12/2026</td><td class="py-2.5 px-4 font-mono text-emerald-700 font-semibold">#documents</td><td class="py-2.5 px-4 text-right"><span class="text-emerald-700 font-bold">หน้าปัจจุบัน ✓</span></td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
