<?php
// Include connection file
include('db.php');

// Initialize variables
$error = "";
$success = "";
$username = "";
$email = "";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm = $_POST["confirm_password"];

    // Validate username (no validation - accept any input)
    if (empty($username)) {
        $error = "Username is required!";
    } 
    // Validate email
    elseif (empty($email)) {
        $error = "Email is required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address!";
    } 
    // Validate password
    elseif (empty($password)) {
        $error = "Password is required!";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long!";
    } 
    // Check password strength
    elseif (!preg_match('/[A-Z]/', $password)) {
        $error = "Password must contain at least one uppercase letter!";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = "Password must contain at least one lowercase letter!";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = "Password must contain at least one number!";
    } elseif (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $error = "Password must contain at least one special character!";
    } 
    // Check if passwords match
    elseif ($password !== $confirm) {
        $error = "Passwords do not match!";
    } 
    // Check if username or email already exists
    else {
        $checkSql = "SELECT * FROM admins WHERE username = ? OR email = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("ss", $username, $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $row = $checkResult->fetch_assoc();
            if ($row['username'] === $username) {
                $error = "Username already exists!";
            } else {
                $error = "Email already exists!";
            }
        } else {
            // Hash the password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // SQL Insert
            $sql = "INSERT INTO admins (username, email, password, created_at) VALUES (?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $username, $email, $hashedPassword);

            if ($stmt->execute()) {
                $success = "Registration successful! You can now login.";
                // Clear form fields
                $username = "";
                $email = "";
            } else {
                $error = "An error occurred. Please try again.";
            }
            $stmt->close();
        }
        $checkStmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Admin Portal</title>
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

        .register-container {
            background: rgba(255, 255, 255, 0.95);
            width: 100%;
            max-width: 500px;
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

        .register-header {
            background: linear-gradient(135deg, #4189DD 0%, #2a69c2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
            border-bottom: 3px solid rgba(255, 255, 255, 0.2);
        }

        .register-header::before {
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
            font-size: 42px;
            margin-bottom: 15px;
            display: inline-block;
        }

        .logo-wrapper {
            display: inline-block;
            position: relative;
        }

        .logo-wrapper i {
            background: linear-gradient(135deg, white 0%, #f8fafc 100%);
            color: #4189DD;
            width: 80px;
            height: 80px;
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

        .register-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
            font-weight: 700;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .register-header p {
            font-size: 15px;
            opacity: 0.9;
            font-weight: 300;
            max-width: 300px;
            margin: 0 auto;
            line-height: 1.5;
        }

        .register-form {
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
            margin-bottom: 20px;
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

        .input-group input.invalid {
            border-color: #ef4444;
            background: #fef2f2;
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.15);
        }

        .input-group input.valid {
            border-color: #10b981;
            background: #f0fdf4;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15);
        }

        .validation-message {
            font-size: 12px;
            margin-top: 5px;
            padding-left: 10px;
            display: flex;
            align-items: center;
            gap: 5px;
            opacity: 0;
            transform: translateY(-10px);
            transition: all 0.3s ease;
        }

        .validation-message.show {
            opacity: 1;
            transform: translateY(0);
        }

        .validation-message.error {
            color: #ef4444;
        }

        .validation-message.success {
            color: #10b981;
        }

        .validation-message i {
            font-size: 12px;
        }

        .password-strength {
            height: 4px;
            background: #e2e8f0;
            border-radius: 2px;
            margin-top: 5px;
            overflow: hidden;
            display: none;
        }

        .password-strength.show {
            display: block;
        }

        .password-strength-bar {
            height: 100%;
            width: 0%;
            background: #10b981;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .password-requirements {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
            padding-left: 10px;
            display: none;
        }

        .password-requirements.show {
            display: block;
        }

        .requirement {
            margin-bottom: 3px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .requirement i {
            font-size: 12px;
        }

        .requirement.valid {
            color: #10b981;
        }

        .requirement.invalid {
            color: #ef4444;
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            margin-top: 10px;
        }

        .terms-check {
            display: flex;
            align-items: center;
        }

        .terms-check input[type="checkbox"] {
            width: 18px;
            height: 18px;
            margin-right: 10px;
            cursor: pointer;
            accent-color: #4189DD;
            border-radius: 4px;
            position: relative;
        }

        .terms-check label {
            color: #475569;
            font-weight: 500;
            cursor: pointer;
            user-select: none;
            font-size: 14px;
            transition: color 0.2s;
        }

        .terms-check:hover label {
            color: #1e293b;
        }

        .terms-check a {
            color: #4189DD;
            text-decoration: none;
            font-weight: 500;
        }

        .terms-check a:hover {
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

        .success-message {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
            border-left: 4px solid #34d399;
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

        .error-message i,
        .success-message i {
            font-size: 20px;
            flex-shrink: 0;
        }

        .register-button {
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

        .register-button::before {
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

        .register-button:hover {
            background: linear-gradient(135deg, #2a69c2 0%, #1e4db0 100%);
            transform: translateY(-3px);
            box-shadow: 
                0 10px 25px rgba(65, 137, 221, 0.4),
                0 5px 10px rgba(0, 0, 0, 0.1);
        }

        .register-button:hover::before {
            left: 100%;
        }

        .register-button:active {
            transform: translateY(-1px);
            box-shadow: 0 5px 15px rgba(65, 137, 221, 0.3);
        }

        .register-button:disabled {
            background: #94a3b8;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .register-button:disabled:hover::before {
            left: -100%;
        }

        .login-link {
            text-align: center;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
        }

        .login-link a {
            color: #4189DD;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
            padding-bottom: 1px;
            border-bottom: 2px solid transparent;
        }

        .login-link a:hover {
            color: #2a69c2;
            border-bottom-color: #2a69c2;
        }

        .copyright {
            text-align: center;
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
            .register-container {
                max-width: 100%;
                margin: 10px;
            }
            
            .register-form {
                padding: 30px 25px;
            }
            
            .register-header {
                padding: 30px 25px;
            }
            
            .register-header h1 {
                font-size: 24px;
            }
            
            .logo-wrapper i {
                width: 70px;
                height: 70px;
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
    <div class="register-container">
        <div class="register-header">
            <div class="somali-star">
                <i class="fas fa-star"></i>
            </div>
            <div class="header-content">
                <div class="logo">
                    <div class="logo-wrapper">
                        <i class="fas fa-user-plus"></i>
                    </div>
                </div>
                <h1>Create Admin Account</h1>
                <p>Register for administrative access to the system</p>
            </div>
        </div>

        <div class="register-form">
            <div class="form-title">
                <i class="fas fa-user-shield"></i> Administrator Registration
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="registerForm" novalidate>
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" id="username" 
                           placeholder="Enter any username" 
                           value="<?= htmlspecialchars($username) ?>"
                           required>
                    <div class="validation-message" id="usernameValidation">
                        <i class="fas fa-info-circle"></i>
                        <span>Enter a username</span>
                    </div>
                </div>

                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" id="email" 
                           placeholder="Enter email address"
                           value="<?= htmlspecialchars($email) ?>"
                           required>
                    <div class="validation-message" id="emailValidation">
                        <i class="fas fa-info-circle"></i>
                        <span>Enter a valid email address</span>
                    </div>
                </div>

                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" 
                           placeholder="Create password (min 8 characters)" 
                           required 
                           minlength="8">
                    <button type="button" class="password-toggle" id="togglePassword1">
                        <i class="fas fa-eye"></i>
                    </button>
                    <div class="validation-message" id="passwordValidation">
                        <i class="fas fa-info-circle"></i>
                        <span>Password requirements not met</span>
                    </div>
                </div>
                
                <div class="password-strength" id="passwordStrength">
                    <div class="password-strength-bar" id="passwordStrengthBar"></div>
                </div>
                
                <div class="password-requirements" id="passwordRequirements">
                    <div class="requirement" id="reqLength">
                        <i class="fas fa-circle"></i>
                        <span>At least 8 characters</span>
                    </div>
                    <div class="requirement" id="reqUppercase">
                        <i class="fas fa-circle"></i>
                        <span>One uppercase letter</span>
                    </div>
                    <div class="requirement" id="reqLowercase">
                        <i class="fas fa-circle"></i>
                        <span>One lowercase letter</span>
                    </div>
                    <div class="requirement" id="reqNumber">
                        <i class="fas fa-circle"></i>
                        <span>One number</span>
                    </div>
                    <div class="requirement" id="reqSpecial">
                        <i class="fas fa-circle"></i>
                        <span>One special character (!@#$%^&*)</span>
                    </div>
                </div>

                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="confirm_password" id="confirm_password" 
                           placeholder="Confirm password" 
                           required>
                    <button type="button" class="password-toggle" id="togglePassword2">
                        <i class="fas fa-eye"></i>
                    </button>
                    <div class="validation-message" id="confirmPasswordValidation">
                        <i class="fas fa-info-circle"></i>
                        <span>Passwords must match</span>
                    </div>
                </div>

                <div class="form-options">
                    <div class="terms-check">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            I agree to the <a href="#" onclick="alert('Terms and conditions will be displayed here.')">Terms & Conditions</a>
                        </label>
                    </div>
                </div>

                <button type="submit" class="register-button" id="registerBtn">
                    <span id="btnText">Create Account</span>
                    <div class="spinner" id="spinner"></div>
                    <i class="fas fa-user-plus"></i>
                </button>
            </form>

            <div class="login-link">
                <p>Already have an account? <a href="login.php">Login Here</a></p>
                
                <div class="security-badge">
                    <i class="fas fa-shield-check"></i>
                    <span>Secure Registration • Encrypted Data • Privacy Protected</span>
                </div>
                
                <div class="copyright">
                    <i class="fas fa-copyright"></i>
                    <span>Admin Portal v2.0 • <?= date('Y') ?></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility for both fields
        const togglePassword1 = document.getElementById('togglePassword1');
        const togglePassword2 = document.getElementById('togglePassword2');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        function togglePasswordVisibility(input, toggleBtn) {
            if (input.type === 'password') {
                input.type = 'text';
                toggleBtn.querySelector('i').classList.remove('fa-eye');
                toggleBtn.querySelector('i').classList.add('fa-eye-slash');
                toggleBtn.setAttribute('aria-label', 'Hide password');
            } else {
                input.type = 'password';
                toggleBtn.querySelector('i').classList.remove('fa-eye-slash');
                toggleBtn.querySelector('i').classList.add('fa-eye');
                toggleBtn.setAttribute('aria-label', 'Show password');
            }
        }
        
        togglePassword1.addEventListener('click', () => togglePasswordVisibility(passwordInput, togglePassword1));
        togglePassword2.addEventListener('click', () => togglePasswordVisibility(confirmPasswordInput, togglePassword2));

        // Username validation - NO VALIDATION, only check if not empty
        function validateUsername(username) {
            const validation = document.getElementById('usernameValidation');
            const input = document.getElementById('username');
            
            if (username.length === 0) {
                showValidation(validation, 'Username is required', 'error');
                input.classList.remove('valid', 'invalid');
                return false;
            }
            
            // NO VALIDATION - Accept any input
            showValidation(validation, 'Username is valid', 'success');
            input.classList.remove('invalid');
            input.classList.add('valid');
            return true;
        }

        function validateEmail(email) {
            const validation = document.getElementById('emailValidation');
            const input = document.getElementById('email');
            
            if (email.length === 0) {
                showValidation(validation, 'Enter an email address', 'error');
                input.classList.remove('valid', 'invalid');
                return false;
            }
            
            const isValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
            
            if (isValid) {
                showValidation(validation, 'Email is valid', 'success');
                input.classList.remove('invalid');
                input.classList.add('valid');
            } else {
                showValidation(validation, 'Enter a valid email address', 'error');
                input.classList.remove('valid');
                input.classList.add('invalid');
            }
            
            return isValid;
        }

        // Password strength checker with validation
        function checkPasswordStrength(password) {
            const strengthBar = document.getElementById('passwordStrengthBar');
            const passwordStrength = document.getElementById('passwordStrength');
            const passwordRequirements = document.getElementById('passwordRequirements');
            const validation = document.getElementById('passwordValidation');
            const input = document.getElementById('password');
            
            // Show/hide strength indicators
            if (password.length > 0) {
                passwordStrength.classList.add('show');
                passwordRequirements.classList.add('show');
            } else {
                passwordStrength.classList.remove('show');
                passwordRequirements.classList.remove('show');
                input.classList.remove('valid', 'invalid');
                showValidation(validation, 'Enter a password', 'error');
                return false;
            }
            
            // Check requirements
            const hasLength = password.length >= 8;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(password);
            
            // Update requirement indicators
            updateRequirement('reqLength', hasLength);
            updateRequirement('reqUppercase', hasUppercase);
            updateRequirement('reqLowercase', hasLowercase);
            updateRequirement('reqNumber', hasNumber);
            updateRequirement('reqSpecial', hasSpecial);
            
            // Calculate strength score
            let score = 0;
            if (hasLength) score++;
            if (hasUppercase) score++;
            if (hasLowercase) score++;
            if (hasNumber) score++;
            if (hasSpecial) score++;
            
            // Update strength bar
            const percentage = (score / 5) * 100;
            strengthBar.style.width = percentage + '%';
            
            // Update color based on strength
            if (percentage <= 20) {
                strengthBar.style.background = '#ef4444';
            } else if (percentage <= 40) {
                strengthBar.style.background = '#f59e0b';
            } else if (percentage <= 60) {
                strengthBar.style.background = '#fbbf24';
            } else if (percentage <= 80) {
                strengthBar.style.background = '#10b981';
            } else {
                strengthBar.style.background = '#059669';
            }
            
            // Show validation message
            const allValid = hasLength && hasUppercase && hasLowercase && hasNumber && hasSpecial;
            if (allValid) {
                showValidation(validation, 'Password meets all requirements', 'success');
                input.classList.remove('invalid');
                input.classList.add('valid');
            } else {
                showValidation(validation, 'Password does not meet all requirements', 'error');
                input.classList.remove('valid');
                input.classList.add('invalid');
            }
            
            return allValid;
        }
        
        function updateRequirement(elementId, isValid) {
            const element = document.getElementById(elementId);
            if (isValid) {
                element.classList.remove('invalid');
                element.classList.add('valid');
                element.querySelector('i').className = 'fas fa-check-circle';
            } else {
                element.classList.remove('valid');
                element.classList.add('invalid');
                element.querySelector('i').className = 'fas fa-circle';
            }
        }

        function validatePasswordMatch(password, confirmPassword) {
            const validation = document.getElementById('confirmPasswordValidation');
            const input = document.getElementById('confirm_password');
            
            if (confirmPassword.length === 0) {
                showValidation(validation, 'Confirm your password', 'error');
                input.classList.remove('valid', 'invalid');
                return false;
            }
            
            const isValid = password === confirmPassword;
            
            if (isValid) {
                showValidation(validation, 'Passwords match', 'success');
                input.classList.remove('invalid');
                input.classList.add('valid');
            } else {
                showValidation(validation, 'Passwords do not match', 'error');
                input.classList.remove('valid');
                input.classList.add('invalid');
            }
            
            return isValid;
        }

        function showValidation(element, message, type) {
            element.innerHTML = `<i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'check-circle'}"></i><span>${message}</span>`;
            element.className = `validation-message ${type} show`;
        }

        // Real-time validation
        document.getElementById('username').addEventListener('input', function(e) {
            validateUsername(this.value);
        });

        document.getElementById('email').addEventListener('input', function(e) {
            validateEmail(this.value);
        });

        document.getElementById('password').addEventListener('input', function(e) {
            checkPasswordStrength(this.value);
            // Also validate confirmation if it has value
            const confirmPassword = document.getElementById('confirm_password').value;
            if (confirmPassword.length > 0) {
                validatePasswordMatch(this.value, confirmPassword);
            }
        });

        document.getElementById('confirm_password').addEventListener('input', function(e) {
            const password = document.getElementById('password').value;
            validatePasswordMatch(password, this.value);
        });

        // Form submission
        const registerForm = document.getElementById('registerForm');
        const registerBtn = document.getElementById('registerBtn');
        const btnText = document.getElementById('btnText');
        const spinner = document.getElementById('spinner');
        
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const termsChecked = document.getElementById('terms').checked;
            
            // Validate all fields
            const isUsernameValid = validateUsername(username);
            const isEmailValid = validateEmail(email);
            const isPasswordValid = checkPasswordStrength(password);
            const isPasswordMatchValid = validatePasswordMatch(password, confirmPassword);
            
            if (!termsChecked) {