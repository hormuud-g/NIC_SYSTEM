<?php
session_start();
include 'db.php';

// Set cookie name for remember me
define('REMEMBER_COOKIE_NAME', 'admin_remember');

$error = "";
$showRegisterLink = false;

// Check if there are any admin users in the database
$checkSql = "SELECT COUNT(*) as count FROM admins";
$checkResult = $conn->query($checkSql);
$adminCount = 0;

if ($checkResult) {
    $row = $checkResult->fetch_assoc();
    $adminCount = $row['count'];
    // Show register link only if there are no admin users
    $showRegisterLink = ($adminCount == 0);
}

// Check for remember me cookie
$rememberedUsername = '';
if (isset($_COOKIE[REMEMBER_COOKIE_NAME])) {
    $rememberedUsername = base64_decode($_COOKIE[REMEMBER_COOKIE_NAME]);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($username === '' || $password === '') {
        $error = "Please fill in all fields.";
    } else {
        $sql = "SELECT admin_id, username, password FROM admins WHERE username = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();

                if (password_verify($password, $row['password'])) {
                    $_SESSION['admin_id'] = $row['admin_id'];
                    $_SESSION['username'] = $row['username'];

                    // Handle remember me
                    if ($remember) {
                        $cookieValue = base64_encode($username);
                        setcookie(REMEMBER_COOKIE_NAME, $cookieValue, time() + (30 * 24 * 60 * 60), "/", "", false, true);
                    } else {
                        if (isset($_COOKIE[REMEMBER_COOKIE_NAME])) {
                            setcookie(REMEMBER_COOKIE_NAME, "", time() - 3600, "/");
                        }
                    }

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = "Incorrect username or  password.";
                }
            } else {
                $error = "Username or password  are incorrect.";
            }

            $stmt->close();
        } else {
            $error = "error occurred.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Secure Access</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Subtle geometric pattern overlay */
        .geometric-pattern {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(65, 137, 221, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.05) 0%, transparent 50%),
                linear-gradient(45deg, transparent 49%, rgba(65, 137, 221, 0.05) 50%, transparent 51%),
                linear-gradient(-45deg, transparent 49%, rgba(65, 137, 221, 0.05) 50%, transparent 51%);
            background-size: 400px 400px, 400px 400px, 80px 80px, 80px 80px;
            opacity: 0.6;
            z-index: 0;
        }

        .login-container {
            background: rgba(255, 255, 255, 0.95);
            width: 100%;
            max-width: 450px;
            border-radius: 20px;
            box-shadow: 
                0 15px 35px rgba(0, 0, 0, 0.2),
                0 5px 15px rgba(0, 0, 0, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
            overflow: hidden;
            animation: slideUp 0.6s ease-out;
            position: relative;
            z-index: 1;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        @keyframes slideUp {
            from { 
                opacity: 0; 
                transform: translateY(30px) scale(0.95); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0) scale(1); 
            }
        }

        .login-header {
            background: linear-gradient(135deg, #4189DD 0%, #2a69c2 100%);
            color: white;
            padding: 50px 30px 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-bottom: 3px solid rgba(255, 255, 255, 0.2);
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                linear-gradient(45deg, transparent 45%, rgba(255, 255, 255, 0.1) 50%, transparent 55%),
                linear-gradient(-45deg, transparent 45%, rgba(255, 255, 255, 0.1) 50%, transparent 55%);
            background-size: 60px 60px;
            animation: slide 20s linear infinite;
        }

        @keyframes slide {
            0% { background-position: 0 0; }
            100% { background-position: 60px 60px; }
        }

        .login-header::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 5%;
            right: 5%;
            height: 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            filter: blur(10px);
        }

        .header-content {
            position: relative;
            z-index: 2;
        }

        .somali-star {
            position: absolute;
            top: 20px;
            left: 20px;
            color: white;
            font-size: 24px;
            opacity: 0.8;
            animation: gentlePulse 3s ease-in-out infinite;
        }

        @keyframes gentlePulse {
            0%, 100% { transform: scale(1); opacity: 0.8; }
            50% { transform: scale(1.05); opacity: 1; }
        }

        .logo {
            font-size: 48px;
            margin-bottom: 20px;
            display: inline-block;
        }

        .logo-wrapper {
            display: inline-block;
            position: relative;
        }

        .logo-wrapper i {
            background: linear-gradient(135deg, white 0%, #f8fafc 100%);
            color: #4189DD;
            width: 90px;
            height: 90px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            border: 4px solid white;
            box-shadow: 
                0 10px 20px rgba(0, 0, 0, 0.2),
                inset 0 2px 4px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 1;
        }

        .logo-wrapper::before {
            content: '';
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            background: linear-gradient(135deg, #4189DD, #2a69c2);
            border-radius: 50%;
            z-index: 0;
            opacity: 0.3;
            filter: blur(10px);
        }

        .login-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: 700;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .login-header p {
            font-size: 16px;
            opacity: 0.9;
            font-weight: 300;
            max-width: 300px;
            margin: 0 auto;
            line-height: 1.5;
        }

        .login-form {
            padding: 40px 35px;
        }

        .form-title {
            text-align: center;
            color: #2d3748;
            margin-bottom: 30px;
            font-size: 18px;
            font-weight: 500;
            position: relative;
        }

        .form-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 3px;
            background: linear-gradient(to right, #4189DD, #2a69c2);
            border-radius: 2px;
        }

        .input-group {
            position: relative;
            margin-bottom: 25px;
        }

        .input-group i {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
            font-size: 18px;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .input-group input {
            width: 100%;
            padding: 16px 16px 16px 55px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: #f8fafc;
            color: #1e293b;
            font-weight: 400;
            position: relative;
        }

        .input-group input:focus {
            border-color: #4189DD;
            background: white;
            box-shadow: 
                0 0 0 4px rgba(65, 137, 221, 0.15),
                0 2px 10px rgba(65, 137, 221, 0.1);
            outline: none;
            transform: translateY(-1px);
        }

        .input-group input:focus + i {
            color: #4189DD;
            transform: translateY(-50%) scale(1.1);
        }

        .input-group input::placeholder {
            color: #94a3b8;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .remember-me {
            display: flex;
            align-items: center;
        }

        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-right: 10px;
            cursor: pointer;
            accent-color: #4189DD;
            border-radius: 4px;
            position: relative;
        }

        .remember-me label {
            color: #475569;
            font-weight: 500;
            cursor: pointer;
            user-select: none;
            font-size: 14px;
            transition: color 0.2s;
        }

        .remember-me:hover label {
            color: #1e293b;
        }

        .forgot-password {
            text-align: right;
        }

        .forgot-password a {
            color: #4189DD;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .forgot-password a:hover {
            color: #2a69c2;
            text-decoration: underline;
        }

        .error-message {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
            border-left: 4px solid #f87171;
        }

        @keyframes slideIn {
            from { 
                opacity: 0; 
                transform: translateX(-10px) scale(0.95); 
            }
            to { 
                opacity: 1; 
                transform: translateX(0) scale(1); 
            }
        }

        .error-message i {
            font-size: 20px;
            flex-shrink: 0;
        }

        .login-button {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #4189DD 0%, #2a69c2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            letter-spacing: 0.5px;
            box-shadow: 0 6px 20px rgba(65, 137, 221, 0.3);
            position: relative;
            overflow: hidden;
        }

        .login-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, 
                transparent, 
                rgba(255, 255, 255, 0.2), 
                transparent);
            transition: left 0.7s ease;
        }

        .login-button:hover {
            background: linear-gradient(135deg, #2a69c2 0%, #1e4db0 100%);
            transform: translateY(-3px);
            box-shadow: 
                0 10px 25px rgba(65, 137, 221, 0.4),
                0 5px 10px rgba(0, 0, 0, 0.1);
        }

        .login-button:hover::before {
            left: 100%;
        }

        .login-button:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(65, 137, 221, 0.3);
        }

        .login-footer {
            text-align: center;
            margin-top: 35px;
            padding-top: 25px;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
        }

        .no-users-message {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            color: #0369a1;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
            text-align: center;
            border: 2px solid #38bdf8;
            box-shadow: 0 4px 12px rgba(56, 189, 248, 0.1);
            animation: gentleBounce 2s ease-in-out infinite;
        }

        @keyframes gentleBounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .no-users-message h4 {
            color: #0369a1;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 16px;
        }

        .no-users-message a {
            display: inline-block;
            margin-top: 12px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #4189DD 0%, #2a69c2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 14px;
            border: 2px solid transparent;
            box-shadow: 0 4px 12px rgba(65, 137, 221, 0.2);
        }

        .no-users-message a:hover {
            background: white;
            color: #2a69c2;
            border-color: #2a69c2;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(65, 137, 221, 0.3);
        }

        .contact-message {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: #166534;
            padding: 16px;
            border-radius: 10px;
            margin-top: 20px;
            text-align: center;
            font-weight: 500;
            border: 2px solid #4ade80;
            box-shadow: 0 4px 12px rgba(74, 222, 128, 0.1);
        }

        .copyright {
            margin-top: 20px;
            font-size: 12px;
            color: #94a3b8;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .password-toggle {
            position: absolute;
            right: 18px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            font-size: 18px;
            transition: all 0.2s;
            padding: 8px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .password-toggle:hover {
            color: #4189DD;
            background: rgba(65, 137, 221, 0.1);
            transform: translateY(-50%) scale(1.1);
        }

        /* Responsive adjustments */
        @media (max-width: 480px) {
            .login-container {
                max-width: 100%;
                margin: 10px;
            }
            
            .login-form {
                padding: 30px 25px;
            }
            
            .login-header {
                padding: 40px 25px 35px;
            }
            
            .login-header h1 {
                font-size: 28px;
            }
            
            .logo-wrapper i {
                width: 80px;
                height: 80px;
            }
        }

        /* Loading spinner for button */
        .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Security badge */
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 15px;
            font-size: 12px;
            color: #64748b;
        }

        .security-badge i {
            color: #10b981;
        }
    </style>
</head>
<body>
    <div class="geometric-pattern"></div>
    
    <div class="login-container">
        <div class="login-header">
            <div class="somali-star">
                <i class="fas fa-star"></i>
            </div>
            <div class="header-content">
                <div class="logo">
                    <div class="logo-wrapper">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                </div>
                <h1>Login Portal</h1>
            </div>
        </div>

        <div class="login-form">
            

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="Enter username" required autofocus 
                           value="<?= htmlspecialchars($rememberedUsername) ?>">
                </div>

                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="Enter password" required>
                    <button type="button" class="password-toggle" id="togglePassword">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>

                <div class="form-options">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember" <?= $rememberedUsername ? 'checked' : '' ?>>
                        <label for="remember">Keep me signed in</label>
                    </div>
                    
                    <div class="forgot-password">
                        <a href="#" onclick="alert('Please contact system administrator for password recovery.')">
                            <i class="fas fa-question-circle"></i> Forgot Password?
                        </a>
                    </div>
                </div>

                <button type="submit" class="login-button" id="loginBtn">
                    <span id="btnText">Sign In</span>
                    <div class="spinner" id="spinner"></div>
                    <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <div class="login-footer">
                <?php if ($showRegisterLink): ?>
                    <div class="no-users-message">
                        <h4><i class="fas fa-user-plus"></i> No Administrator Accounts Found</h4>
                        <p>You must create the initial administrator account</p>
                        <a href="register.php">
                            <i class="fas fa-user-plus"></i> Create Administrator Account
                        </a>
                    </div>
                <?php else: ?>
                    
                <?php endif; ?>
                
               
                
                <div class="copyright">
                    <i class="fas fa-copyright"></i>
                    <span>Admin Portal v2.0 • <?= date('Y') ?></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const toggleIcon = togglePassword.querySelector('i');
        
        togglePassword.addEventListener('click', function() {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
                this.setAttribute('title', 'Hide password');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
                this.setAttribute('title', 'Show password');
            }
        });

        // Form submission with loading state
        const loginForm = document.getElementById('loginForm');
        const loginBtn = document.getElementById('loginBtn');
        const btnText = document.getElementById('btnText');
        const spinner = document.getElementById('spinner');
        
        loginForm.addEventListener('submit', function(e) {
            const username = document.querySelector('input[name="username"]').value.trim();
            const password = document.getElementById('password').value.trim();
            let isValid = true;
            
            // Remove existing error messages
            const existingError = document.querySelector('.error-message');
            if (existingError && existingError.textContent.includes('Please fill')) {
                existingError.remove();
            }
            
            // Check fields
            if (!username || !password) {
                e.preventDefault();
                isValid = false;
                
                // Create error message
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.innerHTML = '<i class="fas fa-exclamation-triangle"></i><span>Please fill in all fields.</span>';
                
                // Insert error message
                const form = document.querySelector('#loginForm');
                const loginFormDiv = document.querySelector('.login-form');
                loginFormDiv.insertBefore(errorDiv, form);
                
                // Add red border to empty fields
                document.querySelectorAll('.input-group input').forEach(input => {
                    if (!input.value.trim()) {
                        input.style.borderColor = '#ef4444';
                        input.style.boxShadow = '0 0 0 4px rgba(239, 68, 68, 0.15)';
                    }
                });
            } else {
                // Show loading state
                btnText.textContent = 'Authenticating...';
                spinner.style.display = 'block';
                loginBtn.disabled = true;
                
                // Simulate network delay for better UX
                setTimeout(() => {
                    btnText.textContent = 'Sign In';
                    spinner.style.display = 'none';
                    loginBtn.disabled = false;
                }, 2000);
            }
            
            return isValid;
        });

        // Remove red border when user starts typing
        document.querySelectorAll('.input-group input').forEach(input => {
            input.addEventListener('input', function() {
                if (this.style.borderColor === 'rgb(239, 68, 68)') {
                    this.style.borderColor = '#e2e8f0';
                    this.style.boxShadow = 'none';
                }
            });
            
            input.addEventListener('focus', function() {
                this.style.borderColor = '#4189DD';
                this.style.boxShadow = '0 0 0 4px rgba(65, 137, 221, 0.15)';
                this.parentElement.querySelector('i').style.color = '#4189DD';
                this.parentElement.querySelector('i').style.transform = 'translateY(-50%) scale(1.1)';
            });
            
            input.addEventListener('blur', function() {
                if (this.value.trim() === '') {
                    this.style.borderColor = '#e2e8f0';
                }
                this.style.boxShadow = 'none';
                this.parentElement.querySelector('i').style.color = '#64748b';
                this.parentElement.querySelector('i').style.transform = 'translateY(-50%) scale(1)';
            });
        });

        // Auto focus on first empty field
        window.addEventListener('load', function() {
            const usernameField = document.querySelector('input[name="username"]');
            const passwordField = document.getElementById('password');
            
            if (!usernameField.value.trim()) {
                setTimeout(() => usernameField.focus(), 300);
            } else if (!passwordField.value.trim()) {
                setTimeout(() => passwordField.focus(), 300);
            }
        });

        // Enter key in password field submits form
        passwordInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                loginForm.dispatchEvent(new Event('submit'));
            }
        });

        // Add input validation feedback
        const inputs = document.querySelectorAll('.input-group input');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                if (this.value.trim() !== '') {
                    this.style.background = '#f0f9ff';
                } else {
                    this.style.background = '#f8fafc';
                }
            });
        });

        // Add subtle hover effect to form
        loginForm.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.transition = 'transform 0.3s ease';
        });
        
        loginForm.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    </script>
</body>
</html>