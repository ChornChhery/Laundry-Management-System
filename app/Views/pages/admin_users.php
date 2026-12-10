<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-admin page-admin-users">
    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu" id="primary-nav" aria-label="Primary">
            <a href="dashboard.php">Home</a>
            <a href="admin.php#machines">Machines</a>
            <a href="admin_users.php" aria-current="page">Users</a>
            <a href="admin_orders.php">Orders</a>
            <a href="admin.php#reports">Reports</a>
        </nav>
        <div class="profile-section">
            <a class="profile-image" href="profile.php" aria-label="Open profile">
                <img src="<?php echo e(!empty($user['profile_picture']) ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png'); ?>" alt="Profile">
            </a>
            <div class="profile-info">
                <span class="username"><?php echo e($me); ?></span>
                <a href="index.php?logout=true" class="logout-link">Logout</a>
            </div>
        </div>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open navigation menu">
            <span class="nav-toggle-icon" aria-hidden="true"></span>
        </button>
    </header>

    <main class="admin-users">
        <div class="admin-users-head">
            <div>
                <h1>Users</h1>
                <p>Manage customer and admin accounts.</p>
            </div>
        </div>

        <div id="flash" role="status" aria-live="polite"></div>

        <div class="users-stats">
            <div><span>Total accounts</span><strong><?php echo (int) $stats['total']; ?></strong></div>
            <div><span>Admins</span><strong><?php echo (int) $stats['admins']; ?></strong></div>
            <div><span>Disabled</span><strong><?php echo (int) $stats['disabled']; ?></strong></div>
            <div><span>New in 30 days</span><strong><?php echo (int) $stats['new30']; ?></strong></div>
        </div>

        <div class="users-toolbar">
            <label class="visually-hidden" for="userFilterText">Search users</label>
            <input type="search" id="userFilterText" placeholder="Search by username, name, email or phone">
            <label class="visually-hidden" for="userFilterRole">Role</label>
            <select id="userFilterRole">
                <option value="">All roles</option>
                <option value="admin">Admins</option>
                <option value="user">Customers</option>
            </select>
            <label class="visually-hidden" for="userFilterStatus">Status</label>
            <select id="userFilterStatus">
                <option value="">Any status</option>
                <option value="1">Active</option>
                <option value="0">Disabled</option>
            </select>
        </div>

        <div class="users-table-wrap">
            <table class="users-table">
                <thead>
                    <tr>
                        <th scope="col">User</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="num">Bookings</th>
                        <th scope="col" class="num">Orders</th>
                        <th scope="col" class="num">Spent (THB)</th>
                        <th scope="col">Joined</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u):
                    $isSelf = $u['username'] === $me;
                    $active = (int) $u['is_active'] === 1;
                    $search = strtolower(implode(' ', [$u['username'], $u['full_name'] ?? '', $u['email'] ?? '', $u['phone'] ?? '']));
                ?>
                    <tr data-search="<?php echo e($search); ?>" data-role="<?php echo e($u['role']); ?>" data-active="<?php echo $active ? '1' : '0'; ?>">
                        <td>
                            <div class="user-cell">
                                <span class="user-avatar" aria-hidden="true"><?php echo e(substr((string) $u['username'], 0, 1)); ?></span>
                                <div>
                                    <strong><?php echo e($u['username']); ?><?php echo $isSelf ? ' (you)' : ''; ?></strong>
                                    <small><?php echo e($u['full_name'] ?: ($u['email'] ?: ($u['phone'] ?: 'No contact details'))); ?></small>
                                </div>
                            </div>
                        </td>
                        <td><span class="pill <?php echo $u['role'] === 'admin' ? 'pill-admin' : 'pill-user'; ?>"><?php echo $u['role'] === 'admin' ? 'Admin' : 'Customer'; ?></span></td>
                        <td><span class="pill <?php echo $active ? 'pill-active' : 'pill-disabled'; ?>"><?php echo $active ? 'Active' : 'Disabled'; ?></span></td>
                        <td class="num"><?php echo (int) $u['bookings']; ?></td>
                        <td class="num"><?php echo (int) $u['orders']; ?></td>
                        <td class="num"><?php echo number_format((float) $u['spent']); ?></td>
                        <td><?php echo e(date('M j, Y', strtotime((string) $u['created_at']))); ?></td>
                        <td>
                            <div class="user-actions">
                                <button type="button" onclick="userAction(<?php echo (int) $u['id']; ?>, 'set_role', {role: '<?php echo $u['role'] === 'admin' ? 'user' : 'admin'; ?>'})" <?php echo $isSelf ? 'disabled title="You cannot change your own role"' : ''; ?>>
                                    <?php echo $u['role'] === 'admin' ? 'Make customer' : 'Make admin'; ?>
                                </button>
                                <button type="button" onclick="openReset(<?php echo (int) $u['id']; ?>, <?php echo e(json_encode((string) $u['username'])); ?>)">Reset password</button>
                                <button type="button" class="<?php echo $active ? 'danger' : ''; ?>" onclick="userAction(<?php echo (int) $u['id']; ?>, 'set_active', {active: '<?php echo $active ? '0' : '1'; ?>'})" <?php echo $isSelf ? 'disabled title="You cannot disable yourself"' : ''; ?>>
                                    <?php echo $active ? 'Disable' : 'Enable'; ?>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="users-empty" id="usersEmpty" hidden>No users match your search.</p>
        </div>
    </main>

    <div class="modal-sheet" id="resetModal" role="dialog" aria-modal="true" aria-labelledby="resetTitle">
        <form class="sheet" id="resetForm">
            <h2 id="resetTitle">Reset password</h2>
            <p id="resetFor" style="margin:0;color:var(--ink-muted)"></p>
            <label>New password (at least 6 characters)
                <input type="text" id="resetPassword" minlength="6" required autocomplete="new-password">
            </label>
            <div class="sheet-actions">
                <button type="button" class="cancel-button" onclick="closeReset()">Cancel</button>
                <button type="submit" class="confirm-button">Save password</button>
            </div>
        </form>
    </div>

    <script>
    (function () {
        var text = document.getElementById('userFilterText');
        var role = document.getElementById('userFilterRole');
        var status = document.getElementById('userFilterStatus');
        function apply() {
            var q = text.value.trim().toLowerCase(), shown = 0;
            document.querySelectorAll('.users-table tbody tr').forEach(function (row) {
                var ok = (!q || row.dataset.search.indexOf(q) !== -1)
                    && (!role.value || row.dataset.role === role.value)
                    && (!status.value || row.dataset.active === status.value);
                row.hidden = !ok;
                if (ok) { shown++; }
            });
            document.getElementById('usersEmpty').hidden = shown !== 0;
        }
        [text, role, status].forEach(function (el) { el.addEventListener('input', apply); });
    })();

    function showFlash(message, ok) {
        var box = document.getElementById('flash');
        box.className = 'flash ' + (ok ? 'flash-success' : 'flash-error');
        box.textContent = message;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function userAction(id, action, extra) {
        if (action === 'set_active' && extra.active === '0' && !confirm('Disable this account? The user will be logged out and cannot log in.')) { return; }
        if (action === 'set_role' && extra.role === 'admin' && !confirm('Give this user full admin access?')) { return; }
        var body = new URLSearchParams(Object.assign({ action: action, user_id: id }, extra));
        fetch('admin_users.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.success) {
                    showFlash(res.message, true);
                    if (action !== 'reset_password') { setTimeout(function () { location.reload(); }, 900); }
                } else {
                    showFlash(res.error || 'Something went wrong.', false);
                }
            })
            .catch(function () { showFlash('Network error. Please try again.', false); });
    }

    var resetId = null;
    function openReset(id, name) {
        resetId = id;
        document.getElementById('resetFor').textContent = 'For ' + name;
        document.getElementById('resetPassword').value = '';
        document.getElementById('resetModal').classList.add('open');
        document.getElementById('resetPassword').focus();
    }
    function closeReset() { document.getElementById('resetModal').classList.remove('open'); }
    document.getElementById('resetForm').addEventListener('submit', function (e) {
        e.preventDefault();
        userAction(resetId, 'reset_password', { password: document.getElementById('resetPassword').value });
        closeReset();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeReset(); } });
    </script>
</body>
</html>
