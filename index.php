<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

$errors = [
    'login' => $_SESSION['login_error'] ?? '',
    'register' => $_SESSION['register_error'] ?? ''
];
$success = $_SESSION['success_message'] ?? '';
$activeForm = $_SESSION['active_form'] ?? 'login';

session_unset();

function showError($error) {
    return !empty($error) ? "<div class='error-message'>$error</div>" : '';
}

function showSuccess($success) {
    return !empty($success) ? "<div class='success-message'>$success</div>" : '';
}

function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Boda - Login/Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <!-- Login Form -->
        <div class="form-box <?= isActiveForm('login', $activeForm); ?>" id="login-form">
            <form action="login_register.php" method="post">
                <h1>SMART BODA</h1>
                <h3>Welcome Back!</h3>
                <?= showError($errors['login']); ?>
                <?= showSuccess($success); ?>
                
                <label for="login-email">Email Address</label>
                <input type="email" name="email" id="login-email" placeholder="joycemusau@gmail.com" required>
                
                <label for="login-password">Password</label>
                <input type="password" name="password" id="login-password" placeholder="********" minlength="8" required>
                
                <button type="submit" name="login">Login</button>
                <p>Don't have an account? <a href="#" onclick="showForm('register-form')">Register here</a></p>
            </form>
        </div>

        <!-- Register Form -->
        <div class="form-box <?= isActiveForm('register', $activeForm); ?>" id="register-form">
            <form action="login_register.php" method="post">
                <h1>SMART BODA</h1>
                <h3>Create Account</h3>
                <?= showError($errors['register']); ?>
                
                <label for="reg-username">Full Name</label>
                <input type="text" name="username" id="reg-username" placeholder="Joyce Musau" minlength="3" required>
                
                <label for="reg-email">Email Address</label>
                <input type="email" name="email" id="reg-email" placeholder="joycemusau@gmail.com" required>
                
                <label for="reg-password">Password</label>
                <input type="password" name="password" id="reg-password" placeholder="********" minlength="8" required>
                
                <label for="reg-phone">Phone Number</label>
                <input type="tel" name="phone" id="reg-phone" placeholder="0722000000" minlength="10" required>
                
                <label for="role">Select Role</label>
                <select name="role" id="role" required>
                    <option value="">-- Choose Role --</option>
                    <option value="user">Regular User</option>
                    <option value="admin">Administrator</option>
                </select>
                
                <div class="button-group">
                    <button type="reset">Clear</button>
                    <button type="submit" name="register">Register</button>
                </div>
                
                <p>Already have an account? <a href="#" onclick="showForm('login-form')">Login here</a></p>
            </form>
        </div>
    </div>
    
    <script src="script.js"></script>
</body>
</html>