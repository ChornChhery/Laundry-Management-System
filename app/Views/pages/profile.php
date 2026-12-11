<?php
$navActive = 'profile';
$avatar = !empty($user['profile_picture']) ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png';
$completed = count(array_filter($bookings ?? [], static fn ($b) => $b['usage_status'] === 'Completed'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-profile">
    <?php require APP_PATH . '/Views/partials/user_header.php'; ?>

    <main class="ux-page is-narrow">
        <?php if (!empty($success)): ?>
            <div class="flash flash-success" role="status"><?php echo e($success); ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="flash flash-error" role="alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="profile.php" enctype="multipart/form-data" class="ux-page" style="padding:0;gap:16px" id="profileForm">
            <?php echo \App\Core\Csrf::field(); ?>

            <section class="ux-card">
                <div class="ux-avatar-row">
                    <img class="ux-avatar" id="avatarPreview" src="<?php echo e($avatar); ?>" alt="Your profile photo" onerror="this.onerror=null;this.src='assets/images/user.png'">
                    <div style="flex:1;min-width:0">
                        <h1 style="margin:0;font-size:1.35rem;overflow-wrap:anywhere"><?php echo e($user['full_name'] ?: $username); ?></h1>
                        <p class="ux-muted"><?php echo \App\Core\Auth::isAdmin() ? 'Admin' : 'Customer'; ?> · member since <?php echo date('M Y', strtotime((string) $user['created_at'])); ?></p>
                        <p class="ux-muted"><?php echo $completed; ?> completed wash<?php echo $completed === 1 ? '' : 'es'; ?></p>
                    </div>
                </div>
                <label class="ux-btn is-outline" style="cursor:pointer">
                    <span class="material-icons" aria-hidden="true">photo_camera</span> Change photo
                    <input type="file" name="profile_picture" id="profile_picture" accept="image/png,image/jpeg,image/gif,image/webp" hidden>
                </label>
            </section>

            <section class="ux-card">
                <h2>Your details</h2>
                <p class="ux-muted" style="margin-top:-8px">Used for pickup and delivery orders.</p>
                <label class="ux-field">Full name
                    <input type="text" name="full_name" maxlength="255" value="<?php echo e((string) ($user['full_name'] ?? '')); ?>" autocomplete="name">
                </label>
                <div class="ux-grid-2">
                    <label class="ux-field">Phone
                        <input type="tel" name="phone" maxlength="20" value="<?php echo e((string) ($user['phone'] ?? '')); ?>" autocomplete="tel" placeholder="e.g. 081 234 5678">
                    </label>
                    <label class="ux-field">Email
                        <input type="email" name="email" maxlength="100" value="<?php echo e((string) ($user['email'] ?? '')); ?>" autocomplete="email">
                    </label>
                </div>
                <label class="ux-field">Username
                    <input type="text" id="new_username" name="new_username" value="<?php echo e($username); ?>" pattern="[A-Za-z0-9@._\-]{3,50}" title="3-50 characters: letters, numbers, @ . _ -" autocomplete="username">
                    <small>Changing your username needs your current password.</small>
                </label>
            </section>

            <section class="ux-card">
                <h2>Change password</h2>
                <div class="ux-grid-2">
                    <label class="ux-field">New password
                        <input type="password" name="new_password" id="new_password" minlength="6" autocomplete="new-password">
                    </label>
                    <label class="ux-field">Confirm new password
                        <input type="password" name="confirm_password" id="confirm_password" minlength="6" autocomplete="new-password">
                    </label>
                </div>
                <label class="ux-field" id="currentWrap">Current password
                    <input type="password" name="current_password" id="current_password" autocomplete="current-password">
                    <small>Only needed when you change your password or username.</small>
                </label>
            </section>

            <button type="submit" class="ux-btn is-big">Save changes</button>
        </form>

        <a class="ux-btn is-danger" href="index.php?logout=true">
            <span class="material-icons" aria-hidden="true">logout</span> Log out
        </a>
    </main>

    <script>
    (function () {
        var file = document.getElementById('profile_picture');
        file.addEventListener('change', function () {
            if (!file.files[0]) { return; }
            if (file.files[0].size > 5 * 1024 * 1024) { alert('Please choose a photo of 5 MB or less.'); file.value = ''; return; }
            document.getElementById('avatarPreview').src = URL.createObjectURL(file.files[0]);
        });
        var original = document.getElementById('new_username').value;
        var current = document.getElementById('current_password');
        function need() {
            var required = document.getElementById('new_password').value !== '' || document.getElementById('new_username').value !== original;
            current.required = required;
        }
        ['new_password', 'new_username'].forEach(function (id) { document.getElementById(id).addEventListener('input', need); });
        document.getElementById('profileForm').addEventListener('submit', function (e) {
            var p1 = document.getElementById('new_password').value, p2 = document.getElementById('confirm_password').value;
            if (p1 !== p2) { e.preventDefault(); alert('The two new passwords do not match.'); }
        });
    })();
    </script>
</body>
</html>
