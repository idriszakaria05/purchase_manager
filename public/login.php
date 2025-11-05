<?php
// public/login.php
require_once '../src/auth.php';

if (Auth::check()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$showRegister = isset($_GET['register']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['login'])) {
        // Proses login
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        if (Auth::login($username, $password)) {
            header('Location: index.php');
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    } elseif (isset($_POST['register'])) {
        // Proses registrasi
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validasi
        if (empty($username) || empty($password)) {
            $error = 'Username dan password harus diisi!';
        } elseif ($password !== $confirm_password) {
            $error = 'Password dan konfirmasi password tidak cocok!';
        } elseif (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } else {
            $result = Auth::register($username, $password, '', '');
            if ($result['success']) {
                $success = $result['message'];
                $showRegister = false;
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Get theme from cookie or default to light
$theme = isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Ztech Management</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            color: #fff;
        }

        body{
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #0c0c2e 0%, #1a1a3e 50%, #252552 100%);
        }

        .container{
            position: relative;
            width: 750px;
            height: 450px;
            border: 2px solid #00f3ff;
            box-shadow: 0 0 25px #0066ff, 0 0 50px #00f3ff;
            overflow: hidden;
            background: rgba(10, 15, 40, 0.8);
            backdrop-filter: blur(10px);
        }

        .container .form-box{
            position: absolute;
            top: 0;
            width: 50%;
            height: 100%;
            display: flex;
            justify-content: center;
            flex-direction: column;
        }

        .form-box.Login{
            left: 0;
            padding: 0 40px;
        }

        .form-box.Login .animation{
            transform: translateX(0%);
            transition: .7s;
            opacity: 1;
            transition-delay: calc(.1s * var(--S));
        }

        .container.active .form-box.Login .animation{
            transform: translateX(-120%);
            opacity: 0;
            transition-delay: calc(.1s * var(--D));
        }

        .form-box.Register{
            right: 0;
            padding: 0 60px;
        }

        .form-box.Register .animation{
            transform: translateX(120%);
            transition: .7s ease;
            opacity: 0;
            filter: blur(10px);
            transition-delay: calc(.1s * var(--S));
        }

        .container.active .form-box.Register .animation{
            transform: translateX(0%);
            opacity: 1;
            filter: blur(0px);
            transition-delay: calc(.1s * var(--li));
        }

        .form-box h2{
            font-size: 32px;
            text-align: center;
            background: linear-gradient(45deg, #00f3ff, #0066ff, #00aaff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 0 10px rgba(0, 243, 255, 0.3);
        }

        .form-box .input-box{
            position: relative;
            width: 100%;
            height: 50px;
            margin-top: 25px;
        }

        .input-box input{
            width: 100%;
            height: 100%;
            background: transparent;
            border: none;
            outline: none;
            font-size: 16px;
            color: #fff;
            font-weight: 600;
            border-bottom: 2px solid #00aaff;
            padding-right: 23px;
            transition: .5s;
        }

        .input-box input:focus,
        .input-box input:valid{
            border-bottom: 2px solid #00f3ff;
            box-shadow: 0 2px 10px rgba(0, 243, 255, 0.3);
        }

        .input-box label{
            position: absolute;
            top: 50%;
            left: 0;
            transform: translateY(-50%);
            font-size: 16px;
            color: #00aaff;
            transition: .5s;
        }

        .input-box input:focus ~ label,
        .input-box input:valid ~ label{
            top: -5px;
            color: #00f3ff;
            text-shadow: 0 0 8px rgba(0, 243, 255, 0.5);
        }

        .input-box box-icon{
            position: absolute;
            top: 50%;
            right: 0;
            font-size: 18px;
            transform: translateY(-50%);
            color: #00aaff;
        }

        .input-box input:focus ~ box-icon,
        .input-box input:valid ~ box-icon{
            color: #00f3ff;
        }

        .btn{
            position: relative;
            width: 100%;
            height: 45px;
            background: transparent;
            border-radius: 40px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            border: 2px solid #00f3ff;
            overflow: hidden;
            z-index: 1;
            color: #fff;
            transition: all 0.3s ease;
        }

        .btn::before{
            content: "";
            position: absolute;
            height: 300%;
            width: 100%;
            background: linear-gradient(135deg, #0066ff, #00f3ff, #0066ff, #00aaff);
            top: -100%;
            left: 0;
            z-index: -1;
            transition: .5s;
        }

        .btn:hover:before{
            top: 0;
        }

        .btn:hover {
            box-shadow: 0 0 15px #00f3ff, 0 0 30px #0066ff;
            transform: translateY(-2px);
        }

        .regi-link{
            font-size: 14px;
            text-align: center;
            margin: 20px 0 10px;
        }

        .regi-link a{
            text-decoration: none;
            color: #00f3ff;
            font-weight: 600;
            cursor: pointer;
            text-shadow: 0 0 8px rgba(0, 243, 255, 0.5);
            transition: all 0.3s ease;
        }

        .regi-link a:hover{
            text-decoration: underline;
            color: #00aaff;
            text-shadow: 0 0 12px rgba(0, 243, 255, 0.8);
        }

        .info-content{
            position: absolute;
            top: 0;
            height: 100%;
            width: 50%;
            display: flex;
            justify-content: center;
            flex-direction: column;
        }

        .info-content.Login{
            right: 0;
            text-align: right;
            padding: 0 40px 60px 150px;
        }

        .info-content.Login .animation{
            transform: translateX(0);
            transition: .7s ease;
            transition-delay: calc(.1s * var(--S));
            opacity: 1;
            filter: blur(0px);
        }

        .container.active .info-content.Login .animation{
            transform: translateX(120%);
            opacity: 0;
            filter: blur(10px);
            transition-delay: calc(.1s * var(--D));
        }

        .info-content.Register{
            left: 0;
            text-align: left;
            padding: 0 150px 60px 38px;
            pointer-events: none;
        }

        .info-content.Register .animation{
            transform: translateX(-120%);
            transition: .7s ease;
            opacity: 0;
            filter: blur(10PX);
            transition-delay: calc(.1s * var(--S));
        }

        .container.active .info-content.Register .animation{
            transform: translateX(0%);
            opacity: 1;
            filter: blur(0);
            transition-delay: calc(.1s * var(--li));
        }

        .info-content h2{
            text-transform: uppercase;
            font-size: 36px;
            line-height: 1.3;
            background: linear-gradient(45deg, #00f3ff, #0066ff, #00aaff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 0 15px rgba(0, 243, 255, 0.4);
        }

        .info-content p{
            font-size: 16px;
            color: #a0d2ff;
            text-shadow: 0 0 5px rgba(0, 170, 255, 0.3);
        }

        .container .curved-shape{
            position: absolute;
            right: 0;
            top: -5px;
            height: 600px;
            width: 850px;
            background: linear-gradient(45deg, #0c0c2e, #0066ff, #00f3ff);
            transform: rotate(10deg) skewY(40deg);
            transform-origin: bottom right;
            transition: 1.5s ease;
            transition-delay: 1.6s;
        }

        .container.active .curved-shape{
            transform: rotate(0deg) skewY(0deg);
            transition-delay: .5s;
        }

        .container .curved-shape2{
            position: absolute;
            left: 250px;
            top: 100%;
            height: 700px;
            width: 850px;
            background: #0c0c2e;
            border-top: 3px solid #00f3ff;
            transform: rotate(0deg) skewY(0deg);
            transform-origin: bottom left;
            transition: 1.5s ease;
            transition-delay: .5s;
        }

        .container.active .curved-shape2{
            transform: rotate(-11deg) skewY(-41deg);
            transition-delay: 1.2s;
        }

        /* Alert styles */
        .alert {
            position: absolute;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            z-index: 1000;
            max-width: 400px;
            width: 90%;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid;
        }

        .alert-danger {
            background: rgba(255, 0, 85, 0.9);
            border-color: #ff0055;
            color: #fff;
            box-shadow: 0 0 15px rgba(255, 0, 85, 0.5);
        }

        .alert-success {
            background: rgba(0, 255, 170, 0.9);
            border-color: #00ffaa;
            color: #fff;
            box-shadow: 0 0 15px rgba(0, 255, 170, 0.5);
        }

        /* Password requirements text */
        .password-hint {
            font-size: 12px;
            color: #00f3ff;
            margin-top: 5px;
            text-align: center;
            text-shadow: 0 0 5px rgba(0, 243, 255, 0.5);
        }

        /* Dark mode compatibility */
        [data-theme="light"] body {
            background: linear-gradient(135deg, #e6f7ff 0%, #cce7ff 50%, #99d6ff 100%);
        }

        [data-theme="light"] .container {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid #0066ff;
            box-shadow: 0 0 25px rgba(0, 102, 255, 0.3), 0 0 50px rgba(0, 243, 255, 0.2);
        }

        [data-theme="light"] .input-box input {
            color: #0066cc;
            border-bottom: 2px solid #0066ff;
        }

        [data-theme="light"] .input-box label {
            color: #0066cc;
        }

        [data-theme="light"] .info-content p {
            color: #0066cc;
        }

        [data-theme="light"] .container .curved-shape2 {
            background: #e6f7ff;
        }

        [data-theme="light"] .regi-link a {
            color: #0066ff;
        }

        [data-theme="light"] .password-hint {
            color: #0066cc;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .container {
                width: 95%;
                height: auto;
                min-height: 500px;
            }
            
            .form-box.Login,
            .form-box.Register {
                padding: 0 20px;
            }
            
            .info-content.Login {
                padding: 0 20px 40px 80px;
            }
            
            .info-content.Register {
                padding: 0 80px 40px 20px;
            }
            
            .form-box h2 {
                font-size: 28px;
            }
            
            .info-content h2 {
                font-size: 28px;
            }
        }

        /* Glow effects */
        .container::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, #00f3ff, #0066ff, #00aaff, #00f3ff);
            z-index: -1;
            border-radius: inherit;
            animation: glow 3s ease-in-out infinite;
            opacity: 0.7;
        }

        @keyframes glow {
            0%, 100% {
                filter: blur(20px);
                opacity: 0.7;
            }
            50% {
                filter: blur(30px);
                opacity: 0.4;
            }
        }
    </style>
</head>
<body>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div class="container <?php echo $showRegister ? 'active' : ''; ?>">
        <div class="curved-shape"></div>
        <div class="curved-shape2"></div>
        
        <!-- Login Form -->
        <div class="form-box Login">
            <h2 class="animation" style="--D:0; --S:21">Login</h2>
            <form method="POST" action="">
                <input type="hidden" name="login" value="1">
                <div class="input-box animation" style="--D:1; --S:22">
                    <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                    <label>Username</label>
                    <box-icon type='solid' name='user' color="#00aaff"></box-icon>
                </div>

                <div class="input-box animation" style="--D:2; --S:23">
                    <input type="password" name="password" required>
                    <label>Password</label>
                    <box-icon name='lock-alt' type='solid' color="#00aaff"></box-icon>
                </div>

                <div class="input-box animation" style="--D:3; --S:24">
                    <button class="btn" type="submit">Login</button>
                </div>

                <div class="regi-link animation" style="--D:4; --S:25">
                    <p>Don't have an account? <br> <a href="#" class="SignUpLink">Sign Up</a></p>
                </div>
            </form>
        </div>

        <!-- Login Info Content -->
        <div class="info-content Login">
            <h2 class="animation" style="--D:0; --S:20">WELCOME BACK!</h2>
            <p class="animation" style="--D:1; --S:21">We are happy to have you with us again. If you need anything, we are here to help.</p>
        </div>

        <!-- Register Form - SIMPLIFIED (TANPA EMAIL) -->
        <div class="form-box Register">
            <h2 class="animation" style="--li:17; --S:0">Register</h2>
            <form method="POST" action="">
                <input type="hidden" name="register" value="1">
                
                <div class="input-box animation" style="--li:18; --S:1">
                    <input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                    <label>Username</label>
                    <box-icon type='solid' name='user' color="#00aaff"></box-icon>
                </div>

                <div class="input-box animation" style="--li:19; --S:2">
                    <input type="password" name="password" required>
                    <label>Password</label>
                    <box-icon name='lock-alt' type='solid' color="#00aaff"></box-icon>
                </div>
                <div class="password-hint animation" style="--li:19; --S:3">Minimal 6 karakter</div>

                <div class="input-box animation" style="--li:20; --S:4">
                    <input type="password" name="confirm_password" required>
                    <label>Confirm Password</label>
                    <box-icon name='lock-alt' type='solid' color="#00aaff"></box-icon>
                </div>

                <div class="input-box animation" style="--li:21; --S:5">
                    <button class="btn" type="submit">Register</button>
                </div>

                <div class="regi-link animation" style="--li:22; --S:6">
                    <p>Already have an account? <br> <a href="#" class="SignInLink">Sign In</a></p>
                </div>
            </form>
        </div>

        <!-- Register Info Content -->
        <div class="info-content Register">
            <h2 class="animation" style="--li:17; --S:0">WELCOME!</h2>
            <p class="animation" style="--li:18; --S:1">We're delighted to have you here. If you need any assistance, feel free to reach out.</p>
        </div>
    </div>

    <script src="https://unpkg.com/boxicons@2.1.4/dist/boxicons.js"></script>
    <script>
        // JavaScript untuk toggle antara Login dan Register
        const container = document.querySelector('.container');
        const SignUpLink = document.querySelector('.SignUpLink');
        const SignInLink = document.querySelector('.SignInLink');

        // Event listener untuk link Sign Up
        SignUpLink.addEventListener('click', (e) => {
            e.preventDefault();
            container.classList.add('active');
            
            // Update URL tanpa reload
            const url = new URL(window.location);
            url.searchParams.set('register', '1');
            window.history.pushState({}, '', url);
        });

        // Event listener untuk link Sign In
        SignInLink.addEventListener('click', (e) => {
            e.preventDefault();
            container.classList.remove('active');
            
            // Update URL tanpa reload
            const url = new URL(window.location);
            url.searchParams.delete('register');
            window.history.pushState({}, '', url);
        });

        // Handle URL parameters saat page load
        const urlParams = new URLSearchParams(window.location.search);
        const showRegister = urlParams.has('register');

        // Set initial state based on URL
        if (showRegister) {
            container.classList.add('active');
        }

        // Handle browser back/forward buttons
        window.addEventListener('popstate', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const showRegister = urlParams.has('register');
            if (showRegister) {
                container.classList.add('active');
            } else {
                container.classList.remove('active');
            }
        });

        // Theme management
        document.addEventListener('DOMContentLoaded', function() {
            const storedTheme = localStorage.getItem('theme') || 
                               (document.cookie.match(/theme=([^;]+)/) ? document.cookie.match(/theme=([^;]+)/)[1] : 'dark');
            document.documentElement.setAttribute('data-theme', storedTheme);
        });

        // Listen for theme changes from other pages
        window.addEventListener('themeChanged', function(event) {
            document.documentElement.setAttribute('data-theme', event.detail.theme);
            
            // Set cookie for persistence
            const date = new Date();
            date.setTime(date.getTime() + (365 * 24 * 60 * 60 * 1000));
            document.cookie = `theme=${event.detail.theme}; expires=${date.toUTCString()}; path=/`;
        });

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transition = 'opacity 0.5s ease';
                    setTimeout(() => alert.remove(), 500);
                }, 5000);
            });
        });

        // Form validation for password match
        document.addEventListener('DOMContentLoaded', function() {
            const registerForm = document.querySelector('.form-box.Register form');
            if (registerForm) {
                registerForm.addEventListener('submit', function(e) {
                    const password = this.querySelector('input[name="password"]').value;
                    const confirmPassword = this.querySelector('input[name="confirm_password"]').value;
                    
                    if (password !== confirmPassword) {
                        e.preventDefault();
                        alert('Password dan konfirmasi password tidak cocok!');
                    }
                });
            }
        });
    </script>
</body>
</html>