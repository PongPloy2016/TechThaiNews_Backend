<?php
$csrfToken = AuthService::getCsrfToken();
$apiUrl = gogo_url('backoffice/api.php');
$sbUrl = $initialData['settings']['supabase_url'] ?? '';
$sbAnon = $initialData['settings']['supabase_anon_key'] ?? '';
?>
<!-- TOAST NOTIFICATION CONTAINER -->
<div id="toastContainer" class="fixed bottom-5 right-5 z-[5000] flex flex-col space-y-2 pointer-events-none"></div>

<script>
  const API_URL = <?= json_encode($apiUrl) ?>;
  const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
  const SUPABASE_CFG = {
    url: <?= json_encode($sbUrl) ?>,
    anonKey: <?= json_encode($sbAnon) ?>,
    mode: <?= json_encode($initialData['data_mode'] ?? 'local') ?>
  };

  let appState = <?= json_encode($initialData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  let map;
  let markersLayer = L.layerGroup();
  let currentUserFilter = 'all';
  let currentStoreStatusFilter = 'all';
  let currentStoreViewMode = 'cards';
  let globalSearchTerm = '';
  let realtimeStatusEvents = [];
  let realtimeChannel = null;
  let realtimeWsConnected = false;
  let realtimePollTimer = null;
  let realtimeDebounceTimer = null;
  let isSilentRefreshing = false;

  function buildStoreSnapshotMap(stores) {
    const m = new Map();
    (stores || []).forEach(s => {
      m.set(String(s.id), {
        id: String(s.id),
        name: s.name || '',
        live_status: s.live_status || 'offline',
        verified_status: s.verified_status || 'pending',
        lat: Number(s.lat || 0).toFixed(5),
        lng: Number(s.lng || 0).toFixed(5),
        address: s.address || '',
        cover_image_url: s.cover_image_url || '',
        source: s.source || ''
      });
    });
    return m;
  }

  function pushRealtimeEvent(ev) {
    realtimeStatusEvents.unshift({
      ...ev,
      ts: ev.ts || new Date().toISOString()
    });
    if (realtimeStatusEvents.length > 25) {
      realtimeStatusEvents = realtimeStatusEvents.slice(0, 25);
    }
  }

  function applyIncomingState(nextData, sourceLabel = 'api') {
    if (!nextData || typeof nextData !== 'object') return false;
    const prevMap = buildStoreSnapshotMap(appState?.stores || []);
    const nextMap = buildStoreSnapshotMap(nextData.stores || []);
    let changed = prevMap.size !== nextMap.size;

    (nextData.stores || []).forEach(ns => {
      const key = String(ns.id);
      const prev = prevMap.get(key);
      if (!prev) {
        changed = true;
        if (sourceLabel !== 'init') {
          pushRealtimeEvent({
            kind: 'new',
            storeId: ns.id,
            storeName: ns.name,
            liveStatus: ns.live_status,
            image: ns.cover_image_url || ns.logo_url || '',
            address: ns.address || ns.province || '',
            source: ns.source || 'supabase',
            lat: ns.lat,
            lng: ns.lng,
            text: `เพิ่มร้านใหม่จาก ${ns.source || 'ระบบ'}`
          });
        }
        return;
      }
      if (prev.live_status !== (ns.live_status || 'offline')) {
        changed = true;
        const opened = ns.live_status === 'online';
        pushRealtimeEvent({
          kind: opened ? 'opened' : 'closed',
          storeId: ns.id,
          storeName: ns.name,
          liveStatus: ns.live_status,
          image: ns.cover_image_url || ns.logo_url || '',
          address: ns.address || ns.province || '',
          source: ns.source || 'supabase',
          lat: ns.lat,
          lng: ns.lng,
          text: opened ? 'เปลี่ยนสถานะเป็น เปิดร้านสด (Online)' : 'เปลี่ยนสถานะเป็น ปิดร้าน (Offline)'
        });
        showToast(opened
          ? `🟢 ร้าน "${ns.name}" เปิดร้านแล้ว (Supabase Realtime)`
          : `🔴 ร้าน "${ns.name}" ปิดร้านแล้ว (Supabase Realtime)`);
      } else if (
        prev.verified_status !== (ns.verified_status || 'pending') ||
        prev.name !== (ns.name || '') ||
        prev.address !== (ns.address || '') ||
        prev.lat !== Number(ns.lat || 0).toFixed(5) ||
        prev.lng !== Number(ns.lng || 0).toFixed(5) ||
        prev.cover_image_url !== (ns.cover_image_url || '')
      ) {
        changed = true;
      }
    });

    if ((appState?.live_locations || []).length !== (nextData.live_locations || []).length ||
        (appState?.users || []).length !== (nextData.users || []).length ||
        (appState?.reports || []).length !== (nextData.reports || []).length) {
      changed = true;
    }

    appState = nextData;
    updateRealtimeClockUi();

    if (changed || sourceLabel !== 'poll') {
      renderAll();
    } else {
      renderStreamTicker();
    }
    return changed;
  }

  function updateRealtimeClockUi() {
    const timeStr = new Date().toLocaleTimeString('th-TH', { hour12: false });
    const sub = document.getElementById('realtimeFeedSubtitle');
    if (sub) {
      sub.innerText = realtimeWsConnected
        ? `WS Live • อัปเดต ${timeStr}`
        : `Auto Sync • อัปเดต ${timeStr}`;
    }
    const badge = document.getElementById('realtimeFeedBadge');
    if (badge) {
      badge.innerText = realtimeWsConnected ? 'WS + Live' : 'Auto Live';
    }
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatThaiDateTime(isoStr) {
    if (!isoStr) return '-';
    const d = new Date(isoStr);
    if (isNaN(d.getTime())) return String(isoStr);
    return d.toLocaleTimeString('th-TH', { hour12: false }) + ' ' + d.toLocaleDateString('th-TH');
  }

  function formatThaiTime(isoStr) {
    if (!isoStr) return new Date().toLocaleTimeString('th-TH', { hour12: false });
    const d = new Date(isoStr);
    if (isNaN(d.getTime())) return String(isoStr);
    return d.toLocaleTimeString('th-TH', { hour12: false });
  }

  async function apiCall(action, payload = null, method = 'POST') {
    const url = method === 'GET' ? `${API_URL}?action=${encodeURIComponent(action)}` : API_URL;
    const options = {
      method,
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': CSRF_TOKEN
      }
    };
    if (method !== 'GET') {
      options.body = JSON.stringify({ action, csrf_token: CSRF_TOKEN, ...(payload || {}) });
    }
    const resp = await fetch(url, options);
    if (resp.status === 401) {
      window.location.href = <?= json_encode(gogo_url('login')) ?>;
      return null;
    }
    const json = await resp.json();
    if (!json.ok) {
      showToast('❌ ' + (json.error || 'เกิดข้อผิดพลาด'));
      return null;
    }
    if (json.data) {
      applyIncomingState(json.data, method === 'GET' ? 'poll' : 'mutation');
    }
    return json;
  }

  function toggleMobileSidebar(open) {
    const drawer = document.getElementById('sidebarDrawer');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (!drawer || !backdrop) return;
    if (open) {
      drawer.classList.remove('-translate-x-full');
      backdrop.classList.remove('hidden');
    } else {
      drawer.classList.add('-translate-x-full');
      backdrop.classList.add('hidden');
    }
  }

  function handleSidebarToggle() {
    if (window.innerWidth >= 1024) {
      const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
      try {
        localStorage.setItem('gogo_sidebar_collapsed', collapsed ? '1' : '0');
      } catch (e) {}
      setTimeout(() => {
        if (map && map.invalidateSize) map.invalidateSize();
        if (categoryChartInstance && categoryChartInstance.resize) categoryChartInstance.resize();
      }, 240);
    } else {
      const drawer = document.getElementById('sidebarDrawer');
      const isClosed = drawer && drawer.classList.contains('-translate-x-full');
      toggleMobileSidebar(!!isClosed);
    }
  }

  function toggleSidebarGroup(groupId, forceOpen = null) {
    const body = document.getElementById('group-' + groupId);
    const chevron = document.getElementById('chevron-' + groupId);
    if (!body) return;
    const isHidden = body.classList.contains('hidden');
    const shouldOpen = forceOpen !== null ? forceOpen : isHidden;
    if (shouldOpen) {
      body.classList.remove('hidden');
      if (chevron) chevron.classList.add('rotate-180');
    } else {
      body.classList.add('hidden');
      if (chevron) chevron.classList.remove('rotate-180');
    }
  }

  function filterSidebarMenu(term) {
    const q = (term || '').trim().toLowerCase();
    document.querySelectorAll('.nav-btn').forEach(btn => {
      const label = (btn.dataset.menuLabel || btn.innerText || '').toLowerCase();
      const matched = !q || label.includes(q);
      const wrap = btn.closest('.tree-branch') || btn;
      wrap.classList.toggle('hidden', !matched);
    });
    document.querySelectorAll('.sidebar-group').forEach(grp => {
      const grpId = grp.dataset.groupId;
      const children = grp.querySelectorAll('.tree-branch');
      const anyVisible = Array.from(children).some(ch => !ch.classList.contains('hidden'));
      grp.classList.toggle('hidden', !anyVisible && q !== '');
      if (q && anyVisible && grpId) {
        toggleSidebarGroup(grpId, true);
      }
    });
  }

  function switchView(viewName, titleText) {
    document.querySelectorAll('.view-section').forEach(el => el.classList.remove('active'));
    const targetView = document.getElementById('view-' + viewName);
    if (targetView) targetView.classList.add('active');

    const navTitleElem = document.getElementById('currentNavTitle');
    if (navTitleElem && titleText) navTitleElem.innerText = titleText;

    document.querySelectorAll('.nav-btn.nav-top').forEach(btn => {
      btn.className = 'nav-btn nav-top w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition-all';
    });
    document.querySelectorAll('.nav-btn.nav-child').forEach(btn => {
      btn.className = 'nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-medium bg-slate-50/90 hover:bg-slate-100 text-slate-600 rounded-xl transition-all';
    });
    document.querySelectorAll('.sidebar-group-trigger').forEach(trg => {
      trg.className = 'sidebar-group-trigger w-full flex items-center justify-between px-3.5 py-2.5 text-[13px] font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900 rounded-xl transition-all';
    });

    const activeNav = document.getElementById('nav-' + viewName);
    if (activeNav) {
      if (activeNav.classList.contains('nav-child')) {
        activeNav.className = 'nav-btn nav-child w-full text-left flex items-center justify-between px-3.5 py-2.5 text-[12.5px] font-semibold bg-rose-50 text-rose-500 rounded-xl transition-all';
        const grpId = activeNav.dataset.group;
        if (grpId) {
          toggleSidebarGroup(grpId, true);
          const grpEl = document.querySelector(`.sidebar-group[data-group-id="${grpId}"] .sidebar-group-trigger`);
          if (grpEl) {
            grpEl.className = 'sidebar-group-trigger w-full flex items-center justify-between px-3.5 py-2.5 text-[13px] font-semibold bg-rose-50/80 text-slate-900 rounded-xl transition-all';
          }
        }
      } else {
        activeNav.className = 'nav-btn nav-top w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-[13px] font-semibold bg-rose-50 text-rose-500 rounded-xl transition-all';
      }
    }

    if (viewName === 'dashboard' && map) {
      setTimeout(() => map.invalidateSize(), 100);
      setTimeout(() => map.invalidateSize(), 300);
    }

    toggleMobileSidebar(false);
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '#' + viewName);
    }
    showToast('📑 สลับไปยังเมนู: ' + (titleText || viewName));
  }

  function handleGlobalSearch(term) {
    globalSearchTerm = (term || '').trim().toLowerCase();
    renderVerificationTable();
    renderUsersTable();
    renderStoresList();
  }

  // Modal helpers
  function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
  }

  function isDarkMode() {
    return document.documentElement.classList.contains('dark');
  }

  function syncThemeUi() {
    const dark = isDarkMode();
    const moon = document.getElementById('themeIconMoon');
    const sun = document.getElementById('themeIconSun');
    if (moon) moon.classList.toggle('hidden', dark);
    if (sun) sun.classList.toggle('hidden', !dark);

    const mapEl = document.getElementById('map');
    if (mapEl) {
      mapEl.classList.toggle('dark-map-tiles', dark && currentMapStyle !== 'google_satellite');
    }

    if (categoryChartInstance) {
      const tickColor = dark ? '#94a3b8' : '#64748b';
      const gridColor = dark ? '#1e293b' : '#f1f5f9';
      categoryChartInstance.options.plugins.legend.labels.color = tickColor;
      categoryChartInstance.options.scales.x.ticks.color = tickColor;
      categoryChartInstance.options.scales.y.ticks.color = tickColor;
      categoryChartInstance.options.scales.y.grid.color = gridColor;
      categoryChartInstance.update('none');
    }
  }

  function toggleTheme() {
    const nextDark = !isDarkMode();
    document.documentElement.classList.toggle('dark', nextDark);
    try {
      localStorage.setItem('gogo_theme', nextDark ? 'dark' : 'light');
    } catch (e) {}
    syncThemeUi();
    showToast(nextDark ? '🌙 เปิดโหมดมืด (Dark Mode) แล้ว' : '☀️ เปิดโหมดสว่าง (Light Mode) แล้ว');
  }

  let mapBaseLayers = {};
  let myLocationLayer = L.layerGroup();
  let lastMyLocation = null;
  let currentMapStyle = 'google_street';
  let categoryChartInstance = null;

  function initMap() {
    map = L.map('map', { zoomControl: false }).setView([13.7563, 100.5018], 12);
    mapBaseLayers = {
      google_street: L.tileLayer('https://mt{s}.google.com/vt/lyrs=m&hl=th&x={x}&y={y}&z={z}', {
        subdomains: ['0', '1', '2', '3'],
        maxZoom: 20,
        attribution: '&copy; Google Maps'
      }),
      google_satellite: L.tileLayer('https://mt{s}.google.com/vt/lyrs=y&hl=th&x={x}&y={y}&z={z}', {
        subdomains: ['0', '1', '2', '3'],
        maxZoom: 20,
        attribution: '&copy; Google Maps Satellite'
      }),
      google_traffic: L.tileLayer('https://mt{s}.google.com/vt/lyrs=m,traffic&hl=th&x={x}&y={y}&z={z}', {
        subdomains: ['0', '1', '2', '3'],
        maxZoom: 20,
        attribution: '&copy; Google Maps Traffic'
      }),
      osm: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
      })
    };
    mapBaseLayers.google_street.addTo(map);
    markersLayer.addTo(map);
    myLocationLayer.addTo(map);
    renderAll();
    syncThemeUi();
    initSupabaseRealtime();
    if (navigator.permissions && navigator.permissions.query) {
      navigator.permissions.query({ name: 'geolocation' }).then(res => {
        if (res.state === 'granted') {
          locateMyPosition(true);
        }
      }).catch(() => {});
    }
  }

  function setMapBaseLayer(style) {
    if (!map || !mapBaseLayers[style]) return;
    currentMapStyle = style;
    Object.values(mapBaseLayers).forEach(layer => {
      if (layer && map.hasLayer(layer)) map.removeLayer(layer);
    });
    mapBaseLayers[style].addTo(map);

    const btnMap = {
      google_street: 'btnMapGoogleStreet',
      google_satellite: 'btnMapGoogleSat',
      google_traffic: 'btnMapGoogleTraffic',
      osm: 'btnMapOsm'
    };
    const activeCls = 'map-layer-btn px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-500 text-white transition-all';
    const idleCls = 'map-layer-btn px-2 py-0.5 rounded text-[10px] font-medium text-slate-600 hover:text-slate-900 transition-all';
    Object.entries(btnMap).forEach(([k, id]) => {
      const el = document.getElementById(id);
      if (el) el.className = (k === style) ? activeCls : idleCls;
    });
    syncThemeUi();
  }

  function renderAll() {
    renderKpis();
    renderMapMarkers();
    renderStreamTicker();
    renderDashboardAnalytics();
    renderVerificationTable();
    renderUsersTable();
    renderStoresList();
    renderPinAds();
    renderCategories();
    renderReviews();
    renderPromotions();
    renderReports();
    renderAuditLogs();
    renderDocGallery();
  }

  function renderKpis() {
    const k = appState.kpis || {};
    const setHtml = (id, html) => {
      const el = document.getElementById(id);
      if (el) el.innerHTML = html;
    };
    setHtml('statTotalUsers', `${Number(k.total_users || 0).toLocaleString()} <span class="text-xs font-normal text-slate-500">บัญชี</span>`);
    setHtml('statActiveStores', `${Number(k.active_stores || 0).toLocaleString()} <span class="text-xs font-normal text-slate-500">แห่ง (สด)</span>`);
    setHtml('statPendingCount', `${Number(k.pending_approvals || 0).toLocaleString()} <span class="text-xs font-normal text-slate-500">รายการ</span>`);
    setHtml('statOpenReports', `${Number(k.open_reports || 0).toLocaleString()} <span class="text-xs font-normal text-slate-500">เคส (รอด่วน)</span>`);

    const bp = document.getElementById('badgePendingStores');
    if (bp) bp.innerText = k.pending_approvals || 0;
    const br = document.getElementById('badgeOpenReports');
    if (br) br.innerText = k.open_reports || 0;
    const nb = document.getElementById('notifBadge');
    if (nb) nb.innerText = Number(k.pending_approvals || 0) + Number(k.open_reports || 0);

    setHtml('storesSummaryTotal', `${Number(k.total_stores || 0).toLocaleString()} ร้าน`);
    setHtml('storesSummaryVerified', `${Number(k.verified_stores || 0).toLocaleString()} ร้านค้า`);
    setHtml('storesSummaryPending', `${Number(k.pending_approvals || 0).toLocaleString()} รายการ`);
    setHtml('storesSummaryOnline', `${Number(k.active_stores || 0).toLocaleString()} ร้าน`);
    const vSel = document.getElementById('dashboardVerifyFilter');
    if (vSel && vSel.options.length >= 3) {
      vSel.options[0].text = `ทั้งหมด (${Number(k.total_stores || 0)} รายการ)`;
      vSel.options[1].text = `รอการตรวจสอบ (${Number(k.pending_approvals || 0)})`;
      vSel.options[2].text = `อนุมัติแล้ว (${Number(k.verified_stores || 0)})`;
    }
    populateStoreCategoryFilter();
  }

  function renderMapMarkers() {
    if (!map) return;
    markersLayer.clearLayers();

    const showOnline = document.getElementById('filterOpenShops')?.checked ?? true;
    const showMembers = document.getElementById('filterMembers')?.checked ?? true;
    const showOffline = document.getElementById('filterClosedShops')?.checked ?? true;
    const verifiedOnly = document.getElementById('filterVerifiedOnly')?.checked ?? false;
    const mapCat = document.getElementById('mapCategoryFilter')?.value || 'all';

    (appState.map_pins || []).forEach(pin => {
      if (pin.status === 'online' && !showOnline) return;
      if (pin.status === 'member' && !showMembers) return;
      if (pin.status === 'offline' && !showOffline) return;
      if (pin.status !== 'member') {
        if (verifiedOnly && !pin.verified) return;
        if (mapCat !== 'all' && (pin.category || '') !== mapCat) return;
      }

      let pinClass = 'pin-online';
      let pinEmoji = '🟢';
      if (pin.status === 'member') { pinClass = 'pin-member'; pinEmoji = '🔵'; }
      if (pin.status === 'offline') { pinClass = 'pin-offline'; pinEmoji = '🔴'; }

      const imgUrl = pin.cover_image_url || pin.logo_url || '';
      const markerInner = imgUrl
        ? `<img src="${escapeHtml(imgUrl)}" alt="" onerror="this.outerHTML='${pinEmoji}'" class="w-full h-full object-cover rounded-full">`
        : `${pinEmoji}`;

      const customIcon = L.divIcon({
        className: 'custom-pin-wrapper',
        html: `<div class="custom-store-pin ${pinClass} w-9 h-9 text-base font-bold relative bg-white overflow-hidden p-0.5">${markerInner}</div>`,
        iconSize: [36, 36],
        iconAnchor: [18, 18]
      });

      const lat = Number(pin.lat || 13.7563);
      const lng = Number(pin.lng || 100.5018);

      const popupImgHtml = imgUrl
        ? `<div class="mb-2 -mx-1 -mt-1 rounded-xl overflow-hidden h-28 bg-slate-100 border border-slate-200 relative">
             <img src="${escapeHtml(imgUrl)}" alt="${escapeHtml(pin.name)}" onerror="this.parentElement.style.display='none'" class="w-full h-full object-cover">
             <span class="absolute top-1.5 left-1.5 bg-slate-900/75 text-white text-[10px] font-semibold px-2 py-0.5 rounded-md">${pinEmoji} ${pin.status === 'online' ? 'เปิดร้านสด' : 'ปิดร้าน'}</span>
             ${pin.verified ? `<span class="absolute top-1.5 right-1.5 bg-emerald-600 text-white text-[10px] font-bold px-2 py-0.5 rounded-md">✓ Verified</span>` : ''}
           </div>`
        : '';

      const gmapsLink = `https://www.google.com/maps?q=${encodeURIComponent(lat + ',' + lng)}`;
      const storeDetailBtn = pin.status !== 'member' && pin.id
        ? `<div class="mt-2 grid grid-cols-2 gap-1.5">
             <button onclick="inspectStore('${escapeHtml(pin.id)}')" class="bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold py-1.5 px-2 rounded-lg transition-all">🏪 ดูหน้าร้าน</button>
             <a href="${gmapsLink}" target="_blank" rel="noopener" class="bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-center text-[11px] font-semibold py-1.5 px-2 rounded-lg transition-all">🗺️ Google Maps</a>
           </div>`
        : '';

      const popupContent = `
        <div class="p-1 font-sans text-xs min-w-[210px] max-w-[245px]">
          ${popupImgHtml}
          <div class="flex items-center space-x-1 font-bold text-slate-900">
            <span>${pinEmoji}</span> <span>${escapeHtml(pin.name)}</span>
          </div>
          <p class="text-slate-500 mt-1">${escapeHtml(pin.category)} ${pin.rating ? '⭐ ' + escapeHtml(pin.rating) : ''}</p>
          ${pin.address ? `<p class="text-slate-600 mt-1 leading-snug">📍 ${escapeHtml(pin.address)}</p>` : ''}
          ${pin.phone ? `<p class="text-slate-600 mt-0.5">📞 ${escapeHtml(pin.phone)}</p>` : ''}
          ${pin.promo ? `<span class="inline-block mt-1 bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded">${escapeHtml(pin.promo)}</span>` : ''}
          ${pin.speed ? `<span class="inline-block mt-1 bg-blue-100 text-blue-800 font-bold px-2 py-0.5 rounded">ความเร็ว ${escapeHtml(pin.speed)}</span>` : ''}
          <div class="mt-2 text-[10px] text-slate-400 border-t pt-1 font-mono">
            Lat: ${lat.toFixed(4)}, Lng: ${lng.toFixed(4)}
          </div>
          ${storeDetailBtn}
        </div>
      `;

      L.marker([lat, lng], { icon: customIcon }).bindPopup(popupContent, { maxWidth: 260 }).addTo(markersLayer);
    });
  }

  function toggleMapFilter() { renderMapMarkers(); }

  function recenterMap() {
    if (!map) return;
    const layers = markersLayer.getLayers ? markersLayer.getLayers() : [];
    if (layers.length > 0 && markersLayer.getBounds) {
      map.flyToBounds(markersLayer.getBounds().pad(0.15), { duration: 1.0, maxZoom: 13 });
    } else {
      map.flyTo([13.7563, 100.5018], 13, { duration: 1.2 });
    }
    showToast('🎯 จัดมุมกล้องแผนที่ให้เห็นหมุดร้านทั้งหมดเรียบร้อย');
  }

  function focusPinOnMap(lat, lng) {
    if (!map) return;
    switchView('dashboard', '📊 แผงควบคุมหลัก & การติดตามชุมชนสด');
    setTimeout(() => {
      map.flyTo([Number(lat), Number(lng)], 15, { duration: 1.0 });
    }, 200);
  }

  const MY_SAVED_LOC_KEY = 'gogo_my_saved_location';

  function getSavedMyLocation() {
    try {
      const raw = localStorage.getItem(MY_SAVED_LOC_KEY);
      if (!raw) return null;
      const parsed = JSON.parse(raw);
      if (parsed && Number.isFinite(Number(parsed.lat)) && Number.isFinite(Number(parsed.lng))) {
        return { lat: Number(parsed.lat), lng: Number(parsed.lng) };
      }
    } catch (e) {}
    return null;
  }

  function saveMyLocation(lat, lng) {
    try {
      localStorage.setItem(MY_SAVED_LOC_KEY, JSON.stringify({ lat, lng, savedAt: Date.now() }));
    } catch (e) {}
  }

  function clearSavedMyLocation() {
    try {
      localStorage.removeItem(MY_SAVED_LOC_KEY);
    } catch (e) {}
  }

  function enablePickMyLocationOnMap() {
    if (!map) return;
    if (window._gogoPickLocationHandler) {
      map.off('click', window._gogoPickLocationHandler);
      window._gogoPickLocationHandler = null;
    }
    const container = map.getContainer();
    if (container) container.style.cursor = 'crosshair';
    showToast('📍 คลิกบนแผนที่ตรงตำแหน่งจริงของคุณ (เช่น ราชบุรี) เพื่อบันทึกพิกัด');

    window._gogoPickLocationHandler = async (e) => {
      if (container) container.style.cursor = '';
      window._gogoPickLocationHandler = null;
      const { lat, lng } = e.latlng;
      saveMyLocation(lat, lng);
      const marker = await renderMyLocationPin(lat, lng, 0, false, '', true);
      map.flyTo([lat, lng], Math.max(map.getZoom(), 14), { duration: 0.8 });
      if (marker) setTimeout(() => marker.openPopup(), 500);
      showToast(`✅ บันทึกตำแหน่งของคุณแล้ว (${lat.toFixed(4)}, ${lng.toFixed(4)})`);
    };
    map.once('click', window._gogoPickLocationHandler);
  }

  function focusMyLocation() {
    if (!map || !lastMyLocation) {
      locateMyPosition(false);
      return;
    }
    map.flyTo([lastMyLocation.lat, lastMyLocation.lng], 15, { duration: 1.0 });
  }

  function openCreateStoreAtCoords(lat, lng, addr) {
    const latEl = document.getElementById('createStoreLat');
    const lngEl = document.getElementById('createStoreLng');
    const addrEl = document.getElementById('createStoreAddress');
    if (latEl) latEl.value = Number(lat).toFixed(6);
    if (lngEl) lngEl.value = Number(lng).toFixed(6);
    if (addrEl && addr) addrEl.value = addr;
    openModal('modal-create-store');
  }

  async function renderMyLocationPin(lat, lng, accuracyMeters, isApproxIp = false, ipAddrLabel = '', isManualSaved = false) {
    if (!map) return;
    myLocationLayer.clearLayers();
    lastMyLocation = { lat, lng, accuracy: accuracyMeters || 0, address: ipAddrLabel || '', isManualSaved };

    const badge = document.getElementById('myLocationBadge');
    const coordsEl = document.getElementById('myLocationCoordsText');
    if (badge && coordsEl) {
      badge.classList.remove('hidden');
      const suffix = accuracyMeters
        ? ` (±${Math.round(accuracyMeters)}m)`
        : (isManualSaved ? ' (ปักหมุดเอง)' : (isApproxIp ? ' (IP)' : ''));
      coordsEl.innerText = `${lat.toFixed(5)}, ${lng.toFixed(5)}${suffix}`;
    }

    if (accuracyMeters && accuracyMeters > 0) {
      L.circle([lat, lng], {
        radius: Math.min(accuracyMeters, 1500),
        color: '#2563eb',
        fillColor: '#3b82f6',
        fillOpacity: 0.12,
        weight: 1.5
      }).addTo(myLocationLayer);
    }

    const selfIcon = L.divIcon({
      className: 'custom-self-pin',
      html: `
        <div class="relative flex items-center justify-center w-9 h-9">
          <span class="absolute w-7 h-7 rounded-full bg-blue-500/40 animate-ping"></span>
          <span class="relative w-5 h-5 rounded-full bg-blue-600 border-2 border-white shadow-lg flex items-center justify-center">
            <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
          </span>
        </div>
      `,
      iconSize: [36, 36],
      iconAnchor: [18, 18]
    });

    const marker = L.marker([lat, lng], { icon: selfIcon, zIndexOffset: 1000 }).addTo(myLocationLayer);

    let resolvedAddr = ipAddrLabel;
    try {
      const resp = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=th`);
      const geo = await resp.json();
      if (geo && geo.display_name) {
        resolvedAddr = geo.display_name;
        lastMyLocation.address = resolvedAddr;
        if (coordsEl) {
          coordsEl.innerText = `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
        }
      }
    } catch (e) {
      // Keep fallback label
    }

    const encodedAddr = escapeHtml(resolvedAddr || '').replace(/'/g, "\\'");
    const pinTitle = isManualSaved
      ? 'ตำแหน่งที่คุณปักหมุดไว้'
      : (isApproxIp ? 'ตำแหน่งประมาณจาก IP (อาจตรงไปกรุงเทพฯ)' : 'ตำแหน่งเครื่องของคุณ');
    const popupHtml = `
      <div class="p-1 font-sans text-xs min-w-[220px] max-w-[260px]">
        <div class="flex items-center gap-1.5 font-bold text-blue-700">
          <span>📍</span>
          <span>${pinTitle}</span>
        </div>
        ${resolvedAddr ? `<p class="text-slate-600 mt-1 leading-snug">${escapeHtml(resolvedAddr)}</p>` : ''}
        <div class="mt-1.5 text-[10px] text-slate-500 font-mono border-t pt-1">
          Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}
          ${accuracyMeters ? `<br>ความแม่นยำ: ±${Math.round(accuracyMeters)} เมตร` : ''}
        </div>
        <div class="mt-2 flex flex-col gap-1.5">
          <button onclick="openCreateStoreAtCoords(${lat}, ${lng}, '${encodedAddr}')" class="w-full bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold py-1.5 px-2.5 rounded-lg transition-all">
            + ปักหมุดร้านตรงตำแหน่งนี้
          </button>
          <div class="grid grid-cols-2 gap-1.5">
            <button onclick="enablePickMyLocationOnMap()" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-semibold py-1 px-2 rounded-lg transition-all">
              📌 ย้ายตำแหน่งเอง
            </button>
            <button onclick="clearSavedMyLocation(); locateMyPosition(false, true);" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[10px] font-semibold py-1 px-2 rounded-lg transition-all">
              📡 จับ GPS ใหม่
            </button>
          </div>
        </div>
      </div>
    `;
    marker.bindPopup(popupHtml, { maxWidth: 270 });
    return marker;
  }

  async function locateMyPosition(silent = false) {
    if (!map) return;
    const btn = document.getElementById('btnLocateMe');
    if (btn && !silent) btn.classList.add('animate-pulse');

    const finishSuccess = async (lat, lng, accuracy, isIp = false, ipLabel = '') => {
      const marker = await renderMyLocationPin(lat, lng, accuracy, isIp, ipLabel);
      if (!silent) {
        map.flyTo([lat, lng], isIp ? 13 : 15, { duration: 1.0 });
        if (marker) setTimeout(() => marker.openPopup(), 450);
        showToast(isIp
          ? `📍 แสดงตำแหน่งโดยประมาณจากเครือข่ายแล้ว (${lat.toFixed(4)}, ${lng.toFixed(4)})`
          : `📍 พบพิกัดปัจจุบันของคุณแล้ว (${lat.toFixed(5)}, ${lng.toFixed(5)})`);
      }
      if (btn) btn.classList.remove('animate-pulse');
    };

    const handleGeoFailure = async (err) => {
      const saved = getSavedMyLocation();
      if (saved) {
        const marker = await renderMyLocationPin(saved.lat, saved.lng, 0, false, '', true);
        if (!silent) {
          map.flyTo([saved.lat, saved.lng], 15, { duration: 1.0 });
          if (marker) setTimeout(() => marker.openPopup(), 650);
          showToast('📌 ใช้ตำแหน่งที่คุณปักหมุดไว้ (GPS/Wi-Fi เครื่องไม่ตอบสนอง)');
        }
        if (btn) btn.classList.remove('animate-pulse');
        return;
      }

      if (btn) btn.classList.remove('animate-pulse');
      if (!silent) {
        if (err && err.code === 1) {
          showToast('⚠️ ถูกปิดสิทธิ์ Location (เปิดใน System Settings → Privacy & Security → Location Services → Chrome) หรือคลิกเลือกตำแหน่งบนแผนที่ได้เลย');
        } else {
          showToast('⚠️ เครื่อง Mac ยังหาพิกัด Wi-Fi ไม่ได้ (ระบบจึงไม่ดึงพิกัด IP กรุงเทพฯ) — คลิกบนแผนที่เพื่อเลือกตำแหน่งจริงของคุณ');
        }
        enablePickMyLocationOnMap();
      }
    };

    if (!navigator.geolocation) {
      await handleGeoFailure({ code: 2, message: 'Geolocation unavailable' });
      return;
    }

    if (!silent) {
      showToast('📡 กำลังค้นหาตำแหน่งพิกัดปัจจุบันของคุณ...');
    }

    if (silent) {
      const saved = getSavedMyLocation();
      if (saved) {
        await renderMyLocationPin(saved.lat, saved.lng, 0, false, '', true);
        if (btn) btn.classList.remove('animate-pulse');
        return;
      }
    }

    navigator.geolocation.getCurrentPosition(
      async (pos) => {
        const { latitude, longitude, accuracy } = pos.coords;
        await finishSuccess(latitude, longitude, accuracy, false, '');
      },
      (err1) => {
        if (err1 && err1.code === 1) {
          handleGeoFailure(err1);
          return;
        }
        // Retry with standard Wi-Fi CoreLocation accuracy (more reliable on macOS desktop)
        navigator.geolocation.getCurrentPosition(
          async (pos) => {
            const { latitude, longitude, accuracy } = pos.coords;
            await finishSuccess(latitude, longitude, accuracy, false, '');
          },
          (err2) => {
            handleGeoFailure(err2 || err1);
          },
          { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
        );
      },
      { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
    );
  }

  function renderStreamTicker() {
    const ticker = document.getElementById('streamTickerList');
    if (!ticker) return;
    const stores = appState.stores || [];
    const onlineStores = stores.filter(s => s.live_status === 'online');
    const offlineStores = stores.filter(s => s.live_status !== 'online');

    const openCountEl = document.getElementById('dashboardLiveOpenCount');
    const closedCountEl = document.getElementById('dashboardLiveClosedCount');
    if (openCountEl) openCountEl.innerText = `${onlineStores.length} ร้าน`;
    if (closedCountEl) closedCountEl.innerText = `${offlineStores.length} ร้าน`;

    const blocks = [];

    // 1. Live transition events captured in real time
    realtimeStatusEvents.slice(0, 6).forEach(ev => {
      const isOpened = ev.liveStatus === 'online' || ev.kind === 'opened';
      const cardTone = isOpened
        ? 'bg-emerald-50/45 border-emerald-200/80 hover:border-emerald-300'
        : ev.kind === 'new'
          ? 'bg-sky-50/50 border-sky-200/80 hover:border-sky-300'
          : 'bg-rose-50/45 border-rose-200/80 hover:border-rose-300';
      const pillHtml = isOpened
        ? `<span class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>เปิดสด</span>`
        : ev.kind === 'new'
          ? `<span class="inline-flex items-center gap-1 bg-sky-100 text-sky-700 text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0">ร้านใหม่</span>`
          : `<span class="inline-flex items-center gap-1 bg-rose-100 text-rose-700 text-[10px] font-bold px-2 py-0.5 rounded-full shrink-0"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>ปิดร้าน</span>`;
      blocks.push(`
        <div onclick="focusPinOnMap(${Number(ev.lat || 13.7563)}, ${Number(ev.lng || 100.5018)})" class="cursor-pointer p-2.5 ${cardTone} rounded-xl border transition-all hover:shadow-sm flex items-start gap-2.5">
          ${ev.image ? `<img src="${escapeHtml(ev.image)}" alt="" onerror="this.style.display='none'" class="w-10 h-10 rounded-xl object-cover border border-white shadow-sm shrink-0">` : ''}
          <div class="min-w-0 flex-1">
            <div class="flex justify-between items-center gap-1.5">
              <p class="font-bold text-xs text-slate-900 truncate">${escapeHtml(ev.storeName)}</p>
              ${pillHtml}
            </div>
            <div class="flex items-center justify-between gap-2 mt-0.5">
              <p class="text-[11px] font-medium ${isOpened ? 'text-emerald-700' : 'text-rose-700'} truncate">${escapeHtml(ev.text)}</p>
              <span class="text-[10px] font-mono text-slate-400 shrink-0">${escapeHtml(formatThaiTime(ev.ts))}</span>
            </div>
            ${ev.address ? `<p class="text-[10px] text-slate-500 mt-0.5 line-clamp-1">📍 ${escapeHtml(ev.address)}</p>` : ''}
          </div>
        </div>
      `);
    });

    // 2. Current stores sorted by most recently updated open/close state from Supabase
    const sortedStores = [...stores].sort((a, b) => {
      const ta = new Date(a.updated_at || a.created_at || 0).getTime() || 0;
      const tb = new Date(b.updated_at || b.created_at || 0).getTime() || 0;
      if (tb !== ta) return tb - ta;
      return (a.live_status === 'online' ? -1 : 1) - (b.live_status === 'online' ? -1 : 1);
    });

    sortedStores.slice(0, 10).forEach(s => {
      const isOnline = s.live_status === 'online';
      const thumb = s.cover_image_url || s.logo_url || '';
      const addrText = s.address || s.province || '';
      const srcBadge = String(s.source || '').startsWith('supabase:') ? 'Supabase' : 'MySQL';
      const statusBadge = isOnline
        ? `<span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-[10px] font-semibold px-2 py-0.5 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>เปิดร้าน</span>`
        : `<span class="inline-flex items-center gap-1 bg-rose-50 text-rose-600 border border-rose-200/80 text-[10px] font-semibold px-2 py-0.5 rounded-full"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>ปิดร้าน</span>`;

      blocks.push(`
        <div onclick="focusPinOnMap(${Number(s.lat || 13.7563)}, ${Number(s.lng || 100.5018)})" class="cursor-pointer p-2.5 bg-white border border-slate-200/80 hover:border-slate-300 rounded-xl transition-all hover:shadow-sm flex items-start gap-2.5">
          ${thumb ? `<img src="${escapeHtml(thumb)}" alt="" onerror="this.style.display='none'" class="w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0">` : `<div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center shrink-0">${escapeHtml(s.category_icon || '🏪')}</div>`}
          <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between gap-1.5">
              <p class="font-bold text-xs text-slate-900 truncate">${escapeHtml(s.name)}</p>
              <span class="shrink-0">${statusBadge}</span>
            </div>
            ${addrText ? `<p class="text-[10px] text-slate-500 mt-0.5 line-clamp-1">📍 ${escapeHtml(addrText)}</p>` : ''}
            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-0.5">
              <span class="truncate">${escapeHtml(s.category_name || '-')} • ${escapeHtml(srcBadge)}</span>
              <span class="font-mono shrink-0">${escapeHtml(formatThaiTime(s.updated_at || s.created_at))}</span>
            </div>
          </div>
        </div>
      `);
    });

    ticker.innerHTML = blocks.length
      ? blocks.join('')
      : `<div class="text-center text-xs text-slate-400 py-10">ไม่พบข้อมูลสถานะร้านค้า</div>`;
  }

  function renderDashboardAnalytics() {
    const stores = appState.stores || [];

    // 1. Category open/closed distribution chart
    const catStats = {};
    stores.forEach(s => {
      const cat = (s.category_name || 'อื่นๆ').trim() || 'อื่นๆ';
      if (!catStats[cat]) catStats[cat] = { online: 0, offline: 0 };
      if (s.live_status === 'online') catStats[cat].online++;
      else catStats[cat].offline++;
    });
    const labels = Object.keys(catStats).sort((a, b) => (catStats[b].online + catStats[b].offline) - (catStats[a].online + catStats[a].offline)).slice(0, 7);
    const openSeries = labels.map(l => catStats[l].online);
    const closedSeries = labels.map(l => catStats[l].offline);

    const canvas = document.getElementById('dashboardCategoryChart');
    if (canvas && window.Chart) {
      if (categoryChartInstance) {
        categoryChartInstance.data.labels = labels;
        categoryChartInstance.data.datasets[0].data = openSeries;
        categoryChartInstance.data.datasets[1].data = closedSeries;
        categoryChartInstance.update('none');
      } else {
        categoryChartInstance = new Chart(canvas.getContext('2d'), {
          type: 'bar',
          data: {
            labels,
            datasets: [
              { label: 'เปิดร้านสด (Online)', data: openSeries, backgroundColor: '#10b981', borderRadius: 6, barPercentage: 0.65 },
              { label: 'ปิดร้าน (Offline)', data: closedSeries, backgroundColor: '#fb7185', borderRadius: 6, barPercentage: 0.65 }
            ]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, color: isDarkMode() ? '#94a3b8' : '#64748b', font: { family: 'Prompt', size: 11 } } } },
            scales: {
              x: { stacked: true, grid: { display: false }, ticks: { color: isDarkMode() ? '#94a3b8' : '#64748b', font: { family: 'Prompt', size: 10 } } },
              y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1, color: isDarkMode() ? '#94a3b8' : '#64748b', font: { family: 'Prompt', size: 10 } }, grid: { color: isDarkMode() ? '#1e293b' : '#f1f5f9' } }
            }
          }
        });
      }
    }

    // 2. Top provinces / regions list
    const provCounts = {};
    stores.forEach(s => {
      const p = (s.province || '').trim() || ((s.address || '').includes('กรุงเทพ') ? 'กรุงเทพมหานคร' : ((s.address || '').includes('ราชบุรี') ? 'ราชบุรี' : 'อื่นๆ'));
      provCounts[p] = (provCounts[p] || 0) + 1;
    });
    const provEntries = Object.entries(provCounts).sort((a, b) => b[1] - a[1]);
    const provBadge = document.getElementById('dashboardProvinceCountBadge');
    if (provBadge) provBadge.innerText = `${provEntries.length} พื้นที่`;
    const provListEl = document.getElementById('dashboardProvinceList');
    if (provListEl) {
      const maxVal = Math.max(1, provEntries[0]?.[1] || 1);
      provListEl.innerHTML = provEntries.slice(0, 6).map(([prov, count]) => {
        const pct = Math.round((count / Math.max(1, stores.length)) * 100);
        const barW = Math.round((count / maxVal) * 100);
        return `
          <div>
            <div class="flex items-center justify-between text-xs mb-1">
              <span class="font-semibold text-slate-700 truncate">${escapeHtml(prov)}</span>
              <span class="text-[11px] text-slate-500 font-mono shrink-0">${count} ร้าน (${pct}%)</span>
            </div>
            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
              <div class="h-full bg-gradient-to-r from-rose-500 to-pink-400 rounded-full" style="width:${barW}%"></div>
            </div>
          </div>
        `;
      }).join('') || `<p class="text-xs text-slate-400 py-6 text-center">ยังไม่มีข้อมูลจังหวัด</p>`;
    }

    // 3. Quick overview widgets (Reports, Reviews, Promotions)
    const qReports = document.getElementById('dashboardQuickReports');
    if (qReports) {
      const openReps = (appState.reports || []).filter(r => r.status === 'open').slice(0, 3);
      qReports.innerHTML = openReps.length
        ? openReps.map(r => `
            <div class="p-2.5 rounded-xl bg-rose-50/70 border border-rose-100 flex items-start justify-between gap-2">
              <div class="min-w-0">
                <p class="font-semibold text-slate-900 truncate">${escapeHtml(r.target_title)}</p>
                <p class="text-[11px] text-rose-700 truncate">${escapeHtml(r.reason)}</p>
              </div>
              <span class="text-[10px] font-bold bg-white text-rose-600 px-2 py-0.5 rounded-md border border-rose-200 shrink-0">${escapeHtml(r.severity || 'open')}</span>
            </div>
          `).join('')
        : `<p class="text-slate-400 py-4 text-center">ไม่มีเรื่องร้องเรียนค้างตรวจสอบ</p>`;
    }

    const qReviews = document.getElementById('dashboardQuickReviews');
    if (qReviews) {
      const revs = (appState.reviews || []).slice(0, 3);
      qReviews.innerHTML = revs.length
        ? revs.map(r => `
            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
              <div class="flex items-center justify-between gap-2">
                <p class="font-semibold text-slate-900 truncate">${escapeHtml(r.store_name)}</p>
                <span class="text-[11px] font-bold text-amber-500 shrink-0">⭐ ${Number(r.rating || 5)}</span>
              </div>
              <p class="text-[11px] text-slate-500 truncate mt-0.5">${escapeHtml(r.comment || '-')}</p>
            </div>
          `).join('')
        : `<p class="text-slate-400 py-4 text-center">ยังไม่มีรีวิวในระบบ</p>`;
    }

    const qPromos = document.getElementById('dashboardQuickPromos');
    if (qPromos) {
      const activePromos = (appState.promotions || []).filter(p => p.status === 'active').slice(0, 3);
      qPromos.innerHTML = activePromos.length
        ? activePromos.map(p => `
            <div class="p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100 flex items-center justify-between gap-2">
              <div class="min-w-0">
                <p class="font-semibold text-slate-900 truncate">${escapeHtml(p.title)}</p>
                <p class="text-[11px] text-slate-500 truncate">${escapeHtml(p.store_name || '')}</p>
              </div>
              <span class="text-[10px] font-bold bg-white text-emerald-700 px-2 py-0.5 rounded-md border border-emerald-200 shrink-0">${escapeHtml(p.tag_label || 'Active')}</span>
            </div>
          `).join('')
        : `<p class="text-slate-400 py-4 text-center">ยังไม่มีโปรโมชั่นที่เปิดใช้งาน</p>`;
    }
  }

  function renderVerificationTable() {
    const tbody = document.getElementById('verificationTableBody');
    if (!tbody) return;
    const filter = document.getElementById('dashboardVerifyFilter')?.value || 'all';

    let rows = (appState.stores || []).filter(s => {
      if (filter === 'online' && s.live_status !== 'online') return false;
      else if (filter === 'offline' && s.live_status === 'online') return false;
      else if ((filter === 'pending' || filter === 'verified' || filter === 'rejected') && s.verified_status !== filter) return false;
      if (globalSearchTerm) {
        const hay = `${s.name} ${s.category_name} ${s.owner_name} ${s.phone} ${s.address || ''}`.toLowerCase();
        if (!hay.includes(globalSearchTerm)) return false;
      }
      return true;
    });

    if (rows.length === 0) {
      tbody.innerHTML = `<tr><td colspan="8" class="py-8 text-center text-slate-400">ไม่พบข้อมูลร้านค้าตามเงื่อนไขที่เลือก</td></tr>`;
      return;
    }

    tbody.innerHTML = rows.map(s => {
      const isOnline = s.live_status === 'online';
      let badge = `<span class="bg-amber-100 text-amber-700 px-2.5 py-1 rounded-full text-[10px] font-bold border border-amber-200">⏳ รออนุมัติ</span>`;
      if (s.verified_status === 'verified') {
        badge = `<span class="bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-full text-[10px] font-bold border border-emerald-200 inline-flex items-center space-x-1"><span>🟢 Verified</span></span>`;
      } else if (s.verified_status === 'rejected') {
        badge = `<span class="bg-rose-100 text-rose-700 px-2.5 py-1 rounded-full text-[10px] font-bold border border-rose-200">🛑 ปฏิเสธ</span>`;
      }

      const actions = s.verified_status === 'pending'
        ? `<button onclick="approveShop('${escapeHtml(s.id)}', '${escapeHtml(s.name)}')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 rounded-lg font-semibold text-xs shadow-sm transition-all">อนุมัติ</button>
           <button onclick="openEditStoreModal('${escapeHtml(s.id)}')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1.5 rounded-lg font-medium text-xs transition-all">แก้ไข</button>
           <button onclick="rejectShop('${escapeHtml(s.id)}')" class="bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 px-2.5 py-1.5 rounded-lg font-medium text-xs border border-slate-200 transition-all">ปฏิเสธ</button>`
        : `<button onclick="openEditStoreModal('${escapeHtml(s.id)}')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1.5 rounded-lg font-semibold text-xs transition-all">แก้ไข</button>
           <button onclick="inspectStore('${escapeHtml(s.id)}')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1.5 rounded-lg font-semibold text-xs border border-slate-200 transition-all">รายละเอียด</button>`;

      const thumbUrl = s.cover_image_url || s.logo_url || '';
      const thumbHtml = thumbUrl
        ? `<img src="${escapeHtml(thumbUrl)}" alt="${escapeHtml(s.name)}" onerror="this.outerHTML='<span class=\\'text-base\\'>${escapeHtml(s.category_icon || '🏪')}</span>'" class="w-full h-full object-cover">`
        : `${escapeHtml(s.category_icon || '🏪')}`;

      return `
        <tr class="hover:bg-slate-50/80 transition-all">
          <td class="py-3 px-4 text-center">
            <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-base overflow-hidden border border-emerald-200 mx-auto">
              ${thumbHtml}
            </div>
          </td>
          <td class="py-3 px-4">
            <p class="font-bold text-slate-900">${escapeHtml(s.name)}</p>
            ${(s.address || s.province) ? `<p class="text-[11px] text-slate-600 mt-0.5 line-clamp-1">📍 ${escapeHtml(s.address || s.province)}</p>` : ''}
            <p class="text-[11px] text-slate-400 line-clamp-1">${escapeHtml(s.description || '')}</p>
          </td>
          <td class="py-3 px-4">
            <span class="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg text-[11px] font-medium">${escapeHtml(s.category_name)}</span>
          </td>
          <td class="py-3 px-4">
            <p class="font-semibold text-slate-800">${escapeHtml(s.owner_name)}</p>
            <p class="text-[11px] text-slate-500">📞 ${escapeHtml(s.phone || '-')}</p>
          </td>
          <td class="py-3 px-4 font-mono text-[11px] text-slate-600">
            <button onclick="focusPinOnMap(${Number(s.lat)}, ${Number(s.lng)})" class="hover:text-emerald-600 underline decoration-dotted">
              📍 ${Number(s.lat).toFixed(4)}, ${Number(s.lng).toFixed(4)}
            </button>
          </td>
          <td class="py-3 px-4 text-center whitespace-nowrap">
            <div class="inline-flex rounded-xl bg-slate-100 p-0.5 border border-slate-200">
              <button onclick="setStoreLive('${escapeHtml(s.id)}', 'online')" class="px-2 py-1 rounded-lg text-[10px] font-bold transition-all ${isOnline ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-emerald-700'}">เปิด</button>
              <button onclick="setStoreLive('${escapeHtml(s.id)}', 'offline')" class="px-2 py-1 rounded-lg text-[10px] font-bold transition-all ${!isOnline ? 'bg-rose-500 text-white shadow-sm' : 'text-slate-600 hover:text-rose-600'}">ปิด</button>
            </div>
          </td>
          <td class="py-3 px-4 text-center">${badge}</td>
          <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">${actions}</td>
        </tr>
      `;
    }).join('');
  }

  function setUserFilter(filter, btn) {
    currentUserFilter = filter;
    document.querySelectorAll('.user-filter-btn').forEach(b => {
      b.className = 'user-filter-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl';
    });
    if (btn) btn.className = 'user-filter-btn bg-emerald-600 text-white text-xs font-semibold px-3 py-1.5 rounded-xl';
    renderUsersTable();
  }

  function renderUsersTable() {
    const tbody = document.getElementById('usersTableBody');
    if (!tbody) return;
    const localSearch = (document.getElementById('userSearchInput')?.value || '').trim().toLowerCase();
    const term = localSearch || globalSearchTerm;

    const users = (appState.users || []).filter(u => {
      if (currentUserFilter === 'member' && u.role !== 'member') return false;
      if (currentUserFilter === 'vendor' && u.role !== 'vendor') return false;
      if (currentUserFilter === 'suspended' && u.status !== 'suspended') return false;
      if (term) {
        const hay = `${u.full_name} ${u.email} ${u.phone} ${u.user_code}`.toLowerCase();
        if (!hay.includes(term)) return false;
      }
      return true;
    });

    if (users.length === 0) {
      tbody.innerHTML = `<tr><td colspan="6" class="py-8 text-center text-slate-400">ไม่พบผู้ใช้งานที่ตรงกับเงื่อนไข</td></tr>`;
      return;
    }

    tbody.innerHTML = users.map(u => {
      const roleBadge = u.role === 'vendor'
        ? `<span class="bg-purple-100 text-purple-700 px-2.5 py-0.5 rounded-full text-[10px] font-bold">เจ้าของร้าน (Vendor)</span>`
        : u.role === 'admin'
          ? `<span class="bg-amber-100 text-amber-700 px-2.5 py-0.5 rounded-full text-[10px] font-bold">ผู้ดูแล (Admin)</span>`
          : `<span class="bg-blue-100 text-blue-700 px-2.5 py-0.5 rounded-full text-[10px] font-bold">สมาชิกทั่วไป (Member)</span>`;

      const statusBadge = u.status === 'active'
        ? `<span class="bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full text-[10px] font-bold">🟢 ใช้งานปกติ</span>`
        : `<span class="bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full text-[10px] font-bold">⛔ ถูกระงับ</span>`;

      const toggleBtnLabel = u.status === 'active' ? 'ระงับ' : 'ปลดระงับ';
      const toggleBtnClass = u.status === 'active'
        ? 'bg-rose-50 hover:bg-rose-100 text-rose-600'
        : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700';

      return `
        <tr class="hover:bg-slate-50">
          <td class="py-3 px-4 flex items-center space-x-3">
            <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center shrink-0">
              ${escapeHtml(u.avatar_initials || 'US')}
            </div>
            <div>
              <p class="font-bold text-slate-900">${escapeHtml(u.full_name)}</p>
              <p class="text-[10px] text-slate-400">ID: ${escapeHtml(u.user_code)}</p>
            </div>
          </td>
          <td class="py-3 px-4">
            <p class="text-slate-800">${escapeHtml(u.email || '-')}</p>
            <p class="text-[11px] text-slate-500">📞 ${escapeHtml(u.phone || '-')}</p>
          </td>
          <td class="py-3 px-4">${roleBadge}</td>
          <td class="py-3 px-4 text-slate-500">${escapeHtml(formatThaiDateTime(u.created_at))}</td>
          <td class="py-3 px-4 text-center">${statusBadge}</td>
          <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">
            <button onclick="inspectUser('${escapeHtml(u.id)}')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 rounded-lg">ดูข้อมูล</button>
            <button onclick="toggleUserStatus('${escapeHtml(u.id)}')" class="${toggleBtnClass} px-2.5 py-1 rounded-lg">${toggleBtnLabel}</button>
          </td>
        </tr>
      `;
    }).join('');
  }

  function formatStoreSourceBadge(source, syncedToMySql, mysqlId) {
    let base = `<span class="bg-slate-100 text-slate-600 text-[10px] font-medium px-2 py-0.5 rounded-md">Local</span>`;
    if (source === 'supabase:shop_owner') base = `<span class="bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold px-2 py-0.5 rounded-md">☁️ Supabase • shop_owner</span>`;
    else if (source === 'supabase:vendor') base = `<span class="bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-semibold px-2 py-0.5 rounded-md">☁️ Supabase • vendor</span>`;
    else if (source === 'supabase:location') base = `<span class="bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-semibold px-2 py-0.5 rounded-md">☁️ Supabase • location</span>`;
    else if (source === 'mysql:gogo_stores') base = `<span class="bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-semibold px-2 py-0.5 rounded-md">🗄️ MySQL Local</span>`;
    else if (source) base = `<span class="bg-slate-100 text-slate-600 text-[10px] font-medium px-2 py-0.5 rounded-md">${escapeHtml(source)}</span>`;

    if (syncedToMySql && source && source.startsWith('supabase:')) {
      base += ` <span title="ซิงก์เข้า MySQL gogo_stores แล้ว (ID: ${escapeHtml(mysqlId)})" class="bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-semibold px-1.5 py-0.5 rounded-md">🗄️ Synced</span>`;
    }
    return base;
  }

  function populateStoreCategoryFilter() {
    const cats = Array.from(new Set((appState.stores || []).map(s => (s.category_name || '').trim()).filter(Boolean))).sort();
    const sel = document.getElementById('storeCategoryFilter');
    if (sel) {
      const prev = sel.value || 'all';
      sel.innerHTML = `<option value="all">🏷️ หมวดหมู่: ทั้งหมด (${cats.length})</option>` +
        cats.map(c => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join('');
      if (cats.includes(prev)) sel.value = prev;
    }
    const mapSel = document.getElementById('mapCategoryFilter');
    if (mapSel) {
      const prevMap = mapSel.value || 'all';
      mapSel.innerHTML = `<option value="all">ทุกหมวดหมู่</option>` +
        cats.map(c => `<option value="${escapeHtml(c)}">${escapeHtml(c)}</option>`).join('');
      if (cats.includes(prevMap)) mapSel.value = prevMap;
    }
  }

  function setStoreStatusFilter(status, btn) {
    currentStoreStatusFilter = status;
    document.querySelectorAll('.store-status-btn').forEach(b => {
      b.className = 'store-status-btn bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium px-3 py-1.5 rounded-xl transition-all';
    });
    if (btn) btn.className = 'store-status-btn bg-emerald-600 text-white text-xs font-semibold px-3 py-1.5 rounded-xl transition-all shadow-sm';
    renderStoresList();
  }

  function setStoreViewMode(mode) {
    currentStoreViewMode = mode;
    const cardsBtn = document.getElementById('storeViewCardsBtn');
    const tableBtn = document.getElementById('storeViewTableBtn');
    if (cardsBtn && tableBtn) {
      if (mode === 'cards') {
        cardsBtn.className = 'px-2.5 py-1 rounded-lg text-xs font-semibold bg-white text-slate-900 shadow-sm transition-all';
        tableBtn.className = 'px-2.5 py-1 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 transition-all';
      } else {
        tableBtn.className = 'px-2.5 py-1 rounded-lg text-xs font-semibold bg-white text-slate-900 shadow-sm transition-all';
        cardsBtn.className = 'px-2.5 py-1 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 transition-all';
      }
    }
    renderStoresList();
  }

  function renderStoresList() {
    const container = document.getElementById('storesListContainer');
    if (!container) return;

    const localSearch = (document.getElementById('storeSearchInput')?.value || '').trim().toLowerCase();
    const searchTerm = localSearch || globalSearchTerm;
    const sourceFilter = document.getElementById('storeSourceFilter')?.value || 'all';
    const catFilter = document.getElementById('storeCategoryFilter')?.value || 'all';

    const stores = (appState.stores || []).filter(s => {
      if (currentStoreStatusFilter === 'pending' && s.verified_status !== 'pending') return false;
      if (currentStoreStatusFilter === 'verified' && s.verified_status !== 'verified') return false;
      if (currentStoreStatusFilter === 'rejected' && s.verified_status !== 'rejected') return false;
      if (currentStoreStatusFilter === 'online' && s.live_status !== 'online') return false;
      if (currentStoreStatusFilter === 'offline' && s.live_status === 'online') return false;
      if (sourceFilter !== 'all' && (s.source || '') !== sourceFilter) return false;
      if (catFilter !== 'all' && (s.category_name || '') !== catFilter) return false;
      if (searchTerm) {
        const hay = `${s.name} ${s.category_name} ${s.owner_name} ${s.phone} ${s.description || ''} ${s.address || ''}`.toLowerCase();
        if (!hay.includes(searchTerm)) return false;
      }
      return true;
    });

    const countBadge = document.getElementById('storesFilteredCountBadge');
    if (countBadge) countBadge.innerText = `แสดง ${stores.length} รายการ`;

    if (stores.length === 0) {
      container.innerHTML = `
        <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center shadow-sm">
          <div class="text-4xl mb-2">🏪</div>
          <p class="text-sm font-bold text-slate-700">ไม่พบร้านค้าที่ตรงกับตัวกรอง</p>
          <p class="text-xs text-slate-400 mt-1">ลองเปลี่ยนคำค้นหาหรือเลือกตัวกรองแหล่งข้อมูลใหม่</p>
        </div>
      `;
      return;
    }

    if (currentStoreViewMode === 'table') {
      container.innerHTML = `
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden overflow-x-auto">
          <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-200 uppercase">
              <tr>
                <th class="py-3.5 px-4">ร้านค้า / แหล่งข้อมูล</th>
                <th class="py-3.5 px-4">หมวดหมู่</th>
                <th class="py-3.5 px-4">เจ้าของ / ติดต่อ</th>
                <th class="py-3.5 px-4">พิกัด GPS</th>
                <th class="py-3.5 px-4 text-center">สตรีมสด</th>
                <th class="py-3.5 px-4 text-center">Verified</th>
                <th class="py-3.5 px-4 text-right">การจัดการ</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              ${stores.map(s => {
                const isOnline = s.live_status === 'online';
                const verifiedBadge = s.verified_status === 'verified'
                  ? `<span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full">🟢 Verified</span>`
                  : s.verified_status === 'rejected'
                    ? `<span class="bg-rose-100 text-rose-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full">🛑 Rejected</span>`
                    : `<span class="bg-amber-100 text-amber-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full">⏳ Pending</span>`;
                return `
                  <tr class="hover:bg-slate-50/80 transition-all">
                    <td class="py-3 px-4">
                      <div class="flex items-center space-x-3">
                        ${(s.cover_image_url || s.logo_url) ? `<img src="${escapeHtml(s.cover_image_url || s.logo_url)}" alt="" onerror="this.style.display='none'" class="w-10 h-10 rounded-xl object-cover border border-slate-200 shrink-0">` : `<div class="w-10 h-10 rounded-xl bg-teal-100 text-teal-700 flex items-center justify-center font-bold text-lg shrink-0">${escapeHtml(s.category_icon || '🏪')}</div>`}
                        <div class="min-w-0">
                          <p class="font-bold text-slate-900 truncate max-w-[220px]">${escapeHtml(s.name)}</p>
                          <div class="mt-0.5">${formatStoreSourceBadge(s.source, s.synced_to_mysql, s.mysql_id)}</div>
                        </div>
                      </div>
                    </td>
                    <td class="py-3 px-4"><span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded-lg text-[11px] font-medium">${escapeHtml(s.category_name)}</span></td>
                    <td class="py-3 px-4">
                      <p class="font-semibold text-slate-800">${escapeHtml(s.owner_name || '-')}</p>
                      <p class="text-[11px] text-slate-500">📞 ${escapeHtml(s.phone || '-')}</p>
                    </td>
                    <td class="py-3 px-4 font-mono text-[11px]">
                      <button onclick="focusPinOnMap(${Number(s.lat)}, ${Number(s.lng)})" class="text-emerald-600 hover:underline">📍 ${Number(s.lat).toFixed(4)}, ${Number(s.lng).toFixed(4)}</button>
                    </td>
                    <td class="py-3 px-4 text-center whitespace-nowrap">
                      <div class="inline-flex rounded-xl bg-slate-100 p-0.5 border border-slate-200">
                        <button onclick="setStoreLive('${escapeHtml(s.id)}', 'online')" class="px-2 py-1 rounded-lg text-[10px] font-bold transition-all ${isOnline ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-emerald-700'}">🟢 เปิดร้าน</button>
                        <button onclick="setStoreLive('${escapeHtml(s.id)}', 'offline')" class="px-2 py-1 rounded-lg text-[10px] font-bold transition-all ${!isOnline ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:text-rose-700'}">🔴 ปิดร้าน</button>
                      </div>
                    </td>
                    <td class="py-3 px-4 text-center">${verifiedBadge}</td>
                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                      ${s.verified_status !== 'verified' ? `<button onclick="approveShop('${escapeHtml(s.id)}', '${escapeHtml(s.name)}')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 rounded-lg font-semibold">อนุมัติ</button>` : ''}
                      <button onclick="openEditStoreModal('${escapeHtml(s.id)}')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 rounded-lg font-semibold">แก้ไข</button>
                      <button onclick="inspectStore('${escapeHtml(s.id)}')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 rounded-lg">ดู</button>
                      <button onclick="deleteStoreConfirm('${escapeHtml(s.id)}', '${escapeHtml(s.name)}')" class="bg-rose-50 hover:bg-rose-100 text-rose-600 px-2.5 py-1 rounded-lg">ลบ</button>
                    </td>
                  </tr>
                `;
              }).join('')}
            </tbody>
          </table>
        </div>
      `;
      return;
    }

    // Cards Grid View
    container.innerHTML = `
      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        ${stores.map(s => {
          const isOnline = s.live_status === 'online';
          const verifiedBadge = s.verified_status === 'verified'
            ? `<span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full border border-emerald-200">🟢 Verified</span>`
            : s.verified_status === 'rejected'
              ? `<span class="bg-rose-100 text-rose-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full border border-rose-200">🛑 Rejected</span>`
              : `<span class="bg-amber-100 text-amber-700 text-[10px] font-bold px-2.5 py-0.5 rounded-full border border-amber-200">⏳ Pending</span>`;

          const coverHtml = s.cover_image_url || s.logo_url
            ? `<img src="${escapeHtml(s.cover_image_url || s.logo_url)}" alt="" onerror="this.parentElement.innerHTML='<div class=\\'w-full h-full flex items-center justify-center text-3xl bg-gradient-to-br from-emerald-50 to-teal-100\\'>${escapeHtml(s.category_icon || '🏪')}</div>'" class="w-full h-full object-cover">`
            : `<div class="w-full h-full flex items-center justify-center text-3xl bg-gradient-to-br from-emerald-50 to-teal-100">${escapeHtml(s.category_icon || '🏪')}</div>`;

          return `
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md transition-all overflow-hidden flex flex-col">
              <!-- Card Top Banner / Header -->
              <div class="h-36 w-full relative bg-slate-100 overflow-hidden group">
                ${coverHtml}
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-slate-950/10 to-transparent"></div>
                <div class="absolute top-2.5 left-2.5 flex items-center gap-1.5">
                  ${formatStoreSourceBadge(s.source, s.synced_to_mysql, s.mysql_id)}
                </div>
                <div class="absolute top-2.5 right-2.5">
                  ${verifiedBadge}
                </div>
                <div class="absolute bottom-2.5 left-3 right-3 flex items-center justify-between gap-2 text-white">
                  <span class="text-[11px] font-semibold bg-slate-900/65 backdrop-blur px-2 py-0.5 rounded-lg truncate">${escapeHtml(s.category_icon || '🏪')} ${escapeHtml(s.category_name)}</span>
                  <div class="flex items-center gap-1.5 shrink-0">
                    <button onclick="triggerQuickStoreUpload('${escapeHtml(s.id)}')" title="อัปโหลดรูปปกร้านนี้" class="text-[10px] font-semibold bg-white/90 hover:bg-white text-slate-800 px-2 py-0.5 rounded-lg shadow transition-all">📷 อัปโหลด</button>
                    <span class="text-[11px] font-bold bg-slate-900/65 backdrop-blur px-2 py-0.5 rounded-lg">⭐ ${Number(s.rating || 4.8).toFixed(1)}</span>
                  </div>
                </div>
              </div>

              <!-- Card Body -->
              <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                <div>
                  <div class="flex items-start justify-between gap-2">
                    <h4 class="font-bold text-sm text-slate-900 leading-snug line-clamp-1">${escapeHtml(s.name)}</h4>
                    <button onclick="toggleStoreLive('${escapeHtml(s.id)}')" title="คลิกเพื่อสลับสถานะสตรีมสด" class="shrink-0 inline-flex items-center space-x-1 px-2 py-0.5 rounded-full text-[10px] font-bold border transition-all ${isOnline ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'}">
                      <span class="w-1.5 h-1.5 rounded-full ${isOnline ? 'bg-emerald-500 pulse-green' : 'bg-slate-400'}"></span>
                      <span>${isOnline ? 'สด' : 'ปิด'}</span>
                    </button>
                  </div>
                  <p class="text-[11px] text-slate-500 mt-1 line-clamp-2">${escapeHtml(s.description || 'ไม่มีคำอธิบายเพิ่มเติม')}</p>

                  <div class="mt-3 pt-2.5 border-t border-slate-100 space-y-1 text-[11px] text-slate-600">
                    ${(s.address || s.province) ? `<p class="text-[11px] text-slate-600 line-clamp-1">🏠 ${escapeHtml(s.address || s.province)}</p>` : ''}
                    <div class="flex items-center justify-between">
                      <span class="truncate">👤 ${escapeHtml(s.owner_name || '-')}</span>
                      <span class="font-medium shrink-0">📞 ${escapeHtml(s.phone || '-')}</span>
                    </div>
                    <div class="flex items-center justify-between text-slate-500">
                      <button onclick="focusPinOnMap(${Number(s.lat)}, ${Number(s.lng)})" class="font-mono text-emerald-600 hover:underline">
                        📍 ${Number(s.lat).toFixed(4)}, ${Number(s.lng).toFixed(4)}
                      </button>
                      ${s.promo_text ? `<span class="bg-amber-50 text-amber-700 px-1.5 py-0.5 rounded text-[10px] font-semibold">${escapeHtml(s.promo_text)}</span>` : ''}
                    </div>
                  </div>
                </div>

                <!-- Open / Close Store Switch Bar -->
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100">
                  <button onclick="setStoreLive('${escapeHtml(s.id)}', 'online')" class="py-1.5 px-2.5 rounded-xl text-[11px] font-bold flex items-center justify-center space-x-1 border transition-all ${isOnline ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-emerald-50/60 hover:bg-emerald-100 text-emerald-700 border-emerald-200'}">
                    <span>🟢</span> <span>เปิดร้าน</span>
                  </button>
                  <button onclick="setStoreLive('${escapeHtml(s.id)}', 'offline')" class="py-1.5 px-2.5 rounded-xl text-[11px] font-bold flex items-center justify-center space-x-1 border transition-all ${!isOnline ? 'bg-rose-600 text-white border-rose-600 shadow-sm' : 'bg-rose-50/60 hover:bg-rose-100 text-rose-700 border-rose-200'}">
                    <span>🔴</span> <span>ปิดร้าน</span>
                  </button>
                </div>

                <!-- Card Actions -->
                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-1.5">
                  <div class="flex items-center gap-1.5">
                    ${s.verified_status !== 'verified'
                      ? `<button onclick="approveShop('${escapeHtml(s.id)}', '${escapeHtml(s.name)}')" class="bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 rounded-lg text-[11px] font-semibold shadow-sm transition-all">✓ อนุมัติ</button>`
                      : `<button onclick="rejectShop('${escapeHtml(s.id)}')" class="bg-amber-50 hover:bg-amber-100 text-amber-700 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition-all">ถอน Verified</button>`}
                    <button onclick="openEditStoreModal('${escapeHtml(s.id)}')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1.5 rounded-lg text-[11px] font-semibold transition-all">✏️ แก้ไข</button>
                  </div>
                  <div class="flex items-center gap-1">
                    <button onclick="inspectStore('${escapeHtml(s.id)}')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1.5 rounded-lg text-[11px] font-medium transition-all">รายละเอียด</button>
                    <button onclick="deleteStoreConfirm('${escapeHtml(s.id)}', '${escapeHtml(s.name)}')" title="ลบร้านค้า" class="bg-rose-50 hover:bg-rose-100 text-rose-600 px-2 py-1.5 rounded-lg text-[11px] font-medium transition-all">🗑️</button>
                  </div>
                </div>
              </div>
            </div>
          `;
        }).join('')}
      </div>
    `;
  }

  function renderPinAds() {
    const grid = document.getElementById('pinAdsGrid');
    if (!grid) return;
    const pins = appState.pin_ads || [];
    grid.innerHTML = pins.map(p => {
      const badgeCls = p.badge_color === 'blue' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800';
      return `
        <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
          <div class="flex items-center justify-between">
            <span class="${badgeCls} text-[10px] font-bold px-2 py-0.5 rounded">${escapeHtml(p.status === 'active' ? 'Active' : 'Paused')}</span>
            <span class="text-xs text-slate-400">หมดอายุ ${escapeHtml(p.expires_at || '-')}</span>
          </div>
          <h4 class="font-bold text-slate-900 mt-2">${escapeHtml(p.title)}</h4>
          <p class="text-xs text-slate-500 mt-1">พิกัด ${Number(p.lat).toFixed(4)}, ${Number(p.lng).toFixed(4)} (${escapeHtml(p.radius_note || '')})</p>
          <div class="mt-3 flex items-center justify-between text-xs text-slate-600">
            <span>ยอดการมองเห็น: ${Number(p.impressions || 0).toLocaleString()} ครั้ง</span>
            <button onclick="focusPinOnMap(${Number(p.lat)}, ${Number(p.lng)})" class="text-emerald-600 font-bold hover:underline">ดูบนแผนที่</button>
          </div>
        </div>
      `;
    }).join('');
  }

  function renderCategories() {
    const grid = document.getElementById('categoriesGrid');
    if (!grid) return;
    grid.innerHTML = (appState.categories || []).map(c => `
      <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex items-center space-x-4">
        <div class="w-12 h-12 rounded-xl ${escapeHtml(c.color_class || 'bg-emerald-100 text-emerald-600')} flex items-center justify-center text-2xl shrink-0">${escapeHtml(c.icon || '🏷️')}</div>
        <div>
          <h3 class="font-bold text-slate-900 text-sm">${escapeHtml(c.name)}</h3>
          <p class="text-xs text-slate-500 mt-0.5">${Number(c.store_count || 0).toLocaleString()} รายการในระบบ</p>
        </div>
      </div>
    `).join('');
  }

  function renderReviews() {
    const list = document.getElementById('reviewsListContainer');
    if (!list) return;
    const reviews = appState.reviews || [];
    const avg = reviews.length ? (reviews.reduce((s, r) => s + Number(r.rating || 5), 0) / reviews.length).toFixed(1) : '5.0';
    const avgEl = document.getElementById('reviewsAvgScore');
    if (avgEl) avgEl.innerText = avg;
    const cntEl = document.getElementById('reviewsTotalCount');
    if (cntEl) cntEl.innerText = `${reviews.length} รีวิวในระบบ`;

    list.innerHTML = reviews.map(r => `
      <div class="p-3 bg-slate-50 rounded-xl border border-slate-200 ${r.status === 'hidden' ? 'opacity-50' : ''}">
        <div class="flex justify-between items-start gap-2">
          <span class="font-bold text-xs text-slate-800">${escapeHtml(r.store_name)} (รีวิวโดย ${escapeHtml(r.reviewer_name)})</span>
          <span class="text-amber-500 text-xs shrink-0">${'⭐'.repeat(Math.max(1, Math.min(5, Number(r.rating || 5))))} ${Number(r.rating || 5).toFixed(1)}</span>
        </div>
        <p class="text-xs text-slate-600 mt-1">"${escapeHtml(r.comment)}"</p>
        <div class="mt-2 flex items-center justify-between">
          <span class="text-[10px] text-slate-400">${escapeHtml(formatThaiDateTime(r.created_at))}</span>
          <button onclick="toggleReviewStatus('${escapeHtml(r.id)}')" class="text-[11px] font-semibold ${r.status === 'hidden' ? 'text-emerald-600' : 'text-rose-600'} hover:underline">
            ${r.status === 'hidden' ? 'แสดงรีวิว' : 'ซ่อนข้อความ'}
          </button>
        </div>
      </div>
    `).join('');
  }

  function renderPromotions() {
    const container = document.getElementById('promotionsListContainer');
    if (!container) return;
    const promos = appState.promotions || [];
    container.innerHTML = promos.map(p => {
      const isActive = p.status === 'active';
      return `
        <div class="p-4 ${isActive ? 'bg-emerald-50 border-emerald-200' : 'bg-slate-50 border-slate-200'} rounded-xl border flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
          <div>
            <div class="flex items-center space-x-2">
              <span class="${isActive ? 'bg-emerald-600' : 'bg-slate-500'} text-white text-[10px] font-bold px-2 py-0.5 rounded">CODE: ${escapeHtml(p.code)}</span>
              <span class="text-[10px] font-semibold text-slate-500">${isActive ? '● เปิดใช้งาน' : '○ หยุดชั่วคราว'}</span>
            </div>
            <h3 class="font-bold text-slate-900 mt-1 text-sm">${escapeHtml(p.title)}</h3>
            <p class="text-xs text-slate-500 mt-0.5">ใช้งานแล้ว ${Number(p.used_count || 0).toLocaleString()} / ${Number(p.max_quota || 0).toLocaleString()} สิทธิ์</p>
          </div>
          <button onclick="togglePromotion('${escapeHtml(p.id)}')" class="${isActive ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-slate-200 hover:bg-slate-300 text-slate-800'} text-xs font-semibold px-3 py-1.5 rounded-lg transition-all">
            ${isActive ? 'พักแคมเปญ' : 'เปิดใช้งาน'}
          </button>
        </div>
      `;
    }).join('');
  }

  function renderReports() {
    const tbody = document.getElementById('reportsTableBody');
    if (!tbody) return;
    const reports = appState.reports || [];
    const openCount = reports.filter(r => r.status === 'open').length;
    const urgentText = document.getElementById('reportsUrgentText');
    if (urgentText) {
      urgentText.innerText = openCount > 0
        ? `พบ ${openCount} เคสหมุดหลอกที่ต้องการการตรวจสอบด่วน`
        : 'ไม่มีเคสหมุดหลอกค้างตรวจสอบในขณะนี้';
    }

    tbody.innerHTML = reports.map(r => {
      const isOpen = r.status === 'open';
      const actionHtml = isOpen
        ? `<button onclick="resolveReport('${escapeHtml(r.id)}', 'remove')" class="bg-rose-600 hover:bg-rose-700 text-white px-3 py-1 rounded-lg font-bold">ลบหมุดทันที</button>
           <button onclick="resolveReport('${escapeHtml(r.id)}', 'dismiss')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-2.5 py-1 rounded-lg">ยกคำร้อง</button>`
        : `<span class="text-[11px] font-semibold ${r.status === 'removed' ? 'text-rose-600' : 'text-slate-400'}">${r.status === 'removed' ? '🗑️ ลบหมุดแล้ว' : '✓ ปิดเคสแล้ว'}</span>`;

      return `
        <tr class="hover:bg-slate-50">
          <td class="py-3 px-4 font-bold text-slate-900">${escapeHtml(r.target_title)}</td>
          <td class="py-3 px-4 text-slate-600">${escapeHtml(r.reporter_name)}</td>
          <td class="py-3 px-4 text-slate-600">${escapeHtml(r.reason)}</td>
          <td class="py-3 px-4 text-center">
            <span class="bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full text-[10px] font-bold">🔥 ${r.severity === 'high' ? 'ด่วนมาก (High)' : escapeHtml(r.severity)}</span>
          </td>
          <td class="py-3 px-4 text-right space-x-1 whitespace-nowrap">${actionHtml}</td>
        </tr>
      `;
    }).join('');
  }

  function renderAuditLogs() {
    const tbody = document.getElementById('auditLogsTableBody');
    if (!tbody) return;
    tbody.innerHTML = (appState.audit_logs || []).map(log => `
      <tr class="hover:bg-slate-50 font-mono">
        <td class="py-3 px-4 text-slate-500 whitespace-nowrap">${escapeHtml(formatThaiDateTime(log.created_at))}</td>
        <td class="py-3 px-4 font-bold text-slate-800">${escapeHtml(log.actor)}</td>
        <td class="py-3 px-4 text-slate-700 font-sans">${escapeHtml(log.action)}</td>
        <td class="py-3 px-4 text-slate-500">${escapeHtml(log.ip_address || '127.0.0.1')}</td>
        <td class="py-3 px-4 text-center"><span class="bg-emerald-100 text-emerald-700 font-bold px-2 py-0.5 rounded text-[10px]">${escapeHtml(log.result || 'SUCCESS')}</span></td>
      </tr>
    `).join('');
  }

  // Action handlers
  async function approveShop(id, shopName) {
    const res = await apiCall('approve_store', { id });
    if (res) showToast(`✅ อนุมัติตรา Verified ให้ร้าน "${shopName}" เรียบร้อยแล้ว`);
  }

  async function rejectShop(id) {
    const res = await apiCall('reject_store', { id });
    if (res) showToast('🛑 ปฏิเสธคำขอเรียบร้อยแล้ว');
  }

  async function toggleStoreLive(id) {
    const res = await apiCall('toggle_store_live', { id });
    if (res) showToast(`📡 สลับสถานะสตรีมสด "${res.result.store_name}" -> ${res.result.live_status}`);
  }

  async function setStoreLive(id, liveStatus) {
    const res = await apiCall('set_store_live', { id, live_status: liveStatus });
    if (res) {
      const label = liveStatus === 'online' ? '🟢 เปิดร้าน' : '🔴 ปิดร้าน';
      showToast(`${label} "${res.result.store_name}" เรียบร้อยแล้ว`);
    }
  }

  async function toggleUserStatus(id) {
    const res = await apiCall('toggle_user_status', { id });
    if (res) {
      const msg = res.result.status === 'suspended' ? '⛔ ระงับบัญชีผู้ใช้ชั่วคราวแล้ว' : '✅ ปลดระงับบัญชีผู้ใช้แล้ว';
      showToast(msg);
    }
  }

  async function togglePromotion(id) {
    const res = await apiCall('toggle_promotion', { id });
    if (res) showToast('📢 อัปเดตสถานะโปรโมชั่นเรียบร้อย');
  }

  async function resolveReport(id, resolution) {
    const res = await apiCall('resolve_report', { id, resolution });
    if (res) showToast(resolution === 'remove' ? '🚨 ลบหมุดพิกัดเรียบร้อยแล้ว' : '✓ ปิดคำร้องเรียนเรียบร้อย');
  }

  async function toggleReviewStatus(id) {
    const res = await apiCall('toggle_review_status', { id });
    if (res) showToast('⭐ อัปเดตสถานะรีวิวเรียบร้อย');
  }

  let quickUploadTargetStoreId = '';

  function updateImagePreview(inputId, previewId) {
    const inputEl = document.getElementById(inputId);
    const imgEl = document.getElementById(previewId);
    if (!inputEl || !imgEl) return;
    const val = (inputEl.value || '').trim();
    if (val) {
      imgEl.src = val;
      imgEl.classList.remove('hidden');
    } else {
      imgEl.src = '';
      imgEl.classList.add('hidden');
    }
  }

  async function uploadStoreImageFile(file, storeId = '') {
    const fd = new FormData();
    fd.append('action', 'upload_store_image');
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('image', file);
    if (storeId) fd.append('store_id', storeId);

    const resp = await fetch(API_URL, {
      method: 'POST',
      headers: { 'X-CSRF-Token': CSRF_TOKEN },
      body: fd
    });
    if (resp.status === 401) {
      window.location.href = <?= json_encode(gogo_url('login')) ?>;
      return null;
    }
    const json = await resp.json();
    if (!json.ok) {
      showToast('❌ ' + (json.error || 'อัปโหลดรูปไม่สำเร็จ'));
      return null;
    }
    if (json.data) {
      applyIncomingState(json.data, method === 'GET' ? 'poll' : 'mutation');
    }
    return json;
  }

  async function handleModalImageUpload(fileInput, urlInputId, previewId) {
    const file = fileInput.files && fileInput.files[0];
    if (!file) return;
    showToast('⏳ กำลังอัปโหลดรูปภาพ...');
    const res = await uploadStoreImageFile(file);
    fileInput.value = '';
    if (res && res.url) {
      const urlEl = document.getElementById(urlInputId);
      if (urlEl) urlEl.value = res.url;
      updateImagePreview(urlInputId, previewId);
      showToast(`✅ อัปโหลดรูปสำเร็จ (${res.path})`);
    }
  }

  function triggerQuickStoreUpload(storeId) {
    quickUploadTargetStoreId = storeId;
    const input = document.getElementById('quickStoreUploadInput');
    if (input) {
      input.value = '';
      input.click();
    }
  }

  async function handleQuickStoreImageChange(fileInput) {
    const file = fileInput.files && fileInput.files[0];
    if (!file || !quickUploadTargetStoreId) return;
    const targetId = quickUploadTargetStoreId;
    quickUploadTargetStoreId = '';
    showToast('⏳ กำลังอัปโหลดรูปปกร้าน...');
    const res = await uploadStoreImageFile(file, targetId);
    fileInput.value = '';
    if (res && res.url) {
      showToast(`✅ อัปเดตรูปปกร้านเรียบร้อย (${res.path})`);
    }
  }

  async function submitCreateStore(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const payload = Object.fromEntries(fd.entries());
    const res = await apiCall('create_store', payload);
    if (res) {
      e.target.reset();
      updateImagePreview('createStoreCoverUrl', 'createStoreCoverPreview');
      closeModal('modal-create-store');
      showToast(`🏪 ลงทะเบียนร้าน "${payload.name}" เรียบร้อยแล้ว`);
    }
  }

  function openEditStoreModal(id) {
    const s = (appState.stores || []).find(x => String(x.id) === String(id));
    if (!s) return;
    document.getElementById('editStoreId').value = s.id;
    document.getElementById('editStoreSourceLabel').innerText = s.source ? `แหล่งข้อมูล: ${s.source}` : 'ข้อมูลร้านค้า';
    document.getElementById('editStoreName').value = s.name || '';
    document.getElementById('editStoreCategory').value = s.category_name || '';
    document.getElementById('editStoreIcon').value = s.category_icon || '🏪';
    document.getElementById('editStoreOwner').value = s.owner_name || '';
    document.getElementById('editStorePhone').value = s.phone || '';
    document.getElementById('editStoreAddress').value = s.address || s.province || '';
    document.getElementById('editStoreLat').value = Number(s.lat || 13.7563);
    document.getElementById('editStoreLng').value = Number(s.lng || 100.5018);
    document.getElementById('editStoreVerified').value = s.verified_status || 'pending';
    document.getElementById('editStoreLive').value = s.live_status || 'offline';
    document.getElementById('editStorePromo').value = s.promo_text || '';
    document.getElementById('editStoreCoverUrl').value = s.cover_image_url || s.logo_url || '';
    updateImagePreview('editStoreCoverUrl', 'editStoreCoverPreview');
    document.getElementById('editStoreDescription').value = s.description || '';
    openModal('modal-edit-store');
  }

  async function geocodeAddressToInputs(addrId, latId, lngId) {
    const addr = (document.getElementById(addrId)?.value || '').trim();
    if (!addr) { showToast('⚠️ กรุณากรอกที่อยู่ก่อนค้นหาพิกัด'); return; }
    showToast('🔍 กำลังค้นหาพิกัดบนแผนที่จากที่อยู่...');
    try {
      const resp = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&accept-language=th&q=${encodeURIComponent(addr)}`);
      const arr = await resp.json();
      if (arr && arr[0]) {
        document.getElementById(latId).value = Number(arr[0].lat).toFixed(6);
        document.getElementById(lngId).value = Number(arr[0].lon).toFixed(6);
        showToast(`✅ อัปเดตพิกัดตรงแผนที่แล้ว: ${Number(arr[0].lat).toFixed(4)}, ${Number(arr[0].lon).toFixed(4)}`);
      } else {
        showToast('⚠️ ไม่พบพิกัดจากที่อยู่นี้ ลองตัดเลขที่บ้านออกแล้วกดค้นหาอีกครั้ง');
      }
    } catch (e) {
      showToast('❌ ค้นหาพิกัดไม่สำเร็จ');
    }
  }

  function geocodeCreateStoreAddress() {
    geocodeAddressToInputs('createStoreAddress', 'createStoreLat', 'createStoreLng');
  }

  function geocodeStoreAddress() {
    geocodeAddressToInputs('editStoreAddress', 'editStoreLat', 'editStoreLng');
  }

  async function reverseGeocodeStoreCoords() {
    const lat = Number(document.getElementById('editStoreLat')?.value);
    const lng = Number(document.getElementById('editStoreLng')?.value);
    if (!lat || !lng) { showToast('⚠️ กรุณากรอก Lat / Lng ให้ครบ'); return; }
    showToast('🧭 กำลังดึงที่อยู่จริงจากพิกัดแผนที่...');
    try {
      const resp = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=th`);
      const data = await resp.json();
      if (data && data.display_name) {
        document.getElementById('editStoreAddress').value = data.display_name;
        showToast('✅ อัปเดตที่อยู่ให้ตรงกับพิกัดบนแผนที่แล้ว');
      } else {
        showToast('⚠️ ไม่พบข้อมูลที่อยู่สำหรับพิกัดนี้');
      }
    } catch (e) {
      showToast('❌ ดึงที่อยู่จากพิกัดไม่สำเร็จ');
    }
  }

  async function submitEditStore(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const payload = Object.fromEntries(fd.entries());
    const res = await apiCall('update_store', payload);
    if (res) {
      closeModal('modal-edit-store');
      showToast(`💾 บันทึกการแก้ไขร้าน "${payload.name}" เรียบร้อยแล้ว`);
    }
  }

  async function deleteStoreConfirm(id, name) {
    if (!window.confirm(`ยืนยันการลบร้านค้า "${name}" ใช่หรือไม่?`)) {
      return;
    }
    const res = await apiCall('delete_store', { id });
    if (res) {
      showToast(`🗑️ ลบร้านค้า "${name}" เรียบร้อยแล้ว`);
    }
  }

  async function submitCreateUser(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const payload = Object.fromEntries(fd.entries());
    const res = await apiCall('create_user', payload);
    if (res) {
      e.target.reset();
      closeModal('modal-create-user');
      showToast(`👤 เพิ่มผู้ใช้งาน "${payload.full_name}" เรียบร้อยแล้ว`);
    }
  }

  async function submitCreatePin(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const payload = Object.fromEntries(fd.entries());
    const res = await apiCall('create_pin_ad', payload);
    if (res) {
      e.target.reset();
      closeModal('modal-create-pin');
      showToast('📍 สร้างหมุดโฆษณาใหม่เรียบร้อยแล้ว');
    }
  }

  async function submitCreateCategory(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const payload = Object.fromEntries(fd.entries());
    const res = await apiCall('create_category', payload);
    if (res) {
      e.target.reset();
      closeModal('modal-create-category');
      showToast('🏷️ เพิ่มหมวดหมู่ใหม่เรียบร้อยแล้ว');
    }
  }

  async function submitCreatePromotion(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const payload = Object.fromEntries(fd.entries());
    const res = await apiCall('create_promotion', payload);
    if (res) {
      e.target.reset();
      closeModal('modal-create-promotion');
      showToast('📢 สร้างโค้ดส่วนลดใหม่เรียบร้อยแล้ว');
    }
  }

  async function saveSystemSettings(e) {
    e.preventDefault();
    const payload = {
      db_driver: document.getElementById('settingDbDriver').value,
      mysql_host: document.getElementById('settingMysqlHost').value,
      mysql_port: document.getElementById('settingMysqlPort').value,
      mysql_database: document.getElementById('settingMysqlDatabase').value,
      mysql_username: document.getElementById('settingMysqlUsername').value,
      mysql_password: document.getElementById('settingMysqlPassword').value,
      gps_interval_sec: document.getElementById('settingGpsInterval').value,
      gps_accuracy_m: document.getElementById('settingGpsAccuracy').value,
      supabase_url: document.getElementById('settingSupabaseUrl').value,
      supabase_anon_key: document.getElementById('settingSupabaseAnonKey').value,
      supabase_service_key: document.getElementById('settingSupabaseServiceKey').value
    };
    const res = await apiCall('save_settings', payload);
    if (res) {
      showToast('💾 บันทึกการตั้งค่าระบบเรียบร้อยแล้ว');
      renderConnectionResult(res.result?.connection, 'supabaseConnStatusBox');
      renderConnectionResult(res.result?.mysql_connection, 'mysqlConnStatusBox');
    }
  }

  async function testSupabaseConnection() {
    const payload = {
      supabase_url: document.getElementById('settingSupabaseUrl').value,
      supabase_anon_key: document.getElementById('settingSupabaseAnonKey').value,
      supabase_service_key: document.getElementById('settingSupabaseServiceKey').value
    };
    const res = await apiCall('test_supabase', payload);
    if (res && res.connection) {
      renderConnectionResult(res.connection, 'supabaseConnStatusBox');
    }
  }

  async function testMysqlConnection() {
    const payload = {
      mysql_host: document.getElementById('settingMysqlHost').value,
      mysql_port: document.getElementById('settingMysqlPort').value,
      mysql_database: document.getElementById('settingMysqlDatabase').value,
      mysql_username: document.getElementById('settingMysqlUsername').value,
      mysql_password: document.getElementById('settingMysqlPassword').value
    };
    const res = await apiCall('test_mysql', payload);
    if (res && res.mysql_connection) {
      renderConnectionResult(res.mysql_connection, 'mysqlConnStatusBox');
    }
  }

  function renderConnectionResult(conn, boxId = 'supabaseConnStatusBox') {
    const box = document.getElementById(boxId);
    if (!box || !conn) return;
    box.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-amber-50', 'border-amber-200', 'text-amber-800', 'bg-rose-50', 'border-rose-200', 'text-rose-800');
    if (conn.connected && conn.tables_ready) {
      box.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
      box.innerHTML = '✅ ' + escapeHtml(conn.message);
    } else if (conn.connected) {
      box.classList.add('bg-amber-50', 'border-amber-200', 'text-amber-800');
      box.innerHTML = '⚠️ ' + escapeHtml(conn.message);
    } else {
      box.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-800');
      box.innerHTML = '❌ ' + escapeHtml(conn.message);
    }
  }

  function inspectStore(id) {
    const s = (appState.stores || []).find(x => String(x.id) === String(id));
    if (!s) return;
    document.getElementById('detailModalTitle').innerText = `🏪 ${s.name}`;
    const imgUrl = s.cover_image_url || s.logo_url || '';
    document.getElementById('detailModalBody').innerHTML = `
      ${imgUrl ? `<div class="rounded-xl overflow-hidden h-40 bg-slate-100 border border-slate-200"><img src="${escapeHtml(imgUrl)}" alt="" onerror="this.parentElement.style.display='none'" class="w-full h-full object-cover"></div>` : ''}
      <div class="flex flex-wrap items-center gap-2">
        ${formatStoreSourceBadge(s.source, s.synced_to_mysql, s.mysql_id)}
        <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded-md text-[11px] font-semibold">${escapeHtml(s.category_icon || '🏪')} ${escapeHtml(s.category_name)}</span>
        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold ${s.verified_status === 'verified' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}">${escapeHtml(s.verified_status)}</span>
      </div>
      <div class="grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
        <div><span class="text-slate-400">เจ้าของร้าน</span><p class="font-semibold text-slate-800">${escapeHtml(s.owner_name || '-')}</p></div>
        <div><span class="text-slate-400">เบอร์โทร</span><p class="font-semibold text-slate-800">${escapeHtml(s.phone || '-')}</p></div>
        <div><span class="text-slate-400">อีเมล</span><p class="font-semibold text-slate-800 truncate">${escapeHtml(s.email || '-')}</p></div>
        <div><span class="text-slate-400">สถานะสตรีมสด</span><p class="font-semibold text-slate-800">${s.live_status === 'online' ? '🟢 Online' : '🔴 Offline'}</p></div>
      </div>
      ${s.address ? `<p><strong>ที่อยู่:</strong> ${escapeHtml(s.address)} ${escapeHtml(s.province || '')}</p>` : ''}
      <p><strong>พิกัด GPS:</strong> <button onclick="closeModal('modal-detail'); focusPinOnMap(${Number(s.lat)}, ${Number(s.lng)});" class="font-mono text-emerald-600 hover:underline">📍 ${Number(s.lat).toFixed(5)}, ${Number(s.lng).toFixed(5)} (ดูบนแผนที่)</button></p>
      <p><strong>รายละเอียด:</strong> ${escapeHtml(s.description || '-')}</p>
    `;
    const footer = document.getElementById('detailModalFooter');
    if (footer) {
      const isOnline = s.live_status === 'online';
      footer.innerHTML = `
        <button onclick="setStoreLive('${escapeHtml(s.id)}', 'online'); closeModal('modal-detail');" class="px-3 py-2 rounded-xl text-xs font-semibold border transition-all ${isOnline ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200'}">🟢 เปิดร้าน</button>
        <button onclick="setStoreLive('${escapeHtml(s.id)}', 'offline'); closeModal('modal-detail');" class="px-3 py-2 rounded-xl text-xs font-semibold border transition-all ${!isOnline ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 hover:bg-rose-100 text-rose-700 border-rose-200'}">🔴 ปิดร้าน</button>
        <button onclick="closeModal('modal-detail'); openEditStoreModal('${escapeHtml(s.id)}');" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold">✏️ แก้ไข</button>
        <button onclick="closeModal('modal-detail')" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold">ปิดหน้าต่าง</button>
      `;
    }
    openModal('modal-detail');
  }

  function inspectUser(id) {
    const u = (appState.users || []).find(x => String(x.id) === String(id));
    if (!u) return;
    document.getElementById('detailModalTitle').innerText = `👤 ${u.full_name}`;
    document.getElementById('detailModalBody').innerHTML = `
      <p><strong>รหัสผู้ใช้:</strong> <span class="font-mono">${escapeHtml(u.user_code)}</span></p>
      <p><strong>อีเมล:</strong> ${escapeHtml(u.email || '-')}</p>
      <p><strong>เบอร์โทร:</strong> ${escapeHtml(u.phone || '-')}</p>
      <p><strong>บทบาท:</strong> ${escapeHtml(u.role)}</p>
      <p><strong>สถานะ:</strong> ${escapeHtml(u.status)}</p>
    `;
    const footer = document.getElementById('detailModalFooter');
    if (footer) {
      footer.innerHTML = `<button onclick="closeModal('modal-detail')" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold">ปิดหน้าต่าง</button>`;
    }
    openModal('modal-detail');
  }

  async function refreshData() {
    const res = await apiCall('state', null, 'GET');
    if (res) showToast('🔄 รีเฟรชข้อมูลและพิกัดแผนที่ล่าสุดแล้ว');
  }

  async function silentRefreshData(sourceLabel = 'poll') {
    if (isSilentRefreshing) return;
    isSilentRefreshing = true;
    try {
      const resp = await fetch(`${API_URL}?action=state&_t=${Date.now()}`, {
        method: 'GET',
        headers: { 'X-CSRF-Token': CSRF_TOKEN }
      });
      if (!resp.ok) return;
      const json = await resp.json();
      if (json && json.ok && json.data) {
        applyIncomingState(json.data, sourceLabel);
      }
    } catch (err) {
      console.warn('Silent realtime refresh skipped:', err);
    } finally {
      isSilentRefreshing = false;
    }
  }

  function scheduleRealtimeRefresh(sourceLabel = 'supabase-ws') {
    clearTimeout(realtimeDebounceTimer);
    realtimeDebounceTimer = setTimeout(() => {
      silentRefreshData(sourceLabel);
    }, 350);
  }

  function handleRealtimeStorePayload(tableName, payload) {
    const row = payload?.new || payload?.old;
    if (!row) {
      scheduleRealtimeRefresh('supabase-ws');
      return;
    }

    let storeId = null;
    let nextLiveStatus = null;
    if (tableName === 'shop_owner' && row.id) {
      storeId = 'sb_so:' + row.id;
      const raw = String(row.status || 'active').toLowerCase().trim();
      nextLiveStatus = ['active', 'open', 'online', 'on', '1', 'true'].includes(raw) ? 'online' : 'offline';
    } else if (tableName === 'vendor' && row.vendor_id !== undefined) {
      storeId = 'sb_vn:' + row.vendor_id;
      const raw = String(row.online_status || 'OFF').toUpperCase().trim();
      nextLiveStatus = ['ON', 'OPEN', 'ONLINE', 'ACTIVE', '1', 'TRUE'].includes(raw) ? 'online' : 'offline';
    } else if (tableName === 'location' && row.id) {
      storeId = 'sb_loc:' + row.id;
      nextLiveStatus = row.is_live ? 'online' : 'offline';
    } else if (tableName === 'gogo_stores' && row.id) {
      storeId = String(row.external_ref || row.id);
      nextLiveStatus = (row.live_status === 'online') ? 'online' : 'offline';
    }

    if (storeId && nextLiveStatus && Array.isArray(appState.stores)) {
      const target = appState.stores.find(s => String(s.id) === storeId);
      if (target && target.live_status !== nextLiveStatus) {
        const opened = nextLiveStatus === 'online';
        target.live_status = nextLiveStatus;
        target.updated_at = row.updated_at || new Date().toISOString();
        const pin = (appState.map_pins || []).find(p => String(p.id) === storeId);
        if (pin) pin.status = nextLiveStatus;

        pushRealtimeEvent({
          kind: opened ? 'opened' : 'closed',
          storeId: target.id,
          storeName: target.name,
          liveStatus: nextLiveStatus,
          image: target.cover_image_url || target.logo_url || '',
          address: target.address || target.province || '',
          source: `supabase:${tableName}`,
          lat: target.lat,
          lng: target.lng,
          text: opened ? 'เปิดร้านสด (Realtime Push)' : 'ปิดร้าน (Realtime Push)'
        });
        showToast(opened
          ? `🟢 ร้าน "${target.name}" เปิดร้านแล้ว (Supabase Realtime)`
          : `🔴 ร้าน "${target.name}" ปิดร้านแล้ว (Supabase Realtime)`);
        renderAll();
      }
    }

    scheduleRealtimeRefresh('supabase-ws');
  }

  async function syncSupabaseToMySql() {
    showToast('⏳ กำลังซิงก์ร้านค้าจาก Supabase ลง MySQL...');
    const res = await apiCall('sync_supabase_to_mysql', {});
    if (res && res.result) {
      showToast(`✅ ซิงก์ลง MySQL สำเร็จ (${res.result.total} ร้าน: เพิ่มใหม่ ${res.result.inserted}, อัปเดต ${res.result.updated})`);
    }
  }

  function showToast(message) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto bg-slate-900 text-white text-xs font-medium px-4 py-3 rounded-xl shadow-2xl flex items-center space-x-2 border border-slate-700 transform transition-all duration-300 translate-y-2 opacity-0';
    toast.innerHTML = `<span>🛡️</span> <span>${escapeHtml(message)}</span>`;
    container.appendChild(toast);
    setTimeout(() => toast.classList.remove('translate-y-2', 'opacity-0'), 10);
    setTimeout(() => {
      toast.classList.add('opacity-0', 'translate-y-2');
      setTimeout(() => toast.remove(), 300);
    }, 3000);
  }

  function initSupabaseRealtime() {
    const enabled = (SUPABASE_CFG.mode === 'supabase' || SUPABASE_CFG.mode === 'hybrid');
    startRealtimePolling();
    if (!enabled || !window.supabase || !SUPABASE_CFG.url || !SUPABASE_CFG.anonKey) {
      updateRealtimeClockUi();
      return;
    }
    try {
      const client = window.supabase.createClient(SUPABASE_CFG.url, SUPABASE_CFG.anonKey);
      realtimeChannel = client.channel('gogo-backoffice-realtime')
        .on('postgres_changes', { event: '*', schema: 'public', table: 'shop_owner' }, p => handleRealtimeStorePayload('shop_owner', p))
        .on('postgres_changes', { event: '*', schema: 'public', table: 'vendor' }, p => handleRealtimeStorePayload('vendor', p))
        .on('postgres_changes', { event: '*', schema: 'public', table: 'location' }, p => handleRealtimeStorePayload('location', p))
        .on('postgres_changes', { event: '*', schema: 'public', table: 'users' }, () => scheduleRealtimeRefresh('supabase-ws'))
        .on('postgres_changes', { event: '*', schema: 'public', table: 'gogo_live_locations' }, () => scheduleRealtimeRefresh('supabase-ws'))
        .on('postgres_changes', { event: '*', schema: 'public', table: 'gogo_stores' }, p => handleRealtimeStorePayload('gogo_stores', p))
        .on('postgres_changes', { event: '*', schema: 'public', table: 'gogo_reports' }, () => scheduleRealtimeRefresh('supabase-ws'))
        .subscribe((status) => {
          realtimeWsConnected = (status === 'SUBSCRIBED');
          const statusTxt = document.getElementById('realtimeStatusText');
          if (statusTxt) {
            const prefix = SUPABASE_CFG.mode === 'hybrid' ? 'Hybrid Live: MySQL + Supabase' : 'Supabase Realtime';
            statusTxt.innerText = realtimeWsConnected ? `${prefix} (WS Live)` : `${prefix} (Auto Sync)`;
          }
          updateRealtimeClockUi();
        });
    } catch (err) {
      console.warn('Supabase realtime init skipped:', err);
      updateRealtimeClockUi();
    }
  }

  function startRealtimePolling() {
    if (realtimePollTimer) clearInterval(realtimePollTimer);
    const intervalMs = Math.max(4000, Number(appState.settings?.gps_interval_sec || 5) * 1000);
    realtimePollTimer = setInterval(() => {
      if (document.hidden) return;
      silentRefreshData('poll');
    }, intervalMs);
  }

  const DOC_IMAGE_BASE = <?= json_encode(gogo_url('assets/docs/req_12_2026')) ?>;
  const REQUIREMENT_DOCS = [
    { fig: 1, file: 'fig_01.png', page: 2, cat: 'architecture', catLabel: 'สถาปัตยกรรมระบบ', title: 'ภาพรวมแนวคิดระบบ Gold Gold Help BeCare', desc: '3 แกนหลัก: Real-time Community, Location-based Advertising และ Community Business Mapping' },
    { fig: 2, file: 'fig_02.png', page: 3, cat: 'architecture', catLabel: 'สิทธิ์ผู้ใช้งาน', title: 'ประเภทผู้ใช้งานและสิทธิ์หลัก (Roles & Permissions)', desc: 'โครงสร้างสิทธิ์ของ User, Vendor/Shop Owner และ Admin Back Office' },
    { fig: 3, file: 'fig_03.png', page: 5, cat: 'architecture', catLabel: 'Workflow', title: 'Workflow การเข้าใช้งานและแชร์ตำแหน่ง', desc: 'ลำดับการทำงานตั้งแต่ Login → ขอสิทธิ์ GPS → Online Presence → แสดงหมุดเรียลไทม์' },
    { fig: 4, file: 'fig_04.png', page: 7, cat: 'architecture', catLabel: 'Roadmap', title: 'Roadmap การพัฒนาระบบ (Phase 1 - Phase 3)', desc: 'แผนพัฒนา Phase 1 MVP, Phase 2 Community & Marketing และ Phase 3 Commercial Platform' },
    { fig: 5, file: 'fig_05.png', page: 9, cat: 'mobile', catLabel: 'Brand & Logo', title: 'โลโก้แอปพลิเคชัน Gold Gold Help BeCare (GoGo App)', desc: 'อัตลักษณ์และโลโก้แอปแนวท่องเที่ยวและแผนที่ชุมชน โทนเขียว-ฟ้าเทอร์ควอยซ์' },
    { fig: 6, file: 'fig_06.png', page: 9, cat: 'mobile', catLabel: 'Auth UI', title: 'หน้าจอเข้าสู่ระบบ (Login Screen) Glassmorphic', desc: 'หน้าล็อกอินพร้อมสลับภาษา EN/TH, Remember Me และกู้คืนรหัสผ่านด้วย OTP' },
    { fig: 7, file: 'fig_07.png', page: 10, cat: 'mobile', catLabel: 'Home & Travel', title: 'หน้าหลัก (Home Screen) และแผนที่ท่องเที่ยวทั่วไทย', desc: 'Travel Hero Carousel, แถบค้นหา, เลือกจังหวัด, จุดเช็คอินยอดนิยม และเมนูล่าง 7 ปุ่ม' },
    { fig: 8, file: 'fig_08.png', page: 10, cat: 'mobile', catLabel: 'Categories', title: 'หน้าจอรวมหมวดหมู่ธุรกิจและบริการชุมชน', desc: 'การ์ดหมวดหมู่ร้านอาหาร, มินิมาร์ท, ซักรีด และนวด/สปา พร้อมปุ่ม Refresh' },
    { fig: 9, file: 'fig_09.png', page: 11, cat: 'mobile', catLabel: 'Attractions Map', title: 'หน้าจอแผนที่และรายการสถานที่ท่องเที่ยว', desc: 'แผนที่ Google Maps โฟกัสจังหวัด เชื่อมข้อมูล ททท. และบันทึกรายการโปรด' },
    { fig: 10, file: 'fig_10.png', page: 11, cat: 'mobile', catLabel: 'Travel News', title: 'หน้าจอข่าวสารการท่องเที่ยวและปฏิทินกิจกรรม', desc: 'ฟีดข่าวงานเทศกาลและอีเวนต์ทั่วไทย กรองตามจังหวัดที่เลือก' },
    { fig: 11, file: 'fig_11.png', page: 12, cat: 'mobile', catLabel: 'News Detail', title: 'หน้ารายละเอียดข่าวสารและแผนที่สถานที่จัดงาน', desc: 'ภาพแบนเนอร์กิจกรรม ช่วงวันที่จัดงาน รายละเอียด และแผนที่พิกัดงาน' },
    { fig: 12, file: 'fig_12.png', page: 12, cat: 'mobile', catLabel: 'Partner Live', title: 'หน้าจอควบคุมสตรีมพิกัดสดสำหรับพาร์ทเนอร์', desc: 'Toggle เปิดร้านเรียลไทม์, ความเร็ว, ความแม่นยำ GPS, ทิศทาง และรัศมีแจ้งเตือน' },
    { fig: 13, file: 'fig_13.png', page: 13, cat: 'mobile', catLabel: 'Realtime Map', title: 'หน้าจอควบคุมพิกัดสดและสถานะร้านบนแผนที่รวม', desc: 'Multi-Marker Live Map พร้อมค่าความเร็ว ความแม่นยำ และสถานะแบตเตอรี่/เครือข่าย' },
    { fig: 14, file: 'fig_14.png', page: 13, cat: 'mobile', catLabel: 'My Shop', title: 'หน้าร้านค้าของฉันและการลงทะเบียนร้านค้าใหม่', desc: 'แท็บ Shop Owner / พาร์ทเนอร์, ตรา Verified และปุ่มลงทะเบียนร้านค้าใหม่' },
    { fig: 15, file: 'fig_15.png', page: 14, cat: 'mobile', catLabel: 'Store Catalog', title: 'หน้าข้อมูลร้านค้าและแคตตาล็อกสินค้า/เมนูอาหาร', desc: 'แผนที่ย่อร้านค้า รายการสินค้า เมนูอาหาร ปุ่มเพิ่มสินค้า และรีวิวคะแนน' },
    { fig: 16, file: 'fig_16.png', page: 14, cat: 'mobile', catLabel: 'Product Popup', title: 'หน้าต่างรายละเอียดสินค้า ตัวเลือกเสริม และตะกร้า', desc: 'Popup แสดงสินค้า ตัวเลือกขนาด/ท็อปปิ้ง ปรับจำนวน และคำนวณราคารวม' },
    { fig: 17, file: 'fig_17.png', page: 15, cat: 'mobile', catLabel: 'Add Product', title: 'หน้าฟอร์มเพิ่มสินค้าใหม่เข้าสู่แคตตาล็อกร้านค้า', desc: 'อัปโหลดรูปภาพสินค้า เลือกหมวดหมู่ กรอกราคา และรายละเอียดสินค้า' },
    { fig: 18, file: 'fig_18.png', page: 16, cat: 'admin', catLabel: 'Back Office', title: 'หน้าจอเว็บแผงควบคุมหลังบ้าน (Back Office Dashboard)', desc: 'Sidebar 10 โมดูล, 4 KPI Cards, Live Map Cluster, GPS Feed และตาราง Verified' }
  ];

  let currentDocFilter = 'all';
  let currentDocLightboxIdx = 0;
  let filteredDocList = [...REQUIREMENT_DOCS];

  function exportStoresCsv() {
    const stores = appState.stores || [];
    if (!stores.length) {
      showToast('⚠️ ไม่มีข้อมูลร้านค้าสำหรับส่งออก');
      return;
    }
    const header = ['ID', 'ชื่อร้าน', 'หมวดหมู่', 'เจ้าของร้าน', 'เบอร์โทร', 'ที่อยู่', 'จังหวัด', 'Lat', 'Lng', 'เปิด/ปิดร้าน', 'สถานะ Verified', 'แหล่งข้อมูล'];
    const csvCell = (val) => `"${String(val ?? '').replace(/"/g, '""')}"`;
    const rows = stores.map(s => [
      s.id,
      s.name,
      s.category_name,
      s.owner_name,
      s.phone,
      s.address || '',
      s.province || '',
      s.lat,
      s.lng,
      s.live_status === 'online' ? 'เปิดร้าน' : 'ปิดร้าน',
      s.verified_status,
      s.source || 'local'
    ].map(csvCell).join(','));
    const csvContent = '\uFEFF' + [header.map(csvCell).join(','), ...rows].join('\r\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `gogoapp_stores_${new Date().toISOString().slice(0, 10)}.csv`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    showToast(`📥 Export ข้อมูลร้านค้า ${stores.length} รายการเป็นไฟล์ CSV แล้ว`);
  }

  function toggleDocGalleryCollapse() {
    const body = document.getElementById('docGalleryBody');
    const btn = document.getElementById('btnToggleDocGallery');
    if (!body || !btn) return;
    const isHidden = body.classList.toggle('hidden');
    btn.innerText = isHidden ? 'แสดงแกลเลอรี (18 ภาพ)' : 'ซ่อนแกลเลอรี (18 ภาพ)';
  }

  function setDocGalleryFilter(cat, btn) {
    currentDocFilter = cat;
    document.querySelectorAll('.doc-filter-btn').forEach(b => {
      b.className = 'doc-filter-btn bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-medium px-3 py-1.5 rounded-xl transition-all';
    });
    if (btn) {
      btn.className = 'doc-filter-btn bg-rose-500 text-white text-xs font-semibold px-3 py-1.5 rounded-xl transition-all';
    }
    renderDocGallery();
  }

  function renderDocGallery() {
    const grid = document.getElementById('docGalleryGrid');
    if (!grid) return;

    filteredDocList = REQUIREMENT_DOCS.filter(item => currentDocFilter === 'all' || item.cat === currentDocFilter);
    const lbl = document.getElementById('docGalleryCountLabel');
    if (lbl) lbl.innerText = `แสดง ${filteredDocList.length} ภาพประกอบ`;

    grid.innerHTML = filteredDocList.map((item, idx) => {
      const imgSrc = `${DOC_IMAGE_BASE}/${item.file}`;
      const catBadgeCls = item.cat === 'architecture'
        ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
        : item.cat === 'admin'
          ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
          : 'bg-sky-50 text-sky-700 border-sky-200';
      return `
        <div onclick="openDocLightbox(${idx})" class="group cursor-pointer bg-slate-50/70 hover:bg-white rounded-2xl border border-slate-200 hover:border-emerald-400 shadow-sm hover:shadow-md transition-all overflow-hidden flex flex-col">
          <div class="h-44 bg-slate-100 relative overflow-hidden flex items-center justify-center p-2">
            <img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(item.title)}" loading="lazy" class="max-h-full max-w-full object-contain rounded-lg group-hover:scale-[1.03] transition-transform duration-200">
            <span class="absolute top-2 left-2 bg-slate-900/80 text-white text-[10px] font-bold px-2 py-0.5 rounded-md">ภาพที่ ${item.fig}</span>
            <span class="absolute top-2 right-2 bg-white/90 text-slate-600 text-[10px] font-mono px-1.5 py-0.5 rounded-md border border-slate-200">P.${item.page}</span>
            <span class="opacity-0 group-hover:opacity-100 absolute bottom-2 right-2 bg-emerald-600 text-white text-[10px] font-semibold px-2 py-1 rounded-lg shadow transition-opacity">🔍 ขยายดู</span>
          </div>
          <div class="p-3 flex-1 flex flex-col justify-between">
            <div>
              <span class="inline-block text-[10px] font-semibold px-2 py-0.5 rounded-md border ${catBadgeCls}">${escapeHtml(item.catLabel)}</span>
              <h4 class="font-bold text-xs text-slate-900 mt-1.5 line-clamp-2 leading-snug">${escapeHtml(item.title)}</h4>
            </div>
            <p class="text-[10px] text-slate-500 mt-1.5 line-clamp-2">${escapeHtml(item.desc)}</p>
          </div>
        </div>
      `;
    }).join('');
  }

  function openDocLightbox(idx) {
    if (!filteredDocList.length) return;
    currentDocLightboxIdx = Math.max(0, Math.min(filteredDocList.length - 1, idx));
    const item = filteredDocList[currentDocLightboxIdx];
    const imgSrc = `${DOC_IMAGE_BASE}/${item.file}`;
    document.getElementById('docLightboxBadge').innerText = `ภาพที่ ${item.fig}`;
    document.getElementById('docLightboxPage').innerText = `หน้า ${item.page} / 34 • ${item.catLabel}`;
    document.getElementById('docLightboxTitle').innerText = item.title;
    document.getElementById('docLightboxImg').src = imgSrc;
    document.getElementById('docLightboxDesc').innerText = item.desc;
    document.getElementById('docLightboxDownload').href = imgSrc;
    openModal('modal-doc-image');
  }

  function stepDocLightbox(delta) {
    if (!filteredDocList.length) return;
    const next = (currentDocLightboxIdx + delta + filteredDocList.length) % filteredDocList.length;
    openDocLightbox(next);
  }

  function switchDocPreview(mode, pdfUrl) {
    const frame = document.getElementById('docPdfPreviewFrame');
    const titleEl = document.getElementById('docViewerTitle');
    const btnContract = document.getElementById('btnPreviewContract');
    const btnReq = document.getElementById('btnPreviewRequirement');
    if (frame && pdfUrl) {
      frame.src = pdfUrl;
    }
    if (titleEl) {
      titleEl.innerText = mode === 'requirement'
        ? 'พรีวิวเอกสาร: GoldGold_Help_BeCare_Requirement_Updated_12_2026.pdf (v2.7 — 34 หน้า)'
        : 'พรีวิวเอกสาร: สัญญาจ้างพัฒนาระบบ Gold Gold Help BeCare (v2.7 — 8 หน้า)';
    }
    const activeCls = 'bg-emerald-600 text-white text-xs font-semibold px-3 py-1.5 rounded-xl transition-all';
    const inactiveCls = 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-medium px-3 py-1.5 rounded-xl transition-all';
    if (btnContract) btnContract.className = mode === 'contract' ? activeCls : inactiveCls;
    if (btnReq) btnReq.className = mode === 'requirement' ? activeCls : inactiveCls;
  }

  window.addEventListener('DOMContentLoaded', () => {
    initMap();
    const hash = (window.location.hash || '').replace('#', '');
    if (hash && document.getElementById('view-' + hash)) {
      const btn = document.getElementById('nav-' + hash);
      if (btn) btn.click();
    }
  });
</script>
</body>
</html>
