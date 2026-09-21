<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
        body { background-color: #F4F6F9; display: flex; flex-direction: column; min-height: 100vh; }

        .topbar {
            position: sticky; top: 0; z-index: 100;
            background-color: #09354C; height: 65px;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 24px; color: #FFFFFF;
        }

        .topbar-left { display: flex; align-items: center; gap: 20px; }
        .logo-atmi { height: 38px; }
        .hamburger-btn { background: none; border: none; color: white; cursor: pointer; font-size: 20px; }

        .user-profile-btn {
            display: flex; align-items: center; gap: 10px;
            padding: 6px 16px; border-radius: 23px; cursor: pointer;
            transition: background 0.2s; position: relative;
        }
        .user-profile-btn:hover { background-color: rgba(255, 255, 255, 0.2); }
        .user-avatar { width: 32px; height: 32px; border-radius: 50%; }

        .user-card-dropdown {
            display: none; position: absolute; top: 55px; right: 0;
            width: 260px; background: #FFFFFF; border-radius: 16px;
            padding: 24px; text-align: center; color: #333; z-index: 200;
            box-shadow: 2px 4px 5px 2px rgba(0, 0, 0, 0.25);
        }
        .user-card-dropdown.active { display: block; }
        .role-badge { background: #D1D5DB; color: #374151; font-size: 11px; padding: 3px 10px; border-radius: 12px; }
        
        .btn-keluar {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; margin-top: 15px; padding: 8px 16px;
            border: 1.5px solid #FF0000; color: #FF0000; background: none;
            border-radius: 20px; font-weight: 700; cursor: pointer; text-decoration: none;
        }

        .app-body { display: flex; flex: 1; }

        .sidebar {
            width: 260px; background-color: #074768; color: #FFFFFF;
            padding-top: 20px; display: flex; flex-direction: column;
        }
        .nav-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 24px; color: #FFFFFF; text-decoration: none;
            font-size: 14px; font-weight: 600; cursor: pointer;
        }
        .nav-item div { display: flex; align-items: center; gap: 12px; }
        .nav-item:hover, .nav-item.active { background-color: rgba(255,255,255,0.1); }

        .dropdown-menu-sidebar {
            display: none; background-color: #04354E; border-radius: 12px; margin: 5px 15px;
            box-shadow: 2px 4px 5px 2px rgba(0, 0, 0, 0.25); overflow: hidden;
        }
        .dropdown-menu-sidebar.active { display: block; }
        .dropdown-menu-sidebar a {
            display: flex; align-items: center; gap: 10px; padding: 12px 20px; color: #FFFFFF;
            text-decoration: none; font-size: 13px; border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .main-content { flex: 1; padding: 30px; }
    </style>
</head>
<body>

    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <button class="hamburger-btn"><i class="fa-solid fa-bars"></i></button>
            <img src="{{ asset('images/logo-atmi.png') }}" alt="Logo" class="logo-atmi">
        </div>
        
        <!-- USER PROFILE -->
        <div class="user-profile-btn" onclick="toggleUserDropdown()">
            <img src="https://ui-avatars.com/api/?name=Jane+Doe&background=random" class="user-avatar" alt="Avatar">
            <span>Jane Doe</span>

            <!-- USER CARD MODAL -->
            <div class="user-card-dropdown" id="userCard">
                <img src="https://ui-avatars.com/api/?name=Jane+Doe&background=09354C&color=fff" style="width:60px; height:60px; border-radius:50%; margin-bottom:10px;">
                <h4 style="font-size:16px; font-weight:700;">Jane Doe</h4>
                <span class="role-badge">Staff Finance</span>
                
                <hr style="margin: 15px 0; border: none; border-top: 1px solid #EEE;">
                
                @if(auth()->user()->role ?? 'admin' === 'admin')
                    <a href="#" style="display:block; text-decoration:none; color:#333; font-weight:600; margin-bottom:12px;">
                        <i class="fa-solid fa-user-gear" style="margin-right: 6px;"></i> Kelola Profil
                    </a>
                @endif

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-keluar">
                        <i class="fa-solid fa-right-from-bracket"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    <div class="app-body">
        <!-- SIDEBAR DENGAN ICON FONT AWESOME -->
        <aside class="sidebar">
            <a href="#" class="nav-item active">
                <div><i class="fa-solid fa-house"></i> Dashboard</div>
            </a>
            <a href="#" class="nav-item">
                <div><i class="fa-solid fa-database"></i> Chart of Accounts</div>
            </a>
            <a href="#" class="nav-item">
                <div><i class="fa-solid fa-file-pen"></i> Input Anggaran</div>
            </a>
            <a href="#" class="nav-item">
                <div><i class="fa-solid fa-arrow-right-arrow-left"></i> Input Transaksi</div>
            </a>
            <a href="#" class="nav-item">
                <div><i class="fa-solid fa-book"></i> Buku Kas & Bank</div>
            </a>
            
            <!-- DROPDOWN LAPORAN -->
            <div class="nav-item" onclick="toggleLaporanDropdown()">
                <div><i class="fa-solid fa-file-chart-column"></i> Laporan Keuangan</div>
                <i class="fa-solid fa-chevron-down" style="font-size: 12px;"></i>
            </div>
            <div class="dropdown-menu-sidebar" id="laporanDropdown">
                <a href="#"><i class="fa-solid fa-chart-line"></i> Laporan Laba Rugi</a>
                <a href="#"><i class="fa-solid fa-scale-balanced"></i> Laporan Neraca</a>
                <a href="#"><i class="fa-solid fa-list-check"></i> Laporan Rekap RAB</a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">
            @yield('content')
        </main>
    </div>

    <script>
        function toggleUserDropdown() {
            document.getElementById('userCard').classList.toggle('active');
        }
        function toggleLaporanDropdown() {
            document.getElementById('laporanDropdown').classList.toggle('active');
        }
    </script>
</body>
</html>