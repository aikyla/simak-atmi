@php
    $isStandalonePage = request()->routeIs('users.*', 'activity-log.index');
    if (! isset($pages)) {
        $pages = [
            ['id' => 'dashboard', 'title' => 'Dashboard', 'url' => route('dashboard')],
            ['id' => 'coa', 'title' => 'Chart of Accounts', 'url' => route('coa.index')],
            ['id' => 'buku-kas', 'title' => 'Buku Kas & Bank', 'url' => route('buku-kas.index')],
            ['id' => 'anggaran', 'title' => 'Input Anggaran', 'url' => route('anggaran.index')],
            ['id' => 'transaksi', 'title' => 'Input Transaksi', 'url' => route('transaksi.index')],
            ['id' => 'business-lines', 'title' => 'Pemetaan COA & Lini Usaha', 'url' => route('business-lines.index')],
            ['id' => 'laba-rugi', 'title' => 'Laporan Laba Rugi', 'url' => url('laporan/laba-rugi')],
            ['id' => 'neraca', 'title' => 'Laporan Neraca', 'url' => url('laporan/neraca')],
            ['id' => 'rab', 'title' => 'Laporan Rekap RAB', 'url' => url('laporan/rab')],
        ];
    }
    if (! isset($activeWorkspace)) {
        $activeWorkspace = '';
        if (request()->is('coa*')) {
            $activeWorkspace = 'coa';
        } elseif (request()->is('buku-kas*')) {
            $activeWorkspace = 'buku-kas';
        } elseif (request()->is('anggaran*')) {
            $activeWorkspace = 'anggaran';
        } elseif (request()->is('pengaturan/lini-usaha*')) {
            $activeWorkspace = 'business-lines';
        } elseif (request()->is('transaksi*')) {
            $activeWorkspace = 'transaksi';
        } elseif (request()->is('laporan/laba-rugi*')) {
            $activeWorkspace = 'laba-rugi';
        } elseif (request()->is('laporan/neraca*')) {
            $activeWorkspace = 'neraca';
        } elseif (request()->is('laporan/rab*')) {
            $activeWorkspace = 'rab';
        } elseif (request()->is('dashboard*')) {
            $activeWorkspace = 'dashboard';
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon.png') }}">
    <title>@yield('title', 'SIMAK ATMI')</title>

    <!-- Plus Jakarta Sans Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 Icons CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        
        html, body { 
            width: 100%; 
            min-height: 100vh; 
            background-color: #EFEFEF; 
            overflow: hidden;
        }

        /* TOPBAR */
        .topbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 2000; 
            background-color: #09354C;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-right: 24px;
            color: #FFFFFF;
            width: 100%;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            height: 100%;
        }

        .brand-container {
            width: 260px;
            height: 100%;
            display: flex;
            align-items: center;
            padding-left: 20px;
            transition: width 0.3s ease;
            flex-shrink: 0;
            overflow: hidden;
        }

        .logo-atmi {
            height: 36px;
            width: auto;
            object-fit: contain;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        .hamburger-btn {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 20px;
            outline: none;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            flex-shrink: 0;
            transition: opacity 0.2s;
        }
        .hamburger-btn:hover { opacity: 0.8; }

        .user-profile-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 14px;
            border-radius: 23px;
            cursor: pointer;
            transition: background 0.2s;
            position: relative;
        }
        .user-profile-btn:hover { background-color: rgba(255, 255, 255, 0.2); }
        .user-avatar { width: 32px; height: 32px; border-radius: 50%; }

        .user-card-dropdown {
            display: none;
            position: absolute;
            top: 55px;
            right: 0;
            width: 270px;
            background: #FFFFFF;
            border-radius: 20px;
            padding: 24px 20px 20px 20px;
            text-align: center;
            color: #333;
            z-index: 3000;
            box-shadow: 2px 4px 15px rgba(0, 0, 0, 0.2);
        }

        .user-card-dropdown.active { display: block; }
        .role-badge { background: #D1D5DB; color: #374151; font-size: 11px; padding: 3px 10px; border-radius: 12px; }
        
        .user-card-menu-link {
            display: block;
            padding: 12px 0;
            text-decoration: none;
            color: #000000;
            font-size: 16px;
            font-weight: 800;
            text-align: center;
            transition: background-color 0.2s;
        }

        .user-card-menu-link:hover {
            background-color: #F3F4F6;
        }

        .print-document-title {
            display: none;
        }

        .btn-keluar {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 140px;
            padding: 8px 16px;
            border: 2px solid #FF0000;
            color: #FF0000;
            background: #FFFFFF;
            border-radius: 25px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            margin: 0 auto;
            transition: all 0.2s;
        }
        
        .btn-keluar:hover {
            background-color: #FF0000;
            color: #FFFFFF;
        }

        /* MAIN LAYOUT */
        .app-body {
            display: flex;
            padding-top: 65px; 
            height: 100vh;
            width: 100vw;
            overflow: hidden;
        }

        /*  SIDEBAR STICKY */
        .sidebar {
            width: 260px;
            background-color: #074768;
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            transition: width 0.3s ease;
            flex-shrink: 0;
            padding-top: 15px;
            position: sticky;
            top: 65px;
            height: calc(100vh - 65px);
            overflow-y: auto;
        }

        .nav-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 22px;
            color: #FFFFFF;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            height: 54px;
            width: 100%;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            transition: background 0.2s;
        }
        .nav-item-content { display: flex; align-items: center; gap: 16px; }
        .nav-item i.nav-icon { font-size: 18px; width: 24px; text-align: center; flex-shrink: 0; }
        .nav-item:hover, .nav-item.active { background-color: rgba(255, 255, 255, 0.12); }

        .dropdown-menu-sidebar {
            display: none;
            background-color: #04354E;
            border-radius: 10px;
            margin: 8px 12px;
            box-shadow: 2px 4px 5px 2px rgba(0, 0, 0, 0.25);
            overflow: hidden;
        }
        .dropdown-menu-sidebar.active { display: block; }
        .dropdown-menu-sidebar a {
            display: flex; align-items: center; gap: 12px; padding: 12px 18px; color: #FFFFFF;
            text-decoration: none; font-size: 13px; border-bottom: 1px solid rgba(255,255,255,0.05);
            white-space: nowrap;
        }
        .dropdown-menu-sidebar a:hover,
        .dropdown-menu-sidebar a.active { background-color: rgba(255, 255, 255, 0.12); }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            padding: 28px 32px;
            transition: all 0.3s ease;
            min-width: 0;
            height: calc(100vh - 65px);
            overflow-y: auto;
            overflow-x: hidden;
        }

        .scrollable-table-container {
            cursor: grab;
            max-height: calc(100vh - 220px) !important;
            overflow-y: auto !important;
            overflow-x: auto !important;
        }

        .scrollable-table-container.is-dragging {
            cursor: grabbing !important;
            user-select: none;
        }

        .workspace-tabs {
            margin-bottom: 20px;
        }

        .workspace-tabs .nav-tabs {
            border-bottom: 1px solid #CBD5E1;
            gap: 6px;
        }

        .workspace-tabs .nav-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #F1F5F9;
            border: 1px solid #CBD5E1;
            border-radius: 6px 6px 0 0;
            color: #64748B;
            font-size: 13px;
            font-weight: 700;
            padding: 8px 16px;
            text-decoration: none;
        }

        .workspace-tabs .nav-link:hover {
            background: #E2E8F0;
            color: #1F2937;
        }

        .workspace-tabs .nav-link.active {
            background: #FFFFFF;
            border-color: #CBD5E1;
            border-bottom: 1px solid #FFFFFF;
            color: #1F2937;
        }

        .workspace-tab-close {
            align-items: center;
            background: transparent;
            border: 0;
            color: #6B7280;
            cursor: pointer;
            display: inline-flex;
            font-size: 14px;
            justify-content: center;
            margin-left: 8px;
            padding: 0;
        }

        .workspace-tab-close:hover {
            color: #B91C1C;
        }

        .workspace-tab-close.is-last-tab {
            display: none !important;
        }

        #workspaceTabList {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: wrap !important;
        }

        #workspaceTabList > .nav-item {
            display: flex !important;
            flex: 0 0 auto !important;
            flex-direction: row !important;
            width: auto !important;
            height: auto !important;
            padding: 0 !important;
        }

        .workspace-tab-pane {
            display: none;
        }

        .workspace-tab-pane.active {
            display: block;
        }

        .tab-content-pane {
            display: none;
        }

        .tab-content-pane.active {
            display: block;
        }

        .d-none {
            display: none !important;
        }

        /* STATE COLLAPSED */
        body.sidebar-collapsed .brand-container {
            width: 70px;
            padding-left: 12px;
        }

        body.sidebar-collapsed .logo-atmi {
            opacity: 0;
            pointer-events: none;
            width: 0;
        }

        body.sidebar-collapsed .sidebar {
            width: 70px;
        }

        body.sidebar-collapsed .sidebar .menu-text,
        body.sidebar-collapsed .sidebar .chevron-icon,
        body.sidebar-collapsed .sidebar .dropdown-menu-sidebar {
            display: none !important;
        }

        body.sidebar-collapsed .sidebar .nav-item {
            justify-content: center;
            padding: 0;
        }

        body.sidebar-collapsed .sidebar .nav-item-content {
            gap: 0;
            justify-content: center;
            width: 100%;
        }

        @media print {
            html,
            body,
            .app-body,
            .main-content,
            #workspaceShell,
            #workspace-content-wrapper,
            .workspace-tab-pane.active,
            .tab-content-pane.active,
            .workspace-page-content {
                width: auto !important;
                height: auto !important;
                min-height: 0 !important;
                overflow: visible !important;
            }

            body,
            .app-body {
                display: block !important;
                padding: 0 !important;
                background: #fff !important;
            }

            .main-content {
                padding: 0 !important;
            }

            .topbar,
            .sidebar,
            .hamburger-btn,
            .workspace-tabs {
                display: none !important;
            }

            .scrollable-table-container,
            .table-container {
                max-height: none !important;
                height: auto !important;
                overflow: visible !important;
            }

            .print-document-title {
                display: block !important;
                margin: 0 0 8mm !important;
                color: #111827 !important;
                font-size: 18pt !important;
                font-weight: 800 !important;
                text-align: center !important;
            }

            .print-document-title p {
                margin: 2mm 0 0 !important;
                font-size: 9pt !important;
                font-weight: 400 !important;
            }
        }
    </style>
</head>
<body>

    <!-- TOPBAR FIXED -->
    <header class="topbar">
        <div class="topbar-left">
            <div class="brand-container">
                <img src="{{ asset('images/logo-atmi.png') }}" alt="Logo Politeknik ATMI" class="logo-atmi">
            </div>
            <button class="hamburger-btn" onclick="toggleSidebarCollapse()" title="Tarik/Perluas Sidebar">
                <i class="fa-solid fa-bars"></i>
            </button>
        </div>
        
        <!-- USER PROFILE -->
        @php($currentUser = auth()->user())
        <div class="user-profile-btn" onclick="toggleUserDropdown(event)">
            <img src="https://ui-avatars.com/api/?name={{ rawurlencode($currentUser->nama) }}&background=random" class="user-avatar" alt="Avatar {{ $currentUser->nama }}">
            <span>{{ $currentUser->nama }}</span>
            <!-- USER CARD MODAL  -->
            <div class="user-card-dropdown" id="userCard">
                <div style="text-align: center; margin-bottom: 12px;">
                    <img src="https://ui-avatars.com/api/?name={{ rawurlencode($currentUser->nama) }}&background=09354C&color=fff" style="width:60px; height:60px; border-radius:50%; margin-bottom:8px;" alt="Avatar {{ $currentUser->nama }}">
                    <h3 style="font-size:20px; font-weight:800; color:#000000; margin-bottom:4px;">{{ $currentUser->nama }}</h3>
                    <span class="role-badge" style="font-size:12px; padding:4px 12px; background:#C4C4C4; color:#FFFFFF; font-weight:600;">{{ $currentUser->peran }}</span>
                </div>

                <hr style="margin: 0 -20px; border: none; border-top: 1px solid #E5E7EB;">
                  @can('manage-users')
                  <a href="{{ route('users.index') }}" class="user-card-menu-link">
                        Kelola Pengguna
                  </a>
                  @endcan

                <!-- RIWAYAT AKTIVITAS -->
                <a href="{{ url('/log-activity') }}" class="user-card-menu-link">
                    Riwayat Aktivitas
                </a>

                <hr style="margin: 0 -20px 16px -20px; border: none; border-top: 1px solid #E5E7EB;">

                <!-- KELUAR -->
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-keluar">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- CONTAINER UTAMA -->
    <div class="app-body">
        <!-- SIDEBAR VERTIKAL -->
        <aside class="sidebar" id="sidebar">
            <a href="{{ url('/dashboard') }}" data-workspace-tab="dashboard" class="nav-item workspace-nav-link {{ request()->is('dashboard*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <i class="fa-solid fa-house nav-icon"></i>
                    <span class="menu-text">Dashboard</span>
                </div>
            </a>

            <a href="{{ url('/coa') }}" data-workspace-tab="coa" class="nav-item workspace-nav-link {{ request()->is('coa*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <i class="fa-solid fa-database nav-icon"></i>
                    <span class="menu-text">Chart of Accounts</span>
                </div>
            </a>

            @can('access-input-pages')
                <a href="{{ url('/anggaran') }}" data-workspace-tab="anggaran" class="nav-item workspace-nav-link {{ request()->is('anggaran*') ? 'active' : '' }}">
                    <div class="nav-item-content">
                        <i class="fa-solid fa-file-pen nav-icon"></i>
                        <span class="menu-text">Input Anggaran</span>
                    </div>
                </a>

                <a href="{{ url('/transaksi') }}" data-workspace-tab="transaksi" class="nav-item workspace-nav-link {{ request()->is('transaksi*') ? 'active' : '' }}">
                    <div class="nav-item-content">
                        <i class="fa-solid fa-arrow-right-arrow-left nav-icon"></i>
                        <span class="menu-text">Input Transaksi</span>
                    </div>
                </a>
            @endcan

            @can('manage-anggaran')
                <a href="{{ route('business-lines.index') }}" data-workspace-tab="business-lines" class="nav-item workspace-nav-link {{ request()->is('pengaturan/lini-usaha*') ? 'active' : '' }}">
                    <div class="nav-item-content">
                        <i class="fa-solid fa-diagram-project nav-icon"></i>
                        <span class="menu-text">Pemetaan COA &amp; Lini Usaha</span>
                    </div>
                </a>
            @endcan

            <a href="{{ url('/buku-kas') }}" data-workspace-tab="buku-kas" class="nav-item workspace-nav-link {{ request()->is('buku-kas*') ? 'active' : '' }}">
                <div class="nav-item-content">
                    <i class="fa-solid fa-book nav-icon"></i>
                    <span class="menu-text">Buku Kas & Bank</span>
                </div>
            </a>
            
            <div id="laporanDropdownToggle" class="nav-item {{ request()->is('laporan*') ? 'active' : '' }}" onclick="toggleLaporanDropdown(event)" aria-controls="laporanDropdown" aria-expanded="{{ request()->is('laporan*') ? 'true' : 'false' }}">
                <div class="nav-item-content">
                    <i class="fa-solid fa-square-poll-vertical nav-icon"></i>
                    <span class="menu-text">Laporan Keuangan</span>
                </div>
                <i class="fa-solid fa-chevron-down chevron-icon" style="font-size: 12px;"></i>
            </div>

            <div class="dropdown-menu-sidebar{{ request()->is('laporan*') ? ' active' : '' }}" id="laporanDropdown">
                <a href="{{ url('laporan/laba-rugi') }}" data-workspace-tab="laba-rugi" class="workspace-nav-link{{ request()->is('laporan/laba-rugi*') ? ' active' : '' }}"><span class="menu-text">Laporan Laba Rugi</span></a>
                <a href="{{ url('laporan/neraca') }}" data-workspace-tab="neraca" class="workspace-nav-link{{ request()->is('laporan/neraca*') ? ' active' : '' }}"><span class="menu-text">Laporan Neraca</span></a>
                <a href="{{ url('laporan/rab') }}" data-workspace-tab="rab" class="workspace-nav-link{{ request()->is('laporan/rab*') ? ' active' : '' }}"><span class="menu-text">Laporan Rekap RAB</span></a>
            </div>
        </aside>

        <main class="main-content">
            <section id="workspaceShell" data-active-workspace="{{ $activeWorkspace ?? '' }}" data-workspace-mode="{{ $isStandalonePage ? 'standalone' : 'tabs' }}">
                @unless ($isStandalonePage)
                <div class="workspace-tabs">
                    <ul id="workspaceTabList" class="nav nav-tabs list-unstyled" role="tablist" style="display: flex !important; flex-direction: row !important; flex-wrap: wrap !important; gap: 8px; list-style: none; padding: 0; margin-bottom: 15px;">
                    </ul>
                </div>
                @endunless
                <div id="workspace-content-wrapper">
                    <div id="content-{{ $activeWorkspace ?? 'default' }}" class="tab-content-pane active" data-workspace-pane="{{ $activeWorkspace ?? 'default' }}">
                        <div class="workspace-page-content">
                            @yield('content')
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script>
        function toggleSidebarCollapse() {
            document.body.classList.toggle('sidebar-collapsed');
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 310);
        }

        function toggleUserDropdown(event) {
            event.stopPropagation();
            document.getElementById('userCard').classList.toggle('active');
        }

        function toggleLaporanDropdown(event) {
            event.stopPropagation();
            if (!document.body.classList.contains('sidebar-collapsed')) {
                const dropdown = document.getElementById('laporanDropdown');
                const toggle = document.getElementById('laporanDropdownToggle');
                const isOpen = dropdown.classList.toggle('active');
                toggle.setAttribute('aria-expanded', String(isOpen));
            }
        }

        document.addEventListener('click', function (event) {
            const dropdown = document.getElementById('laporanDropdown');
            const toggle = document.getElementById('laporanDropdownToggle');
            if (!dropdown.contains(event.target) && !toggle.contains(event.target)) {
                dropdown.classList.remove('active');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
        
        window.addEventListener('click', function() {
            document.getElementById('userCard').classList.remove('active');
        });

        function initializeDragScroll(root) {
            const scope = root || document;
            scope.querySelectorAll('.scrollable-table-container:not([data-drag-scroll-ready])').forEach(function (container) {
                container.dataset.dragScrollReady = 'true';
            let isDragging = false;
            let startX = 0;
            let startScrollLeft = 0;

            container.addEventListener('mousedown', function (event) {
                if (event.button !== 0 || container.scrollWidth <= container.clientWidth) {
                    return;
                }

                isDragging = true;
                startX = event.pageX - container.offsetLeft;
                startScrollLeft = container.scrollLeft;
                container.classList.add('is-dragging');
            });

            container.addEventListener('mouseleave', function () {
                isDragging = false;
                container.classList.remove('is-dragging');
            });

            container.addEventListener('mouseup', function () {
                isDragging = false;
                container.classList.remove('is-dragging');
            });

            container.addEventListener('mousemove', function (event) {
                if (!isDragging) {
                    return;
                }

                event.preventDefault();
                const currentX = event.pageX - container.offsetLeft;
                container.scrollLeft = startScrollLeft - (currentX - startX);
            });
            });
        }

        initializeDragScroll(document);

        const workspaceShell = document.getElementById('workspaceShell');
        if (workspaceShell.dataset.workspaceMode !== 'standalone') {
        const workspacePages = @json($pages);
        const workspaceTabList = document.getElementById('workspaceTabList');
        const workspaceContentWrapper = document.getElementById('workspace-content-wrapper');
        const initialWorkspace = workspaceShell.dataset.activeWorkspace;
        const workspaceStorageKey = 'simak-atmi-workspace-tabs';
        let savedWorkspaceState = { tabs: [], active: '' };
        try {
            const storedValue = sessionStorage.getItem(workspaceStorageKey);
            if (storedValue) {
                const parsedValue = JSON.parse(storedValue);
                if (Array.isArray(parsedValue.tabs)) {
                    savedWorkspaceState = parsedValue;
                }
            }
        } catch (error) {
            console.warn('Tab workspace tersimpan tidak dapat dibaca:', error);
        }
        const workspaceCache = new Map(initialWorkspace ? [[initialWorkspace, true]] : []);
        const workspaceLoading = new Map();

        function persistWorkspaceTabs() {
            const tabs = Array.from(workspaceTabList.querySelectorAll('[data-workspace-tab-item]'))
                .map(item => item.dataset.workspaceTabItem);
            try {
                sessionStorage.setItem(workspaceStorageKey, JSON.stringify({
                    tabs,
                    active: workspaceShell.dataset.activeWorkspace,
                }));
            } catch (error) {
                console.warn('Tab workspace tidak dapat disimpan:', error);
            }
        }

        function workspacePane(key) {
            return document.getElementById(`content-${key}`);
        }

        function workspacePage(key) {
            return workspacePages.find(page => page.id === key);
        }

        function createWorkspaceTab(key, url) {
            const page = workspacePage(key) || { id: key, title: key, url: url };
            const item = document.createElement('li');
            item.className = 'nav-item m-0 p-0 workspace-tab-item';
            item.dataset.workspaceTabItem = key;
            item.setAttribute('role', 'presentation');
            item.innerHTML = `
                <a class="nav-link" href="${url}" data-workspace-tab-link="${key}" role="tab">
                    <span>${page.title}</span>
                    <button type="button" class="workspace-tab-close" data-close-workspace-tab="${key}" aria-label="Tutup tab ${page.title}">×</button>
                </a>
            `;
            workspaceTabList.appendChild(item);
            updateLastTabCloseButton();
            persistWorkspaceTabs();
            item.querySelector('[data-workspace-tab-link]').addEventListener('click', function (event) {
                event.preventDefault();
                loadWorkspaceTab(key, url).catch(reportWorkspaceLoadError);
            });
            item.querySelector('[data-close-workspace-tab]').addEventListener('click', closeWorkspaceTab);
            return item;
        }

        function createWorkspacePane(key) {
            const pane = document.createElement('div');
            pane.id = `content-${key}`;
            pane.className = 'tab-content-pane';
            pane.dataset.workspacePane = key;
            workspaceContentWrapper.appendChild(pane);
            return pane;
        }

        function executeWorkspaceScripts(container) {
            container.querySelectorAll('script').forEach(function (oldScript) {
                const script = document.createElement('script');
                Array.from(oldScript.attributes).forEach(attribute => script.setAttribute(attribute.name, attribute.value));
                script.textContent = oldScript.textContent;
                oldScript.replaceWith(script);
            });
        }

        function activateWorkspaceTab(key) {
            document.querySelectorAll('[data-workspace-tab-item]').forEach(item => {
                item.classList.remove('d-none');
            });
            document.querySelectorAll('.workspace-nav-link').forEach(link => {
                link.classList.toggle('active', link.dataset.workspaceTab === key);
            });
            const laporanDropdown = document.querySelector('#laporanDropdown');
            const laporanLink = document.querySelector('#laporanDropdownToggle');
            if (laporanLink) {
                const isReportActive = ['laba-rugi', 'neraca', 'rab'].includes(key);
                laporanLink.classList.toggle('active', isReportActive);
                laporanDropdown.classList.toggle('active', isReportActive);
                laporanLink.setAttribute('aria-expanded', String(isReportActive));
            }
            document.querySelectorAll('[data-workspace-tab-link]').forEach(link => {
                link.classList.toggle('active', link.dataset.workspaceTabLink === key);
            });
            workspaceContentWrapper.querySelectorAll('.tab-content-pane').forEach(pane => {
                pane.classList.toggle('active', pane.dataset.workspacePane === key);
            });
            workspaceShell.dataset.activeWorkspace = key;
            const page = workspacePage(key);
            if (page) {
                const pageUrl = new URL(page.url, window.location.href);
                const currentUrl = new URL(window.location.href);
                const historyState = Object.assign({}, window.history.state || {}, { workspace: key });
                if (pageUrl.pathname === currentUrl.pathname) {
                    window.history.replaceState(historyState, '');
                } else {
                    window.history.replaceState(historyState, '', pageUrl.href);
                }
            }
            persistWorkspaceTabs();
        }

        function updateLastTabCloseButton() {
            const tabs = workspaceTabList.querySelectorAll('[data-workspace-tab-item]');
            tabs.forEach(item => {
                const closeButton = item.querySelector('[data-close-workspace-tab]');
                if (closeButton) {
                    closeButton.classList.toggle('is-last-tab', tabs.length <= 1);
                }
            });
        }

        async function loadWorkspaceTab(key, url, shouldActivate = true) {
            let pane = workspacePane(key);
            if (!pane) {
                createWorkspaceTab(key, url);
                pane = createWorkspacePane(key);
            }

            if (shouldActivate) {
                activateWorkspaceTab(key);
            }
            if (workspaceCache.has(key)) {
                return;
            }
            if (workspaceLoading.has(key)) {
                return workspaceLoading.get(key);
            }

            pane.innerHTML = '<div style="padding: 24px; color: #6B7280;">Memuat halaman...</div>';
            const request = fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`Gagal memuat halaman (${response.status}).`);
                    }
                    return response.text();
                })
                .then(html => {
                    const documentParser = new DOMParser();
                    const parsedDocument = documentParser.parseFromString(html, 'text/html');
                    const content = parsedDocument.querySelector('.workspace-page-content');
                    if (!content) {
                        throw new Error('Konten workspace tidak ditemukan.');
                    }
                    pane.innerHTML = content.innerHTML;
                    workspaceCache.set(key, true);
                    executeWorkspaceScripts(pane);
                    initializeDragScroll(pane);
                })
                .catch(error => {
                    pane.innerHTML = `<div class="alert-error">${error.message}</div>`;
                    throw error;
                })
                .finally(() => workspaceLoading.delete(key));
            workspaceLoading.set(key, request);
            return request;
        }

        function reportWorkspaceLoadError(error) {
            console.error('Gagal memuat tab workspace:', error);
        }

        document.querySelectorAll('.workspace-nav-link').forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                const key = link.dataset.workspaceTab;
                loadWorkspaceTab(key, link.href).catch(reportWorkspaceLoadError);
            });
        });

        function closeWorkspaceTab(event) {
            event.preventDefault();
            event.stopPropagation();
            const tabs = workspaceTabList.querySelectorAll('[data-workspace-tab-item]');
            if (tabs.length <= 1) {
                return;
            }
            const button = event.currentTarget;
            const key = button.dataset.closeWorkspaceTab;
            const item = document.querySelector(`[data-workspace-tab-item="${key}"]`);
            const pane = workspacePane(key);
            const wasActive = workspaceShell.dataset.activeWorkspace === key;
            const remainingItems = Array.from(workspaceTabList.querySelectorAll('[data-workspace-tab-item]'))
                .filter(candidate => candidate.dataset.workspaceTabItem !== key);
            if (item) item.remove();
            if (pane) pane.remove();
            workspaceCache.delete(key);
            workspaceLoading.delete(key);
            if (wasActive && remainingItems.length > 0) {
                const nextItem = remainingItems[remainingItems.length - 1];
                activateWorkspaceTab(nextItem.dataset.workspaceTabItem);
            } else if (wasActive) {
                workspaceShell.dataset.activeWorkspace = '';
            }
            updateLastTabCloseButton();
            persistWorkspaceTabs();
        }

        document.querySelectorAll('[data-close-workspace-tab]').forEach(function (button) {
            button.addEventListener('click', closeWorkspaceTab);
        });

        const validSavedTabs = savedWorkspaceState.tabs.filter(key => workspacePage(key));
        const navigationEntries = window.performance && typeof window.performance.getEntriesByType === 'function'
            ? window.performance.getEntriesByType('navigation')
            : [];
        const pageWasReloaded = navigationEntries.length > 0 && navigationEntries[0].type === 'reload';
        const storedHistoryWorkspace = window.history.state && window.history.state.workspace;
        const historyWorkspace = workspacePage(storedHistoryWorkspace) ? storedHistoryWorkspace : '';
        const savedActiveWorkspace = validSavedTabs.includes(savedWorkspaceState.active)
            ? savedWorkspaceState.active
            : validSavedTabs[0];
        const activeWorkspace = pageWasReloaded && validSavedTabs.length > 0
            ? (validSavedTabs.includes(historyWorkspace) ? historyWorkspace : savedActiveWorkspace)
            : (historyWorkspace || initialWorkspace || savedActiveWorkspace);
        const workspacesToRestore = pageWasReloaded && validSavedTabs.length > 0
            ? validSavedTabs
            : [...new Set([...validSavedTabs, initialWorkspace].filter(key => workspacePage(key)))];

        if (activeWorkspace) {
            const activePage = workspacePage(activeWorkspace);
            if (activePage && !workspacePane(activeWorkspace)) {
                createWorkspaceTab(activeWorkspace, activePage.url);
                createWorkspacePane(activeWorkspace);
                loadWorkspaceTab(activeWorkspace, activePage.url, false).catch(reportWorkspaceLoadError);
            } else if (activePage && !workspaceTabList.querySelector(`[data-workspace-tab-item="${activeWorkspace}"]`)) {
                createWorkspaceTab(activeWorkspace, activePage.url);
            }

            workspacesToRestore.forEach(key => {
                if (key === activeWorkspace || workspacePane(key)) {
                    return;
                }
                const page = workspacePage(key);
                loadWorkspaceTab(key, page.url, false).catch(reportWorkspaceLoadError);
            });

            if (workspacePane(activeWorkspace)) {
                const initialItem = workspaceTabList.querySelector(`[data-workspace-tab-item="${activeWorkspace}"]`);
                initialItem.classList.remove('d-none');
                initialItem.querySelector('[data-workspace-tab-link]').classList.add('active');
                activateWorkspaceTab(activeWorkspace);
                updateLastTabCloseButton();
            }
        }
        }
    </script>
</body>
</html>