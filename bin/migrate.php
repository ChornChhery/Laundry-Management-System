<?php
declare(strict_types=1);

/*
 * Brings an existing jamoon_laundry database up to date without wiping it.
 * Safe to run many times.
 *
 *   docker compose exec web php bin/migrate.php
 *
 * What it does:
 *   1. Creates service_orders / service_order_status_history if missing, or rebuilds
 *      them if the old SQL import left them without a primary key (all ids = 0).
 *   2. Adds bookings.amount (price at booking time) and fills it for old rows.
 *   3. Makes machine renames safe (FOREIGN KEY ... ON UPDATE CASCADE).
 *   4. Hashes any plain-text password (the old admin seed).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');

require APP_PATH . '/Support/helpers.php';
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use App\Core\Database;

$db = Database::pdo();
$dbName = (string) $db->query('SELECT DATABASE()')->fetchColumn();

$say = static function (string $msg): void {
    echo '  - ' . $msg . PHP_EOL;
};

$tableExists = static function (string $table) use ($db, $dbName): bool {
    $s = $db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
    $s->execute([$dbName, $table]);
    return (int) $s->fetchColumn() > 0;
};

$hasPrimaryKey = static function (string $table) use ($db, $dbName): bool {
    $s = $db->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_TYPE = 'PRIMARY KEY'"
    );
    $s->execute([$dbName, $table]);
    return (int) $s->fetchColumn() > 0;
};

$columnExists = static function (string $table, string $column) use ($db, $dbName): bool {
    $s = $db->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $s->execute([$dbName, $table, $column]);
    return (int) $s->fetchColumn() > 0;
};

$fkRule = static function (string $table, string $constraint) use ($db, $dbName): ?string {
    $s = $db->prepare(
        'SELECT UPDATE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?'
    );
    $s->execute([$dbName, $table, $constraint]);
    $rule = $s->fetchColumn();
    return $rule === false ? null : (string) $rule;
};

echo "Migrating database '{$dbName}'" . PHP_EOL;

// 1. Service order tables ----------------------------------------------------
$brokenOrders = $tableExists('service_orders') && !$hasPrimaryKey('service_orders');
$brokenHistory = $tableExists('service_order_status_history') && !$hasPrimaryKey('service_order_status_history');

if ($brokenOrders || $brokenHistory) {
    // Only the demo rows can exist here: the app cannot save orders into a table without ids.
    $db->exec('SET FOREIGN_KEY_CHECKS = 0');
    $db->exec('DROP TABLE IF EXISTS service_order_status_history');
    $db->exec('DROP TABLE IF EXISTS service_orders');
    $db->exec('SET FOREIGN_KEY_CHECKS = 1');
    $say('Dropped half-imported service order tables (they had no primary key)');
}

if (!$tableExists('service_orders')) {
    $db->exec(
        "CREATE TABLE `service_orders` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `order_reference` varchar(50) NOT NULL,
          `username` varchar(100) NOT NULL,
          `service_type` varchar(50) NOT NULL,
          `fulfillment_type` enum('pickup_delivery','drop_off') NOT NULL DEFAULT 'pickup_delivery',
          `pickup_address` text DEFAULT NULL,
          `delivery_address` text DEFAULT NULL,
          `scheduled_at` datetime NOT NULL,
          `quantity_kg` decimal(5,2) NOT NULL DEFAULT 0.00,
          `notes` text DEFAULT NULL,
          `price_estimate` decimal(10,2) NOT NULL DEFAULT 0.00,
          `payment_status` enum('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
          `order_status` enum('Scheduled','Picked up','Washing','Drying','Folding','Ready','Out for delivery','Delivered','Cancelled') NOT NULL DEFAULT 'Scheduled',
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          PRIMARY KEY (`id`),
          UNIQUE KEY `order_reference` (`order_reference`),
          KEY `username` (`username`),
          KEY `order_status` (`order_status`),
          KEY `scheduled_at` (`scheduled_at`),
          CONSTRAINT `service_orders_ibfk_1` FOREIGN KEY (`username`) REFERENCES `users` (`username`) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $say('Created service_orders');
}

if (!$tableExists('service_order_status_history')) {
    $db->exec(
        "CREATE TABLE `service_order_status_history` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `order_id` int(11) NOT NULL,
          `status` varchar(50) NOT NULL,
          `note` varchar(255) DEFAULT NULL,
          `created_by` varchar(100) DEFAULT NULL,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          PRIMARY KEY (`id`),
          KEY `order_id` (`order_id`),
          CONSTRAINT `service_order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `service_orders` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $say('Created service_order_status_history');
}

// 2. bookings.amount -----------------------------------------------------------
if (!$columnExists('bookings', 'amount')) {
    $db->exec(
        "ALTER TABLE bookings ADD COLUMN `amount` decimal(8,2) DEFAULT NULL
         COMMENT 'Price charged at booking time' AFTER `usage_status`"
    );
    $say('Added bookings.amount');
}
$filled = $db->exec(
    'UPDATE bookings b
     JOIN washing_machines w ON w.machine_name = b.machine_name
     JOIN machine_types m ON m.serial_number = w.serial_number
     SET b.amount = m.price_per_use
     WHERE b.amount IS NULL'
);
if ($filled) {
    $say("Filled amount for {$filled} old booking(s)");
}

// 2b. users.is_active (admin can disable accounts) ---------------------------------
if (!$columnExists('users', 'is_active')) {
    $db->exec('ALTER TABLE users ADD COLUMN `is_active` tinyint(1) NOT NULL DEFAULT 1');
    $say('Added users.is_active');
}

// 2c. 'Removed' machine status (archived machines, hidden everywhere) ------------------
$col = $db->query("SHOW COLUMNS FROM washing_machines LIKE 'status'")->fetch();
if ($col && strpos((string) $col['Type'], "'Removed'") === false) {
    $db->exec(
        "ALTER TABLE washing_machines MODIFY `status`
         enum('Available','Waiting','In progress','Incomplete','Completed','Empty','Out of service','In use','Removed')
         DEFAULT 'Available'"
    );
    $say("Added 'Removed' machine status");
}

// 3. Cascading renames -----------------------------------------------------------
if ($fkRule('bookings', 'bookings_ibfk_2') !== 'CASCADE') {
    if ($fkRule('bookings', 'bookings_ibfk_2') !== null) {
        $db->exec('ALTER TABLE bookings DROP FOREIGN KEY bookings_ibfk_2');
    }
    $db->exec(
        'ALTER TABLE bookings ADD CONSTRAINT bookings_ibfk_2 FOREIGN KEY (machine_name)
         REFERENCES washing_machines (machine_name) ON DELETE CASCADE ON UPDATE CASCADE'
    );
    $say('bookings -> washing_machines now cascades renames');
}
if ($fkRule('washing_machines', 'washing_machines_ibfk_1') !== 'CASCADE') {
    if ($fkRule('washing_machines', 'washing_machines_ibfk_1') !== null) {
        $db->exec('ALTER TABLE washing_machines DROP FOREIGN KEY washing_machines_ibfk_1');
    }
    $db->exec(
        'ALTER TABLE washing_machines ADD CONSTRAINT washing_machines_ibfk_1 FOREIGN KEY (serial_number)
         REFERENCES machine_types (serial_number) ON DELETE CASCADE ON UPDATE CASCADE'
    );
    $say('washing_machines -> machine_types now cascades serial changes');
}

// 4. Plain-text passwords --------------------------------------------------------
$rows = $db->query('SELECT id, password FROM users')->fetchAll();
$update = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
foreach ($rows as $row) {
    $info = password_get_info((string) $row['password']);
    if (empty($info['algo']) && (string) $row['password'] !== '') {
        $update->execute([password_hash((string) $row['password'], PASSWORD_DEFAULT), $row['id']]);
        $say('Hashed plain-text password for user id ' . $row['id']);
    }
}
$db->exec("UPDATE users SET role = 'admin' WHERE username = 'admin@jamoon' AND role <> 'admin'");

echo 'Done.' . PHP_EOL;
