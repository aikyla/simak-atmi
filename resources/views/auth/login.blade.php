<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMAK ATMI - Login</title>

    <!-- Google Font: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body, html { width: 100%; min-height: 100vh; }

        .login-wrapper { display: flex; width: 100vw; min-height: 100vh; }

        /* BRANDING & GRADIENT */
        .left-panel {
            flex: 1;
            background: linear-gradient(180deg, #0D2A39 0%, #11415A 52%, #276A8C 100%);
            display: flex; flex-direction: column; justify-content: center; align-items: center;
            padding: 40px; text-align: center; color: #FFFFFF;
            overflow: hidden; 
        }

        .logo-img { max-width: 260px; height: auto; margin-bottom: 30px; }
        .system-title { font-size: 32px; font-weight: 800; letter-spacing: 1.5px; margin-bottom: 12px; }
        .system-subtitle { font-size: 18px; font-weight: 600; line-height: 1.4; max-width: 380px; }

        /* FORM LOGIN */
        .right-panel {
            flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: center;
            padding: 40px 20px; background-color: #FFFFFF;
            overflow: hidden;
        }

        .welcome-title { font-size: 28px; font-weight: 800; color: #000000; margin-bottom: 6px; }
        .welcome-subtitle { font-size: 15px; font-weight: 600; color: #000000; margin-bottom: 30px; }

        .card-form {
            width: 100%; max-width: 380px; border: 2px solid #E5E7EB; border-radius: 20px;
            padding: 32px 24px; background: #FFFFFF; box-shadow: 0px 4px 20px rgba(0, 0, 0, 0.03);
        }

        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #4B5563; margin-bottom: 6px; }

        .input-control {
            width: 100%; padding: 12px 14px; border: 1.5px solid #D1D5DB; border-radius: 8px;
            font-size: 14px; color: #1F2937; outline: none; transition: border-color 0.2s;
        }
        .input-control:focus { border-color: #11415A; }

        .remember-group { display: flex; align-items: center; justify-content: flex-end; gap: 6px; margin-bottom: 24px; }
        .remember-group input { cursor: pointer; width: 14px; height: 14px; }
        .remember-group label { font-size: 12px; font-weight: 500; color: #4B5563; cursor: pointer; }

        .btn-submit {
            width: 100%; padding: 12px; background-color: #FBAA19; color: #FFFFFF;
            font-size: 16px; font-weight: 800; border: none; border-radius: 25px; cursor: pointer;
            letter-spacing: 1px; transition: background-color 0.2s;
        }
        .btn-submit:hover { background-color: #e09613; }

        /* RESPONSIF MOBILE */
        @media (max-width: 850px) {
            .login-wrapper { flex-direction: column; }
            .left-panel { padding: 40px 20px; }
            .logo-img { max-width: 200px; margin-bottom: 20px; }
            .system-title { font-size: 26px; }
            .system-subtitle { font-size: 15px; }
            .right-panel { padding: 40px 20px; }
        }
    </style>
</head>
<body>

    <div class="login-wrapper">
        <div class="left-panel">
            <img src="{{ asset('images/logo-atmi.png') }}" alt="Logo Politeknik Industri ATMI" class="logo-img">
            <h1 class="system-title">SIMAK</h1>
            <p class="system-subtitle">Sistem Informasi Manajemen &<br>Akuntansi Keuangan</p>
        </div>

        <div class="right-panel">
            <h2 class="welcome-title">Selamat Datang!</h2>
            <p class="welcome-subtitle">Silakan masuk ke akun Anda.</p>

            <div class="card-form">
                @if ($errors->any())
                    <div style="color: #DC2626; font-size: 12px; margin-bottom: 12px; text-align: center;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST">
                    @csrf
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" class="input-control" placeholder="Masukkan username" value="{{ old('username') }}" required autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Sandi</label>
                        <input type="password" id="password" name="password" class="input-control" placeholder="Masukkan sandi" required>
                    </div>

                    <div class="remember-group">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Ingat Saya</label>
                    </div>

                    <button type="submit" class="btn-submit">MASUK</button>
                </form>
            </div>
        </div>
    </div>

</body>
</html>