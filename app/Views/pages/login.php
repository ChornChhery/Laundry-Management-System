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
<body class="page-login">
 
    <header>
        <h2>Jamoon Laundry</h2>
    </header>

    <?php if (!empty($message)) { ?>
        <div class="notification <?php echo $message_type; ?>" id="notification" role="<?php echo $message_type === 'error' ? 'alert' : 'status'; ?>">
            <i class="fas <?php echo $message_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>" aria-hidden="true"></i>
            <span><?php echo htmlspecialchars($message); ?></span>
            <button type="button" class="close-btn" aria-label="Dismiss notification" onclick="closeNotification()">&times;</button>
        </div>
    <?php } ?>
 
    <div class="container">
        <div class="form-container sign-up-container">
            <form method="POST">
                <?php echo \App\Core\Csrf::field(); ?>
                <h1>Create your account</h1>
                <span class="form-subtitle">Set up your Jamoon Laundry account</span>
 
                <div class="infield">
                    <label class="field-label" for="signup-username">Username</label>
                    <input id="signup-username" type="text" name="username" autocomplete="username" required />
                </div>
 
                <div class="infield">
                    <label class="field-label" for="signup-password">Password</label>
                    <input id="signup-password" type="password" name="password" autocomplete="new-password" required />
                </div>
 
                <div class="infield">
                    <label class="field-label" for="signup-confirm-password">Confirm password</label>
                    <input id="signup-confirm-password" type="password" name="confirm_password" autocomplete="new-password" required />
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
                <h1>Welcome back</h1>
                <span class="form-subtitle">Sign in to manage your laundry</span>
                <div class="infield">
                    <label class="field-label" for="signin-username">Username</label>
                    <input id="signin-username" type="text" name="username" autocomplete="username" required />
                </div>
                <div class="infield">
                    <label class="field-label" for="signin-password">Password</label>
                    <input id="signin-password" type="password" name="password" autocomplete="current-password" required />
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
                        Already have an account?<br><br>
                        <span lang="th">Clean laundry, convenient and fast, 24 hours a day</span>
                    </p>
                    <button type="button" class="ghost" id="signIn">Sign In</button>
                </div>
               
                <div class="overlay-panel overlay-right">
                    <img src="assets/images/logo.png" alt="Jamoon Laundry Logo" class="logo">
                    <p>
                        New to Jamoon Laundry?<br><br>
                        <span lang="th">Clean laundry, convenient and fast, 24 hours a day</span>
                    </p>                
                    <button type="button" class="ghost" id="signUp">Sign Up</button>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/login-inline-1.js"></script>
</body>
</html>