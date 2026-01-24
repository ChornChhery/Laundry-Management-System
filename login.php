<?php
session_start();
require_once("connectDB.php"); // ใช้ PDO

// ตรวจสอบว่าปุ่มสมัครสมาชิกถูกกดหรือไม่
if (isset($_POST['sign_up'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($username) || empty($password) || empty($confirm_password)) {
        $message = "All fields are required";
        $message_type = "error";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters";
        $message_type = "error";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match";
        $message_type = "error";
    } else {
        // ตรวจสอบว่ามี username อยู่ในระบบหรือไม่
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
        $stmt->bindParam(":username", $username);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $message = "Username already exists";
            $message_type = "error";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, 'user')");
            $stmt->bindParam(":username", $username);
            $stmt->bindParam(":password", $hashed_password);

            if ($stmt->execute()) {
                $message = "Registration successful! Please login.";
                $message_type = "success";
            } else {
                $message = "Registration failed. Please try again.";
                $message_type = "error";
            }
        }
    }
}

// ตรวจสอบว่าปุ่มเข้าสู่ระบบถูกกดหรือไม่
if (isset($_POST['sign_in'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $message = "Username and password are required";
        $message_type = "error";
    } else {
        // ตรวจสอบผู้ดูแลระบบ
        if ($username === 'admin@jamoon' && $password === 'jamoon&@jamoon') {
            session_regenerate_id(true);
            $_SESSION['username'] = 'admin@jamoon';
            $_SESSION['role'] = 'admin';
            header("Location: dashboard.php");
            exit();
        }

        // ค้นหาผู้ใช้จากฐานข้อมูล
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header("Location: dashboard.php");
            exit();
        } else {
            $message = "Invalid username or password";
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel = "icon" href="logo.png">
    <title>Login - Jamoon Laundry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css" />
    <link rel="stylesheet" href="style.css">
    <style>
        /* Notification Styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 24px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 15px;
            font-weight: 500;
            z-index: 10000;
            animation: slideIn 0.4s ease-out, fadeOut 0.4s ease-in 2.6s;
            max-width: 400px;
        }

        .notification.success {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .notification.error {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .notification i {
            font-size: 20px;
        }

        .notification .close-btn {
            margin-left: auto;
            cursor: pointer;
            font-size: 20px;
            opacity: 0.8;
            transition: opacity 0.2s;
        }

        .notification .close-btn:hover {
            opacity: 1;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: translateX(400px);
            }
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .notification {
                right: 10px;
                left: 10px;
                max-width: calc(100% - 20px);
            }

            header h2 {
                font-size: 1.5rem;
            }

            .container {
                max-width: 100%;
                min-height: auto;
            }

            .overlay-container {
                display: none;
            }

            .form-container {
                width: 100%;
                position: static;
            }

            .sign-up-container {
                display: none;
            }

            .container.right-panel-active .sign-up-container {
                display: block;
            }

            .container.right-panel-active .sign-in-container {
                display: none;
            }

            /* Mobile toggle buttons */
            .mobile-toggle {
                display: block;
                text-align: center;
                margin-top: 20px;
                color: #666;
            }

            .mobile-toggle button {
                background: none;
                border: none;
                color: #667eea;
                font-weight: 600;
                cursor: pointer;
                text-decoration: underline;
                font-size: 14px;
            }
        }

        @media (min-width: 769px) {
            .mobile-toggle {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 20px;
            }

            .form-container form {
                padding: 30px;
            }

            .form-container h1 {
                font-size: 1.8rem;
            }

            button {
                padding: 12px 45px;
            }
        }
    </style>
</head>
<body>
 
    <header>
        <h2> Jamoon Laundry !</h2>
    </header>

    <?php if (isset($message)) { ?>
        <div class="notification <?php echo $message_type; ?>" id="notification">
            <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
            <span class="close-btn" onclick="closeNotification()">&times;</span>
        </div>
    <?php } ?>
 
    <div class="container">
        <div class="form-container sign-up-container">
            <form method="POST">
                <h1>Create Account</h1>
                <span>or use your username for registration</span>
 
                <div class="infield">
                    <input type="text" placeholder="Username" name="username" required />
                </div>
 
                <div class="infield">
                    <input type="password" placeholder="Password" name="password" required />
                </div>
 
                <div class="infield">
                    <input type="password" placeholder="Confirm Password" name="confirm_password" required />
                </div>
 
                <button type="submit" name="sign_up">Sign Up</button>
                
                <div class="mobile-toggle">
                    Already have an account? <button type="button" onclick="switchToSignIn()">Sign In</button>
                </div>
            </form>
        </div>
 
        <div class="form-container sign-in-container">
            <form method="POST">
                <h1>Login here</h1>
                <span>or use your username</span>
                <div class="infield">
                    <input type="text" placeholder="Username" name="username" required />
                </div>
                <div class="infield">
                    <input type="password" placeholder="Password" name="password" required />
                </div>
                <button type="submit" name="sign_in">Sign In</button>
                
                <div class="mobile-toggle">
                    Don't have an account? <button type="button" onclick="switchToSignUp()">Sign Up</button>
                </div>
            </form>
        </div>
 
        <div class="overlay-container" id="overlayCon">
            <div class="overlay">
                <div class="overlay-panel overlay-left">
                    <img src="logo.png" alt="Jamoon Laundry Logo" class="logo">
                    <p>
                        Welcome back to Jamoon Laundry<br><br>
                        ซักสะอาด สะดวก รวดเร็ว 24 ชั่วโมง
                    </p>
                    <button type="button" class="ghost" id="signIn">Sign In</button>
                </div>
               
                <div class="overlay-panel overlay-right">
                    <img src="logo.png" alt="Jamoon Laundry Logo" class="logo">
                    <p>
                        Welcome back to Jamoon Laundry<br><br>
                        ซักสะอาด สะดวก รวดเร็ว 24 ชั่วโมง
                    </p>                
                    <button type="button" class="ghost" id="signUp">Sign Up</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const signUpButton = document.getElementById('signUp');
        const signInButton = document.getElementById('signIn');
        const container = document.querySelector('.container');

        if (signUpButton) {
            signUpButton.addEventListener('click', () => {
                container.classList.add('right-panel-active');
            });
        }

        if (signInButton) {
            signInButton.addEventListener('click', () => {
                container.classList.remove('right-panel-active');
            });
        }

        // Mobile toggle functions
        function switchToSignUp() {
            container.classList.add('right-panel-active');
        }

        function switchToSignIn() {
            container.classList.remove('right-panel-active');
        }

        // Auto-close notification after 3 seconds
        setTimeout(() => {
            const notification = document.getElementById('notification');
            if (notification) {
                notification.style.animation = 'fadeOut 0.4s ease-in forwards';
                setTimeout(() => {
                    notification.remove();
                }, 400);
            }
        }, 3000);

        function closeNotification() {
            const notification = document.getElementById('notification');
            if (notification) {
                notification.style.animation = 'fadeOut 0.4s ease-in forwards';
                setTimeout(() => {
                    notification.remove();
                }, 400);
            }
        }
    </script>
</body>
</html>