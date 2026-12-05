<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel = "icon" href="assets/images/logo.png">
    <title>Login - Jamoon Laundry</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css" />
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/login-inline-1.css">
</head>
<body>
 
    <header>
        <h2> Jamoon Laundry !</h2>
    </header>

    <?php if (!empty($message)) { ?>
        <div class="notification <?php echo $message_type; ?>" id="notification">
            <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
            <span class="close-btn" onclick="closeNotification()">&times;</span>
        </div>
    <?php } ?>
 
    <div class="container">
        <div class="form-container sign-up-container">
            <form method="POST">
                <?php echo \App\Core\Csrf::field(); ?>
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
                <?php echo \App\Core\Csrf::field(); ?>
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
                    <img src="assets/images/logo.png" alt="Jamoon Laundry Logo" class="logo">
                    <p>
                        Welcome back to Jamoon Laundry<br><br>
                        ซักสะอาด สะดวก รวดเร็ว 24 ชั่วโมง
                    </p>
                    <button type="button" class="ghost" id="signIn">Sign In</button>
                </div>
               
                <div class="overlay-panel overlay-right">
                    <img src="assets/images/logo.png" alt="Jamoon Laundry Logo" class="logo">
                    <p>
                        Welcome back to Jamoon Laundry<br><br>
                        ซักสะอาด สะดวก รวดเร็ว 24 ชั่วโมง
                    </p>                
                    <button type="button" class="ghost" id="signUp">Sign Up</button>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/login-inline-1.js"></script>
</body>
</html>