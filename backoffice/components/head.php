<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(GOGO_APP_NAME . ' ' . GOGO_APP_SUBTITLE) ?> - Admin Dashboard</title>
  <!-- Pre-paint Theme Initialization (avoids flash) -->
  <script>
    (function () {
      try {
        if (localStorage.getItem('gogo_theme') === 'dark') {
          document.documentElement.classList.add('dark');
        }
        if (localStorage.getItem('gogo_sidebar_collapsed') === '1') {
          document.documentElement.classList.add('sidebar-collapsed');
        }
      } catch (e) {}
    })();
  </script>
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Google Fonts: Prompt & Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <!-- Leaflet CSS & JS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <!-- Supabase JS SDK (Realtime Channel Support) -->
  <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2"></script>
  <!-- Chart.js (Dashboard Analytics) -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['Prompt', 'Inter', 'sans-serif'],
          },
          colors: {
            brand: {
              50: '#f0fdf4',
              100: '#dcfce7',
              500: '#10b981',
              600: '#059669',
              700: '#047857',
              900: '#064e3b',
            }
          }
        }
      }
    }
  </script>
  <style>
    body { font-family: 'Prompt', 'Inter', sans-serif; }
    /* Custom Scrollbars */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    /* Leaflet Custom Pin Markers */
    .custom-store-pin {
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      box-shadow: 0 4px 12px rgba(0,0,0,0.3);
      transition: transform 0.2s ease;
    }
    .custom-store-pin:hover { transform: scale(1.15); z-index: 1000 !important; }
    .pin-online { border: 3px solid #10b981; background: #ffffff; }
    .pin-member { border: 3px solid #3b82f6; background: #ffffff; }
    .pin-offline { border: 3px solid #ef4444; background: #ffffff; }

    .pulse-green {
      box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
      animation: pulse-green 1.8s infinite;
    }
    @keyframes pulse-green {
      0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
      70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
      100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    .view-section { display: none; }
    .view-section.active { display: block; }

    /* Sidebar Tree Branch Connectors */
    .tree-submenu {
      position: relative;
      padding-left: 26px;
      margin-top: 6px;
    }
    .tree-branch {
      position: relative;
      margin-bottom: 6px;
    }
    .tree-branch:last-child {
      margin-bottom: 0;
    }
    .tree-branch::before {
      content: '';
      position: absolute;
      left: -16px;
      top: -8px;
      width: 16px;
      height: 28px;
      border-left: 1.5px solid #e2e8f0;
      border-bottom: 1.5px solid #e2e8f0;
      border-bottom-left-radius: 10px;
      pointer-events: none;
    }
    .tree-branch:not(:last-child)::after {
      content: '';
      position: absolute;
      left: -16px;
      top: 12px;
      bottom: -8px;
      border-left: 1.5px solid #e2e8f0;
      pointer-events: none;
    }
    .leaflet-popup-content-wrapper {
      border-radius: 1rem !important;
      box-shadow: 0 12px 30px -8px rgba(15, 23, 42, 0.18) !important;
      border: 1px solid #e2e8f0;
    }
    .leaflet-popup-content {
      margin: 10px 12px !important;
    }

    /* ============================================================ */
    /* GLOBAL DARK MODE THEME (html.dark)                           */
    /* ============================================================ */
    html.dark body {
      background-color: #0b1120 !important;
      color: #e2e8f0 !important;
    }
    html.dark ::-webkit-scrollbar-track { background: #0f172a; }
    html.dark ::-webkit-scrollbar-thumb { background: #334155; }
    html.dark ::-webkit-scrollbar-thumb:hover { background: #475569; }

    /* Surfaces & Cards */
    html.dark .bg-white,
    html.dark .bg-white\/95 {
      background-color: #111827 !important;
      color: #e2e8f0;
    }
    html.dark .bg-slate-50,
    html.dark .bg-slate-50\/90,
    html.dark .bg-slate-50\/80,
    html.dark .bg-slate-50\/70,
    html.dark .bg-slate-50\/60 {
      background-color: #1a2234 !important;
    }
    html.dark .bg-slate-100,
    html.dark .bg-slate-100\/90 {
      background-color: #1e293b !important;
    }
    html.dark .hover\:bg-slate-50:hover,
    html.dark .hover\:bg-slate-50\/80:hover,
    html.dark .hover\:bg-slate-100:hover,
    html.dark .hover\:bg-white:hover {
      background-color: #1f2937 !important;
    }
    html.dark .hover\:bg-slate-200:hover {
      background-color: #334155 !important;
    }

    /* Borders & Dividers */
    html.dark .border-slate-100,
    html.dark .border-slate-200,
    html.dark .border-slate-200\/90,
    html.dark .border-slate-200\/80,
    html.dark .border-slate-200\/75,
    html.dark .border-slate-200\/70 {
      border-color: #1e293b !important;
    }
    html.dark .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
    html.dark .divide-slate-200 > :not([hidden]) ~ :not([hidden]) {
      border-color: #1e293b !important;
    }

    /* Typography */
    html.dark .text-slate-900,
    html.dark .text-slate-800 {
      color: #f1f5f9 !important;
    }
    html.dark .text-slate-700 {
      color: #cbd5e1 !important;
    }
    html.dark .text-slate-600,
    html.dark .text-slate-500 {
      color: #94a3b8 !important;
    }
    html.dark .text-slate-400 {
      color: #64748b !important;
    }

    /* Form Controls */
    html.dark input,
    html.dark select,
    html.dark textarea {
      background-color: #0f172a !important;
      border-color: #334155 !important;
      color: #f1f5f9 !important;
    }
    html.dark input::placeholder,
    html.dark textarea::placeholder {
      color: #64748b !important;
    }

    /* Soft Badges & Accent Pills in Dark Mode */
    html.dark .bg-rose-50,
    html.dark .bg-rose-50\/80,
    html.dark .bg-rose-50\/75,
    html.dark .bg-rose-50\/70,
    html.dark .bg-rose-50\/60,
    html.dark .bg-rose-50\/45 {
      background-color: rgba(244, 63, 94, 0.14) !important;
    }
    html.dark .border-rose-200,
    html.dark .border-rose-200\/80,
    html.dark .border-rose-100 {
      border-color: rgba(244, 63, 94, 0.35) !important;
    }
    html.dark .bg-emerald-50,
    html.dark .bg-emerald-50\/80,
    html.dark .bg-emerald-50\/60,
    html.dark .bg-emerald-50\/45,
    html.dark .bg-emerald-50\/40 {
      background-color: rgba(16, 185, 129, 0.14) !important;
    }
    html.dark .border-emerald-200,
    html.dark .border-emerald-200\/80,
    html.dark .border-emerald-200\/70,
    html.dark .border-emerald-100 {
      border-color: rgba(16, 185, 129, 0.35) !important;
    }
    html.dark .bg-blue-50,
    html.dark .bg-blue-50\/60,
    html.dark .bg-sky-50,
    html.dark .bg-sky-50\/50 {
      background-color: rgba(59, 130, 246, 0.15) !important;
    }
    html.dark .bg-amber-50,
    html.dark .bg-amber-50\/60 {
      background-color: rgba(245, 158, 11, 0.15) !important;
    }
    html.dark .text-emerald-800 { color: #6ee7b7 !important; }
    html.dark .text-emerald-700 { color: #34d399 !important; }
    html.dark .text-rose-800 { color: #fda4af !important; }
    html.dark .text-rose-700 { color: #fb7185 !important; }
    html.dark .text-amber-800,
    html.dark .text-amber-700 { color: #fbbf24 !important; }
    html.dark .text-blue-700 { color: #60a5fa !important; }

    /* Tree Branch Connectors in Dark Mode */
    html.dark .tree-branch::before,
    html.dark .tree-branch:not(:last-child)::after {
      border-color: #334155 !important;
    }

    /* Leaflet Map Dark Tiles (street/osm only, not satellite) & Popups */
    html.dark #map.dark-map-tiles .leaflet-tile-pane {
      filter: invert(92%) hue-rotate(180deg) brightness(92%) contrast(92%);
    }
    html.dark .leaflet-popup-content-wrapper,
    html.dark .leaflet-popup-tip {
      background-color: #111827 !important;
      color: #f1f5f9 !important;
      border-color: #334155 !important;
    }

    /* ============================================================ */
    /* COLLAPSIBLE DESKTOP MINI-ICON SIDEBAR                        */
    /* ============================================================ */
    .nav-child-icon { display: none; }
    @media (min-width: 1024px) {
      html.sidebar-collapsed #sidebarDrawer {
        width: 74px !important;
      }
      html.sidebar-collapsed #sidebarDrawer .sidebar-scroll {
        padding-left: 10px !important;
        padding-right: 10px !important;
      }
      html.sidebar-collapsed #sidebarDrawer .sidebar-brand-text,
      html.sidebar-collapsed #sidebarDrawer .sidebar-version,
      html.sidebar-collapsed #sidebarDrawer #sidebarSearchWrap,
      html.sidebar-collapsed #sidebarDrawer .sidebar-group-trigger,
      html.sidebar-collapsed #sidebarDrawer .sidebar-label,
      html.sidebar-collapsed #sidebarDrawer .sidebar-footer-info {
        display: none !important;
      }
      html.sidebar-collapsed #sidebarDrawer .sidebar-brand-row {
        justify-content: center !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
      }
      html.sidebar-collapsed #sidebarDrawer .sidebar-footer-row {
        flex-direction: column !important;
        align-items: center !important;
        gap: 8px !important;
      }
      html.sidebar-collapsed #sidebarDrawer .sidebar-group {
        padding-top: 0 !important;
      }
      html.sidebar-collapsed #sidebarDrawer .tree-submenu {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        padding-left: 0 !important;
        margin-top: 6px !important;
        gap: 6px !important;
      }
      html.sidebar-collapsed #sidebarDrawer .tree-branch {
        margin-bottom: 0 !important;
      }
      html.sidebar-collapsed #sidebarDrawer .tree-branch::before,
      html.sidebar-collapsed #sidebarDrawer .tree-branch::after {
        display: none !important;
      }
      html.sidebar-collapsed #sidebarDrawer .nav-btn {
        width: 44px !important;
        height: 44px !important;
        padding: 0 !important;
        margin: 0 auto !important;
        justify-content: center !important;
        align-items: center !important;
        border-radius: 12px !important;
      }
      html.sidebar-collapsed #sidebarDrawer .nav-child {
        background-color: transparent !important;
      }
      html.sidebar-collapsed #sidebarDrawer .nav-child.bg-rose-50 {
        background-color: #fff1f2 !important;
      }
      html.dark.sidebar-collapsed #sidebarDrawer .nav-child.bg-rose-50 {
        background-color: rgba(244, 63, 94, 0.16) !important;
      }
      html.sidebar-collapsed #sidebarDrawer .nav-child:hover {
        background-color: #f8fafc !important;
      }
      html.dark.sidebar-collapsed #sidebarDrawer .nav-child:hover {
        background-color: #1f2937 !important;
      }
      html.sidebar-collapsed #sidebarDrawer .nav-child-icon {
        display: block !important;
      }
    }
  </style>
</head>
<body class="bg-[#f8fafc] text-slate-800 antialiased selection:bg-rose-500 selection:text-white">
