<?php
$adminActive = 'machines';
$adminTitle = 'Machines';
$stateOf = static function (array $m): array {
    if ($m['status'] === 'Out of service') { return ['Out of service', 'is-off', 'off']; }
    if ($m['status'] === 'In progress') { return ['Washing', 'is-busy', 'busy']; }
    if ($m['status'] === 'Waiting') { return ['Reserved', 'is-reserved', 'reserved']; }
    if ($m['status'] === 'Available') { return ['Free', 'is-free', 'free']; }
    return [$m['status'], 'is-busy', 'busy'];
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Machines - Jamoon Admin</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-admin-app">
<?php require APP_PATH . '/Views/partials/admin_shell_start.php'; ?>

    <div id="flash" role="status" aria-live="polite"></div>

    <div class="ad-toolbar">
        <div class="users-toolbar" style="margin:0;flex:1">
            <label class="visually-hidden" for="mSearch">Search machines</label>
            <input type="search" id="mSearch" placeholder="Search by name or serial">
            <label class="visually-hidden" for="mState">Status</label>
            <select id="mState">
                <option value="">All statuses</option>
                <option value="free">Free</option>
                <option value="reserved">Reserved</option>
                <option value="busy">Washing</option>
                <option value="off">Out of service</option>
            </select>
        </div>
        <button type="button" class="ux-btn" onclick="openMachineForm()"><span class="material-icons" aria-hidden="true">add</span> Add machine</button>
    </div>

    <section class="ad-card" style="padding:0">
        <div class="ad-table-wrap">
            <table class="ad-table" id="machineTable">
                <thead>
                    <tr><th>Machine</th><th>Serial</th><th class="num">Capacity</th><th class="num">Price</th><th class="num">Wash</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr>
                </thead>
                <tbody>
                <?php foreach ($machines as $m):
                    [$label, $cls, $key] = $stateOf($m);
                ?>
                    <tr data-search="<?php echo e(strtolower($m['machine_name'] . ' ' . $m['serial_number'])); ?>" data-state="<?php echo $key; ?>">
                        <td>
                            <div class="user-cell">
                                <span class="ad-thumb"><img src="<?php echo e($m['machine_images']); ?>" alt="" onerror="this.replaceWith(Object.assign(document.createElement('span'),{className:'material-icons',textContent:'local_laundry_service'}))"></span>
                                <div><strong><?php echo e($m['machine_name']); ?></strong><?php if (!empty($m['booked_by'])): ?><small>Used by <?php echo e($m['booked_by']); ?></small><?php endif; ?></div>
                            </div>
                        </td>
                        <td><?php echo e($m['serial_number']); ?></td>
                        <td class="num"><?php echo e((string) (float) $m['capacity']); ?> kg</td>
                        <td class="num"><?php echo e(number_format((float) $m['price_per_use'])); ?> THB</td>
                        <td class="num"><?php echo (int) $m['washing_time']; ?> min</td>
                        <td><span class="ux-status <?php echo $cls; ?>" style="position:static"><?php echo e($label); ?></span></td>
                        <td>
                            <div class="ad-row-actions">
                                <button type="button" class="ad-icon-btn" title="Edit" aria-label="Edit <?php echo e($m['machine_name']); ?>" onclick="openMachineForm(<?php echo e(json_encode((string) $m['machine_name'])); ?>)"><span class="material-icons" aria-hidden="true">edit</span></button>
                                <button type="button" class="ad-icon-btn" title="<?php echo $key === 'off' ? 'Put back in service' : 'Take out of service'; ?>" aria-label="Change status" onclick="setStatus(<?php echo e(json_encode((string) $m['machine_name'])); ?>, '<?php echo $key === 'off' ? 'Available' : 'Out of service'; ?>')"><span class="material-icons" aria-hidden="true"><?php echo $key === 'off' ? 'play_circle' : 'build'; ?></span></button>
                                <button type="button" class="ad-icon-btn is-danger" title="Remove" aria-label="Remove <?php echo e($m['machine_name']); ?>" onclick="removeMachine(<?php echo e(json_encode((string) $m['machine_name'])); ?>)"><span class="material-icons" aria-hidden="true">delete</span></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p class="users-empty" id="mEmpty" hidden>No machines match.</p>
        </div>
    </section>

    <div class="modal-sheet" id="machineModal" role="dialog" aria-modal="true" aria-labelledby="machineFormTitle">
        <form class="sheet is-wide" id="machineForm" enctype="multipart/form-data">
            <h2 id="machineFormTitle">Add machine</h2>
            <input type="hidden" name="action" value="add_machine">
            <input type="hidden" name="old_machine_name" value="">
            <input type="hidden" name="current_image" value="">
            <div class="ad-form-grid">
                <label>Machine name<input type="text" name="machine_name" required maxlength="50"></label>
                <label>Serial number<input type="text" name="serial_number" required maxlength="50"></label>
                <label>Capacity (kg)<input type="number" name="capacity" required min="0.1" max="999" step="0.1"></label>
                <label>Price per wash (THB)<input type="number" name="price_per_use" required min="0" step="1"></label>
                <label>Wash time (minutes)<input type="number" name="washing_time" required min="1" max="600" step="1"></label>
                <label>Photo<input type="file" name="machine_image" accept="image/png,image/jpeg,image/gif,image/webp"></label>
            </div>
            <div id="formError" class="ux-error" role="alert" hidden></div>
            <div class="sheet-actions">
                <button type="button" class="cancel-button" onclick="closeModal()">Cancel</button>
                <button type="submit" class="confirm-button" id="machineSave">Save</button>
            </div>
        </form>
    </div>

<?php require APP_PATH . '/Views/partials/admin_shell_end.php'; ?>
<script>
(function () {
    var search = document.getElementById('mSearch'), state = document.getElementById('mState');
    function apply() {
        var q = search.value.trim().toLowerCase(), shown = 0;
        document.querySelectorAll('#machineTable tbody tr').forEach(function (r) {
            var ok = (!q || r.dataset.search.indexOf(q) !== -1) && (!state.value || r.dataset.state === state.value);
            r.hidden = !ok; if (ok) { shown++; }
        });
        document.getElementById('mEmpty').hidden = shown !== 0;
    }
    search.addEventListener('input', apply); state.addEventListener('change', apply);
})();

function flash(msg, ok) {
    var box = document.getElementById('flash');
    box.className = 'flash ' + (ok ? 'flash-success' : 'flash-error');
    box.textContent = msg;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
function post(body) {
    return fetch('dashboard.php', { method: 'POST', body: body }).then(function (r) { return r.json(); });
}
var form = document.getElementById('machineForm');
function closeModal() { document.getElementById('machineModal').classList.remove('open'); }
function openMachineForm(name) {
    form.reset();
    document.getElementById('formError').hidden = true;
    form.action.value = name ? 'edit' : 'add_machine';
    form.old_machine_name.value = name || '';
    document.getElementById('machineFormTitle').textContent = name ? 'Edit ' + name : 'Add machine';
    form.machine_image.required = !name;
    if (name) {
        fetch('dashboard.php?get_machine=' + encodeURIComponent(name)).then(function (r) { return r.json(); }).then(function (m) {
            ['machine_name', 'serial_number', 'capacity', 'price_per_use', 'washing_time'].forEach(function (k) { form[k].value = m[k] ?? ''; });
            form.current_image.value = m.machine_images || '';
        });
    }
    document.getElementById('machineModal').classList.add('open');
    setTimeout(function () { form.machine_name.focus(); }, 50);
}
form.addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = document.getElementById('machineSave');
    btn.disabled = true; btn.textContent = 'Saving…';
    post(new FormData(form)).then(function (res) {
        if (res.success) { location.reload(); return; }
        var box = document.getElementById('formError'); box.textContent = res.error || 'Could not save.'; box.hidden = false;
        btn.disabled = false; btn.textContent = 'Save';
    }).catch(function () { btn.disabled = false; btn.textContent = 'Save'; flash('Network error.', false); });
});
function setStatus(name, status) {
    var msg = status === 'Available' ? 'Put ' + name + ' back in service?' : 'Take ' + name + ' out of service? Customers will not see it.';
    if (!confirm(msg)) { return; }
    var fd = new FormData(); fd.append('action', 'toggle_status'); fd.append('machine_name', name); fd.append('new_status', status);
    post(fd).then(function (res) { res.success ? location.reload() : flash(res.error || 'Could not change status.', false); });
}
function removeMachine(name) {
    if (!confirm('Remove ' + name + '? Its booking history is kept.')) { return; }
    var fd = new FormData(); fd.append('action', 'delete'); fd.append('machine_name', name);
    post(fd).then(function (res) { res.success ? location.reload() : flash(res.error || 'Could not remove.', false); });
}
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeModal(); } });
</script>
</body>
</html>
