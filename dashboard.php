<?php
session_start();
require_once("connectDB.php");

// Check session
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$isAdmin = ($_SESSION['username'] === 'admin@jamoon');

// Handle POST requests for admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Check if user is admin
    if (!$isAdmin) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized: Admin access required']);
        exit;
    }
    
    if (isset($_POST['action'])) {
        try {
            switch ($_POST['action']) {
                case 'delete':
                    if (!isset($_POST['machine_name']) || empty($_POST['machine_name'])) {
                        echo json_encode(['success' => false, 'error' => 'Machine name is required']);
                        exit;
                    }
                    
                    $pdo->beginTransaction();
                    
                    $stmt = $pdo->prepare("UPDATE washing_machines SET status = 'ไม่ใช้งาน' WHERE machine_name = ?");
                    $result = $stmt->execute([$_POST['machine_name']]);
                    
                    if ($result) {
                        $pdo->commit();
                        echo json_encode(['success' => true, 'message' => 'Machine deleted successfully']);
                    } else {
                        $pdo->rollBack();
                        echo json_encode(['success' => false, 'error' => 'Failed to update machine status']);
                    }
                    exit;
                    
                case 'toggle_status':
                    $stmt = $pdo->prepare("SELECT status FROM washing_machines WHERE machine_name = ?");
                    $stmt->execute([$_POST['machine_name']]);
                    $currentStatus = $stmt->fetchColumn();
                    
                    // Check if status is provided in POST, otherwise toggle between available and in use
                    if (isset($_POST['new_status'])) {
                        $newStatus = $_POST['new_status'];
                    } else {
                        // Default toggle behavior for backward compatibility
                        $newStatus = ($currentStatus === 'ว่าง') ? 'กำลังใช้งาน' : 'ว่าง';
                    }
                    
                    $stmt = $pdo->prepare("UPDATE washing_machines SET status = ? WHERE machine_name = ?");
                    $stmt->execute([$newStatus, $_POST['machine_name']]);
                    
                    echo json_encode(['success' => true]);
                    exit;
                    
                case 'edit':
                    $oldMachineName = $_POST['old_machine_name'];
                    $newMachineName = $_POST['machine_name'];
                    $serialNumber = $_POST['serial_number'];

                    // Check for duplicate machine_name
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM washing_machines WHERE machine_name = ? AND machine_name != ?");
                    $stmt->execute([$newMachineName, $oldMachineName]);
                    if ($stmt->fetchColumn() > 0) {
                        echo json_encode(['success' => false, 'error' => 'Machine name already exists']);
                        exit;
                    }

                    // Check for duplicate serial_number
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM washing_machines w 
                                        JOIN machine_types m ON w.serial_number = m.serial_number 
                                        WHERE m.serial_number = ? AND w.machine_name != ?");
                    $stmt->execute([$serialNumber, $oldMachineName]);
                    if ($stmt->fetchColumn() > 0) {
                        echo json_encode(['success' => false, 'error' => 'Serial number already exists']);
                        exit;
                    }

                    // Update machine_types table
                    $stmt1 = $pdo->prepare("UPDATE machine_types SET 
                        serial_number = ?,
                        capacity = ?,
                        price_per_use = ?,
                        washing_time = ?
                        WHERE serial_number = (
                            SELECT serial_number FROM washing_machines 
                            WHERE machine_name = ?
                        )");
                    
                    $stmt1->execute([
                        $_POST['serial_number'],
                        $_POST['capacity'],
                        $_POST['price_per_use'],
                        $_POST['washing_time'],
                        $oldMachineName
                    ]);
                    
                    // Update washing_machines table
                    $stmt2 = $pdo->prepare("UPDATE washing_machines SET 
                        machine_name = ?,
                        serial_number = ?
                        WHERE machine_name = ?");
                    
                    $stmt2->execute([
                        $_POST['machine_name'],
                        $_POST['serial_number'],
                        $oldMachineName
                    ]);
                    
                    if (isset($_FILES['machine_image']) && $_FILES['machine_image']['size'] > 0) {
                        $targetDir = "assets/images/machines/";
                        $fileName = time() . '_' . basename($_FILES["machine_image"]["name"]);
                        $targetFilePath = $targetDir . $fileName;
                        
                        if (move_uploaded_file($_FILES["machine_image"]["tmp_name"], $targetFilePath)) {
                            $stmt3 = $pdo->prepare("UPDATE washing_machines SET 
                                machine_images = ? 
                                WHERE machine_name = ?");
                            $stmt3->execute([$targetFilePath, $_POST['machine_name']]);
                        }
                    }
                    
                    echo json_encode(['success' => true]);
                    exit;
                    
                case 'add_machine':
                    $pdo->beginTransaction();
                    
                    $machineName = $_POST['machine_name'];
                    $serialNumber = $_POST['serial_number'];

                    // Check for duplicate machine_name
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM washing_machines WHERE machine_name = ?");
                    $stmt->execute([$machineName]);
                    if ($stmt->fetchColumn() > 0) {
                        echo json_encode(['success' => false, 'error' => 'Machine name already exists']);
                        exit;
                    }

                    // Check for duplicate serial_number
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM machine_types WHERE serial_number = ?");
                    $stmt->execute([$serialNumber]);
                    if ($stmt->fetchColumn() > 0) {
                        echo json_encode(['success' => false, 'error' => 'Serial number already exists']);
                        exit;
                    }

                    $targetDir = "assets/images/machines/";
                    if (!file_exists($targetDir)) {
                        mkdir($targetDir, 0777, true);
                    }
                    
                    $fileName = time() . '_' . basename($_FILES["machine_image"]["name"]);
                    $targetFilePath = $targetDir . $fileName;
                    
                    if (move_uploaded_file($_FILES["machine_image"]["tmp_name"], $targetFilePath)) {
                        $stmt1 = $pdo->prepare("INSERT INTO machine_types (serial_number, capacity, price_per_use, washing_time) VALUES (?, ?, ?, ?)");
                        $stmt1->execute([
                            $_POST['serial_number'],
                            $_POST['capacity'],
                            $_POST['price_per_use'],
                            $_POST['washing_time']
                        ]);
                        
                        $stmt2 = $pdo->prepare("INSERT INTO washing_machines (machine_name, serial_number, machine_images, status) VALUES (?, ?, ?, 'ว่าง')");
                        $stmt2->execute([
                            $_POST['machine_name'],
                            $_POST['serial_number'],
                            $targetFilePath
                        ]);
                        
                        $pdo->commit();
                        echo json_encode(['success' => true]);
                    } else {
                        throw new Exception('Failed to upload image');
                    }
                    exit;
                    
                default:
                    echo json_encode(['success' => false, 'error' => 'Unknown action: ' . $_POST['action']]);
                    exit;
            }
        } catch (Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'No action specified']);
        exit;
    }
}

// Handle GET request for machine details for edit machine
if (isset($_GET['get_machine']) && $isAdmin) {
    try {
        $stmt = $pdo->prepare("
            SELECT 
                w.machine_name,
                w.serial_number,
                w.machine_images,
                m.capacity,
                m.price_per_use,
                m.washing_time
            FROM washing_machines w
            JOIN machine_types m ON w.serial_number = m.serial_number
            WHERE w.machine_name = ?
        ");
        $stmt->execute([$_GET['get_machine']]);
        $machine = $stmt->fetch(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        if ($machine) {
            echo json_encode($machine);
        } else {
            echo json_encode(['error' => 'Machine not found']);
        }
        exit;
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database error']);
        exit;
    }
}

// Fetch machines
try {
    // Debug: Check all statuses in database
    $debugStmt = $pdo->prepare("SELECT DISTINCT status, HEX(status) as status_hex FROM washing_machines");
    $debugStmt->execute();
    $allStatuses = $debugStmt->fetchAll(PDO::FETCH_ASSOC);
    // This is just for debugging, we'll log it if needed
    
    if ($isAdmin) {
        // Admin: Show all active machines (excluding deleted ones and empty statuses)
        $stmt = $pdo->prepare("SELECT 
            w.*, 
            m.capacity,
            m.price_per_use,
            m.washing_time,
            b.start_time,
            b.end_time
        FROM washing_machines w
        JOIN machine_types m ON w.serial_number = m.serial_number
        LEFT JOIN bookings b ON w.machine_name = b.machine_name AND b.usage_status IN ('กำลังทำงาน', 'รอเริ่มทำงาน')
        WHERE w.status NOT IN ('ไม่ใช้งาน', '') AND w.status IS NOT NULL
        ORDER BY w.status = 'ว่าง' DESC, w.machine_name ASC");
        $stmt->execute();
    } else {
        // User: Show only active machines (excluding deleted ones and empty statuses)
        $stmt = $pdo->prepare("SELECT 
            w.*, 
            m.capacity,
            m.price_per_use,
            m.washing_time,
            b.start_time,
            b.end_time
        FROM washing_machines w
        JOIN machine_types m ON w.serial_number = m.serial_number
        LEFT JOIN bookings b ON w.machine_name = b.machine_name AND b.usage_status IN ('กำลังทำงาน', 'รอเริ่มทำงาน')
        WHERE w.status NOT IN ('ไม่ใช้งาน', '') AND w.status IS NOT NULL
        ORDER BY w.status = 'ว่าง' DESC, m.capacity ASC");
        $stmt->execute();
    }
    $machines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $machines = [];
}

// Admin specific data
if ($isAdmin) {
    try {
        $revenueStmt = $pdo->prepare("SELECT SUM(m.price_per_use) as total_revenue 
            FROM bookings b
            JOIN washing_machines w ON b.machine_name = w.machine_name
            JOIN machine_types m ON w.serial_number = m.serial_number
            WHERE b.usage_status = 'เสร้จสิ้น'");
        $revenueStmt->execute();
        $revenue = $revenueStmt->fetch(PDO::FETCH_ASSOC);

        $userStmt = $pdo->prepare("SELECT COUNT(*) as total_users 
            FROM users 
            WHERE username != 'admin@jamoon'");
        $userStmt->execute();
        $userCount = $userStmt->fetch(PDO::FETCH_ASSOC);

        $todayBookings = $pdo->prepare("SELECT COUNT(*) as today_bookings 
            FROM bookings 
            WHERE DATE(booking_date) = CURDATE()");
        $todayBookings->execute();
        $bookingCount = $todayBookings->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $revenue = ['total_revenue' => 0];
        $userCount = ['total_users' => 0];
        $bookingCount = ['today_bookings' => 0];
    }
}

// Get user profile data
$username = $_SESSION['username'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

// Auto-update expired bookings
$stmt = $pdo->prepare(
    "UPDATE bookings b
    JOIN washing_machines w ON b.machine_name = w.machine_name
    SET b.usage_status = CASE
            WHEN b.usage_status = 'รอเริ่มทำงาน' AND TIMESTAMPDIFF(MINUTE, b.booking_date, NOW()) > 30 
            THEN 'ไม่เสร็จ'
            WHEN b.usage_status = 'กำลังทำงาน' AND b.end_time < NOW() 
            THEN 'เสร็จสิ้น'
        END,
        w.status = 'ว่าง'
    WHERE b.usage_status IN ('รอเริ่มทำงาน', 'กำลังทำงาน')
    AND (
        (b.usage_status = 'รอเริ่มทำงาน' AND TIMESTAMPDIFF(MINUTE, b.booking_date, NOW()) > 30)
        OR (b.usage_status = 'กำลังทำงาน' AND b.end_time < NOW())
    )"
);
$stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jamoon Laundry Dashboard</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="icon" href="logo.png">
    <link rel="stylesheet" href="style1.css">
    <style>
        <?php if (!$isAdmin): ?>
        /* Smart Search Wizard - Only for Users */
        .smart-search-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 24px;
            border-radius: 16px;
            margin-bottom: 32px;
            color: white;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
        }

        .search-wizard-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .search-wizard-header h2 {
            font-size: 28px;
            margin: 0 0 8px 0;
            font-weight: 700;
        }

        .search-wizard-header p {
            opacity: 0.9;
            font-size: 15px;
            margin: 0;
        }

        /* Quick Question Cards */
        .quick-questions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .question-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .question-card:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-4px);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .question-card.active {
            background: white;
            color: #667eea;
            border-color: white;
        }

        .question-card i {
            font-size: 36px;
            margin-bottom: 12px;
            display: block;
        }

        .question-card h4 {
            margin: 0 0 8px 0;
            font-size: 16px;
            font-weight: 600;
        }

        .question-card p {
            margin: 0;
            font-size: 13px;
            opacity: 0.8;
        }

        /* Enhanced Search Input */
        .smart-search-input {
            position: relative;
            max-width: 600px;
            margin: 0 auto;
        }

        .search-input-container {
            position: relative;
            display: flex;
            align-items: center;
            background: white;
            border-radius: 50px;
            padding: 8px 8px 8px 24px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }

        .search-input-container input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 16px;
            padding: 12px 16px;
            color: #333;
            background: transparent;
        }

        .search-input-container input::placeholder {
            color: #999;
        }

        .search-mode-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: #f0f0f0;
            border-radius: 20px;
            font-size: 13px;
            color: #667eea;
            font-weight: 600;
            margin-right: 8px;
        }

        .search-mode-indicator i {
            font-size: 18px;
        }

        .search-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 32px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            white-space: nowrap;
        }

        .search-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .search-btn i {
            font-size: 20px;
        }

        /* Smart Suggestions */
        .smart-suggestions {
            display: none;
            margin-top: 16px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .smart-suggestions.active {
            display: block;
            animation: fadeInUp 0.3s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .suggestion-title {
            font-size: 14px;
            margin-bottom: 12px;
            opacity: 0.9;
            font-weight: 600;
        }

        .suggestion-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .suggestion-chip {
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .suggestion-chip:hover {
            background: white;
            color: #667eea;
        }

        /* Recommendation Banner */
        .recommendation-banner {
            display: none;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 20px 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            align-items: center;
            gap: 16px;
            box-shadow: 0 4px 16px rgba(16, 185, 129, 0.3);
        }

        .recommendation-banner.active {
            display: flex;
            animation: slideInDown 0.4s ease-out;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .recommendation-banner i {
            font-size: 48px;
        }

        .recommendation-content h3 {
            margin: 0 0 8px 0;
            font-size: 18px;
            font-weight: 600;
        }

        .recommendation-content p {
            margin: 0;
            opacity: 0.9;
            font-size: 14px;
        }

        .recommendation-content .recommended-count {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            padding: 4px 12px;
            border-radius: 12px;
            margin-top: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .close-recommendation {
            margin-left: auto;
            cursor: pointer;
            padding: 8px;
            opacity: 0.8;
            transition: opacity 0.2s;
        }

        .close-recommendation:hover {
            opacity: 1;
        }

        /* Enhanced Filter Pills */
        .filter-section {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 24px;
            padding: 16px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .filter-button {
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 24px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .filter-button:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }

        .filter-button.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
        }

        .filter-button .count {
            background: rgba(0,0,0,0.1);
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 700;
            min-width: 24px;
            text-align: center;
        }

        .filter-button.active .count {
            background: rgba(255,255,255,0.3);
        }

        /* Results Header */
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            background: white;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .results-count {
            font-size: 15px;
            color: #666;
        }

        .results-count strong {
            color: #667eea;
            font-size: 18px;
            font-weight: 700;
        }

        .sort-dropdown {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sort-dropdown select {
            padding: 8px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            outline: none;
            background: white;
        }

        .sort-dropdown select:focus {
            border-color: #667eea;
        }

        /* Machine Card Highlight */
        .machine-card.recommended {
            border: 3px solid #10b981;
            position: relative;
        }

        .machine-card.recommended::before {
            content: '✨ Recommended';
            position: absolute;
            top: 12px;
            right: 12px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 10;
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.3);
        }

        /* Empty State */
        .empty-state {
            display: none;
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .empty-state.active {
            display: block;
        }

        .empty-state i {
            font-size: 80px;
            color: #ddd;
            margin-bottom: 24px;
        }

        .empty-state h3 {
            color: #666;
            margin-bottom: 12px;
            font-size: 22px;
        }

        .empty-state p {
            color: #999;
            font-size: 15px;
            margin-bottom: 24px;
        }

        .reset-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 32px;
            border-radius: 24px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .reset-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .smart-search-section {
                padding: 24px 16px;
            }

            .search-wizard-header h2 {
                font-size: 22px;
            }

            .quick-questions {
                grid-template-columns: 1fr;
            }

            .search-input-container {
                flex-direction: column;
                border-radius: 16px;
                padding: 16px;
                gap: 12px;
            }

            .search-mode-indicator {
                width: 100%;
                justify-content: center;
            }

            .search-btn {
                width: 100%;
                justify-content: center;
            }

            .recommendation-banner {
                flex-direction: column;
                text-align: center;
            }

            .close-recommendation {
                margin: 0;
            }

            .results-header {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }

            .filter-section {
                overflow-x: auto;
                flex-wrap: nowrap;
                padding-bottom: 12px;
            }

            .filter-button {
                white-space: nowrap;
            }
        }
        <?php endif; ?>

        /* Admin Dashboard Styles - Keep Original */
        <?php if ($isAdmin): ?>
        .admin-dashboard {
            padding: 20px;
        }

        .stats-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .stat-card h3 {
            color: #666;
            margin: 0 0 12px 0;
            font-size: 16px;
            font-weight: 600;
        }

        .stat-card .value {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
        }

        .machine-management {
            background: white;
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .section-header h2 {
            margin: 0;
            color: #333;
        }

        .admin-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .admin-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .admin-button.edit-btn {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .admin-button.status-btn {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .admin-button.delete-btn {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .admin-controls {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-top: 15px;
        }

        .admin-controls button {
            padding: 8px 16px;
            font-size: 14px;
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }

        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 600px;
            position: relative;
        }

        .modal-content h2 {
            margin: 0 0 24px 0;
            color: #333;
        }

        .close {
            position: absolute;
            right: 24px;
            top: 24px;
            font-size: 28px;
            cursor: pointer;
            color: #666;
        }

        .close:hover {
            color: #333;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .file-upload {
            border: 2px dashed #e0e0e0;
            border-radius: 8px;
            padding: 24px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .file-upload:hover {
            border-color: #667eea;
        }

        .file-upload-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .file-upload-icon {
            font-size: 48px;
            color: #667eea;
        }

        .file-upload-text {
            color: #667eea;
            font-weight: 600;
        }

        .image-preview {
            margin-top: 20px;
            display: none;
        }

        .image-preview.active {
            display: block;
        }

        .image-preview img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 8px;
        }

        .machine-timer-display {
            margin-top: 10px;
            padding: 8px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            text-align: center;
        }
        
        .timer-label {
            font-size: 12px;
            color: #666;
            display: block;
            margin-bottom: 4px;
        }
        
        .timer-value {
            font-size: 16px;
            font-weight: bold;
            color: #e74c3c;
            display: block;
        }

        .modal-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 30px;
        }

        .cancel-btn {
            padding: 12px 24px;
            border: 2px solid #e0e0e0;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: #666;
            transition: all 0.3s;
        }

        .cancel-btn:hover {
            border-color: #999;
            color: #333;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        <?php endif; ?>
    </style>
</head>
<body>

    <header class="header">
        <div class="logo">
            <img src="logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu">
            <?php if ($isAdmin): ?>
                <a href="dashboard.php">Home</a>
                <a href="admin.php#machines">Machines</a>
                <a href="admin.php#users">Users</a>
                <a href="admin.php#reports">Reports</a>
            <?php else: ?>
                <a href="dashboard.php">Home</a>
                <a href="about.php">About Us</a>
                <a href="about.php">Contact Us</a>
                <a href="history.php">History</a>
            <?php endif; ?>
        </nav>
        <div class="profile-section">
            <div class="profile-image" onclick="window.location.href='profile.php'">
                <img src="<?php echo $user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'user.png'; ?>" alt="Profile">
            </div>
            <div class="profile-info">
                <span class="username"><?php echo $_SESSION['username']; ?></span>
                <a href="index.php?logout=true" class="logout-link">Logout</a>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        <?php if ($isAdmin): ?>
        <!-- Admin Dashboard - Original Interface -->
        <div class="admin-dashboard">
            <!-- Stats Section -->
            <div class="stats-section">
                <div class="stat-card">
                    <h3>Total Revenue</h3>
                    <div class="value"><?php echo number_format($revenue['total_revenue']); ?> ฿</div>
                </div>
                <div class="stat-card">
                    <h3>Total Users</h3>
                    <div class="value"><?php echo $userCount['total_users']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Today's Bookings</h3>
                    <div class="value"><?php echo $bookingCount['today_bookings']; ?></div>
                </div>
            </div>

            <!-- Machine Management Section -->
            <div class="machine-management">
                <div class="section-header">
                    <h2>Machine Management</h2>
                    <button onclick="showAddMachineModal()" class="admin-button">Add New Machine</button>
                </div>
            </div>

            <!-- Admin Machine Grid -->
            <div class="machines-grid">
                <?php foreach ($machines as $machine): ?>
                    <div class="machine-card" data-machine="<?php echo $machine['machine_name']; ?>" data-status="<?php echo $machine['status']; ?>">
                        <p class="machine-status <?php echo $machine['status'] === 'ว่าง' ? 'status-available' : 'status-in-use'; ?>">
                                    <?php echo $machine['status']; ?>
                        </p>
                        <img src="<?php echo $machine['machine_images']; ?>" alt="<?php echo $machine['machine_name']; ?>" class="machine-image">
                        <h2><?php echo $machine['machine_name']; ?></h2>
                        <div class="machine-info">
                            <p>Serial: <?php echo $machine['serial_number']; ?></p>
                            <p>Capacity: <?php echo $machine['capacity']; ?> kg</p>
                            <p>Price: <?php echo $machine['price_per_use']; ?> ฿</p>
                            <p>Time: <?php echo $machine['washing_time']; ?> min</p>
                    </div>
                    
                    <div class="admin-controls">
                        <button onclick="editMachine('<?php echo $machine['machine_name']; ?>')" class="admin-button edit-btn">Edit</button>
                        <button onclick="showStatusChangeModal('<?php echo addslashes($machine['machine_name']); ?>', '<?php echo $machine['status']; ?>')" class="admin-button status-btn">Change Status</button>
                        <button onclick="deleteMachine('<?php echo $machine['machine_name']; ?>')" class="admin-button delete-btn">Delete</button>
                    </div>

                </div>
                <?php endforeach; ?>
            </div>

            <!-- Change Status Modal -->
            <div id="statusChangeModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeStatusChangeModal()">×</span>
                    <h2>Change Machine Status</h2>
                    <div class="form-group">
                        <label for="statusSelect">Select New Status:</label>
                        <select id="statusSelect" name="statusSelect" class="custom-select">
                            <option value="ว่าง">Available</option>
                            <option value="กำลังใช้งาน">In Use</option>
                            <option value="ไม่ใช้งาน">Out of Service/Broken</option>
                        </select>
                    </div>
                    <input type="hidden" id="currentMachineName" name="currentMachineName" value="">
                    <div class="modal-buttons">
                        <button type="button" class="cancel-btn" onclick="closeStatusChangeModal()">Cancel</button>
                        <button type="button" class="submit-btn" onclick="confirmStatusChange()">Confirm</button>
                    </div>
                </div>
            </div>
            
            <!-- Add Machine Modal -->
            <div id="addMachineModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeAddMachineModal()">×</span>
                    <h2>Add New Machine</h2>
                    
                    <form id="addMachineForm" method="POST" action="dashboard.php" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="machine_name">Machine Name</label>
                            <input type="text" id="machine_name" name="machine_name" required>
                        </div>

                        <div class="form-group">
                            <label for="serial_number">Serial Number</label>
                            <input type="text" id="serial_number" name="serial_number" required>
                        </div>

                        <div class="form-group">
                            <label for="capacity">Capacity (KG)</label>
                            <input type="text" id="capacity" name="capacity" required>
                        </div>

                        <div class="form-group">
                            <label for="price_per_use">Price per Use (THB)</label>
                            <input type="text" id="price_per_use" name="price_per_use" required>
                        </div>

                        <div class="form-group">
                            <label for="washing_time">Washing Time (Minutes)</label>
                            <input type="text" id="washing_time" name="washing_time" required>
                        </div>

                        <div class="form-group file-upload">
                            <label class="file-upload-label">
                                <span class="file-upload-icon">📁</span>
                                <span class="file-upload-text">Upload Machine Photo</span>
                                <input type="file" name="machine_image" accept="image/*" required style="display: none;">
                            </label>
                            <div class="selected-file-name"></div>
                            <div class="image-preview">
                                <img src="" alt="Preview">
                            </div>
                        </div>

                        <input type="hidden" name="action" value="add_machine">

                        <div class="modal-buttons">
                            <button type="button" class="cancel-btn" onclick="closeAddMachineModal()">Cancel</button>
                            <button type="submit" class="submit-btn">Add Machine</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        <?php else: ?>
        <!-- User Dashboard - New Beautiful UI -->
        <div class="user-dashboard">
            
            <!-- Smart Search Wizard -->
            <div class="smart-search-section">
                <div class="search-wizard-header">
                    <h2>🧺 Find Your Perfect Washing Machine</h2>
                    <p>Tell us what you need, and we'll find the best match for you</p>
                </div>

                <!-- Quick Question Cards -->
                <div class="quick-questions">
                    <div class="question-card" onclick="selectQuestion('weight')">
                        <i class="material-icons">scale</i>
                        <h4>By Weight</h4>
                        <p>I have X kg of clothes</p>
                    </div>
                    <div class="question-card" onclick="selectQuestion('budget')">
                        <i class="material-icons">payments</i>
                        <h4>By Budget</h4>
                        <p>I want to spend X baht</p>
                    </div>
                    <div class="question-card" onclick="selectQuestion('time')">
                        <i class="material-icons">schedule</i>
                        <h4>By Time</h4>
                        <p>I need it done in X mins</p>
                    </div>
                    <div class="question-card" onclick="selectQuestion('available')">
                        <i class="material-icons">check_circle</i>
                        <h4>Available Now</h4>
                        <p>Show me free machines</p>
                    </div>
                </div>

                <!-- Smart Search Input -->
                <div class="smart-search-input">
                    <div class="search-input-container">
                        <div class="search-mode-indicator" id="searchMode">
                            <i class="material-icons">search</i>
                            <span>Search anything</span>
                        </div>
                        <input 
                            type="text" 
                            id="smartSearch" 
                            placeholder="Try '7 kg clothes' or '50 baht' or 'quick wash'..."
                            autocomplete="off"
                        >
                        <button class="search-btn" onclick="performSmartSearch()">
                            <i class="material-icons">search</i>
                            Find
                        </button>
                    </div>

                    <!-- Smart Suggestions -->
                    <div class="smart-suggestions" id="suggestions">
                        <div class="suggestion-title">💡 Try these popular searches:</div>
                        <div class="suggestion-chips">
                            <span class="suggestion-chip" onclick="applySuggestion('5 kg')">5 kg clothes</span>
                            <span class="suggestion-chip" onclick="applySuggestion('10 kg')">10 kg clothes</span>
                            <span class="suggestion-chip" onclick="applySuggestion('under 50')">Under 50 ฿</span>
                            <span class="suggestion-chip" onclick="applySuggestion('quick')">Quick wash</span>
                            <span class="suggestion-chip" onclick="applySuggestion('available now')">Available now</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recommendation Banner -->
            <div class="recommendation-banner" id="recommendationBanner">
                <i class="material-icons">lightbulb</i>
                <div class="recommendation-content">
                    <h3 id="recommendationTitle">Perfect Match Found!</h3>
                    <p id="recommendationText">Based on your search, we recommend these machines</p>
                    <span class="recommended-count" id="recommendedCount">3 machines found</span>
                </div>
                <i class="material-icons close-recommendation" onclick="closeRecommendation()">close</i>
            </div>

            <!-- Enhanced Filter Section -->
            <div class="filter-section">
                <button class="filter-button active" data-filter="all" onclick="filterMachines('all')">
                    <i class="material-icons">apps</i>
                    All
                    <span class="count" id="countAll"><?php echo count($machines); ?></span>
                </button>
                <button class="filter-button" data-filter="ว่าง" onclick="filterMachines('ว่าง')">
                    <i class="material-icons">check_circle</i>
                    Available
                    <span class="count" id="countAvailable"><?php echo count(array_filter($machines, fn($m) => $m['status'] === 'ว่าง')); ?></span>
                </button>
                <button class="filter-button" data-filter="in-use" onclick="filterMachines('in-use')">
                    <i class="material-icons">hourglass_empty</i>
                    In Use
                    <span class="count" id="countInUse"><?php echo count(array_filter($machines, fn($m) => $m['status'] === 'กำลังทำงาน' || $m['status'] === 'รอเริ่มทำงาน')); ?></span>
                </button>
            </div>

            <!-- Results Header -->
            <div class="results-header">
                <div class="results-count">
                    Showing <strong id="resultsCount"><?php echo count($machines); ?></strong> machines
                </div>
                <div class="sort-dropdown">
                    <label>Sort by:</label>
                    <select id="sortSelect" onchange="sortMachines()">
                        <option value="default">Recommended</option>
                        <option value="capacity-low">Capacity: Low to High</option>
                        <option value="capacity-high">Capacity: High to Low</option>
                        <option value="price-low">Price: Low to High</option>
                        <option value="price-high">Price: High to Low</option>
                        <option value="time-low">Time: Fastest First</option>
                    </select>
                </div>
            </div>

            <!-- Machines Grid -->
            <div class="machines-grid" id="machinesGrid">
                <?php foreach ($machines as $machine): ?>
                <div class="machine-card" 
                     data-status="<?php echo $machine['status']; ?>" 
                     data-capacity="<?php echo $machine['capacity']; ?>"
                     data-price="<?php echo $machine['price_per_use']; ?>"
                     data-time="<?php echo $machine['washing_time']; ?>"
                     data-name="<?php echo strtolower($machine['machine_name']); ?>">
                    <a href="booking.php?machine=<?php echo urlencode($machine['machine_name']); ?>" class="machine-link">
                        <p class="machine-status <?php echo $machine['status'] === 'ว่าง' ? 'status-available' : ($machine['status'] === 'ไม่ใช้งาน' ? 'status-out-of-service' : 'status-in-use'); ?>">
                            <?php echo $machine['status']; ?>
                        </p>
                        <?php if ($machine['status'] === 'กำลังทำงาน' || $machine['status'] === 'รอเริ่มทำงาน'): ?>
                        <div class="machine-timer-display">
                            <span class="timer-label"><?php echo $machine['status'] === 'กำลังทำงาน' ? 'Ends in:' : 'Starts in:'; ?></span>
                            <span class="timer-value" id="timer_<?php echo preg_replace('/[^a-zA-Z0-9]/', '_', $machine['machine_name']); ?>_remaining">00:00</span>
                        </div>
                        <script>
                            // Initialize timer for this machine based on status
                            document.addEventListener('DOMContentLoaded', function() {
                                <?php if ($machine['status'] === 'กำลังทำงาน' && !empty($machine['end_time'])): ?>
                                    updateMachineTimer('<?php echo addslashes($machine['machine_name']); ?>', new Date('<?php echo $machine['end_time']; ?>').getTime());
                                <?php elseif ($machine['status'] === 'รอเริ่มทำงาน' && !empty($machine['start_time'])): ?>
                                    updateReservationTimer('<?php echo addslashes($machine['machine_name']); ?>', new Date('<?php echo $machine['start_time']; ?>').getTime());
                                <?php endif; ?>
                            });
                        </script>
                        <?php endif; ?>
                        <img src="<?php echo $machine['machine_images']; ?>" alt="<?php echo $machine['machine_name']; ?>" class="machine-image">
                        <h3><?php echo $machine['machine_name']; ?></h3>
                        <p><i class="material-icons" style="font-size: 16px; vertical-align: middle;">scale</i> Capacity: <?php echo $machine['capacity']; ?> kg</p>
                        <p><i class="material-icons" style="font-size: 16px; vertical-align: middle;">payments</i> Price: <?php echo $machine['price_per_use']; ?> ฿</p>
                        <p><i class="material-icons" style="font-size: 16px; vertical-align: middle;">schedule</i> Time: <?php echo $machine['washing_time']; ?> min</p>
                        
                        <?php if ($machine['status'] === 'ว่าง'): ?>
                            <button class="booking-button">Book Now</button>
                        <?php else: ?>
                            <button class="booking-button" disabled>
                                <?php 
                                switch($machine['status']) {
                                    case 'กำลังทำงาน':
                                        echo 'In Use';
                                        break;
                                    case 'รอเริ่มทำงาน':
                                        echo 'Reserved';
                                        break;
                                    case 'ไม่เสร็จ':
                                        echo 'Incomplete';
                                        break;
                                    case 'เสร็จสิ้น':
                                        echo 'Completed';
                                        break;
                                    case 'ไม่ใช้งาน':
                                        echo 'Out of Service';
                                        break;
                                    default:
                                        echo 'In Use';
                                        break;
                                }
                                ?>
                            </button>
                        <?php endif; ?>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Empty State -->
            <div class="empty-state" id="emptyState">
                <i class="material-icons">search_off</i>
                <h3>No machines found</h3>
                <p>We couldn't find any machines matching your criteria</p>
                <button class="reset-btn" onclick="resetSearch()">Reset Search</button>
            </div>

        </div>
        <?php endif; ?>
    </div>

    <script>
        <?php if ($isAdmin): ?>
        // Admin Functions
        function editMachine(machineName) {
            fetch(`dashboard.php?get_machine=${encodeURIComponent(machineName)}`, {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(machine => {
                if (machine.error) {
                    throw new Error(machine.error);
                }
                
                const form = document.getElementById('addMachineForm');
                form.setAttribute('enctype', 'multipart/form-data');
                form.setAttribute('method', 'POST');
                
                form.innerHTML = `
                    <div class="form-group">
                        <label for="machine_name">Machine Name</label>
                        <input type="text" id="machine_name" name="machine_name" value="${machine.machine_name}" required>
                    </div>

                    <div class="form-group">
                        <label for="serial_number">Serial Number</label>
                        <input type="text" id="serial_number" name="serial_number" value="${machine.serial_number}" required>
                    </div>

                    <div class="form-group">
                        <label for="capacity">Capacity (KG)</label>
                        <input type="text" id="capacity" name="capacity" value="${machine.capacity}" required>
                    </div>

                    <div class="form-group">
                        <label for="price_per_use">Price per Use (THB)</label>
                        <input type="text" id="price_per_use" name="price_per_use" value="${machine.price_per_use}" required>
                    </div>

                    <div class="form-group">
                        <label for="washing_time">Washing Time (Minutes)</label>
                        <input type="text" id="washing_time" name="washing_time" value="${machine.washing_time}" required>
                    </div>

                    <div class="form-group file-upload">
                        <label class="file-upload-label">
                            <span class="file-upload-icon">📁</span>
                            <span class="file-upload-text">Change Machine Photo</span>
                            <input type="file" name="machine_image" accept="image/*" style="display: none;">
                        </label>
                        <div class="selected-file-name"></div>
                        <div class="image-preview">
                            <img src="${machine.machine_images}" alt="Preview">
                        </div>
                    </div>

                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="old_machine_name" value="${machine.machine_name}">
                    <input type="hidden" name="current_image" value="${machine.machine_images}">

                    <div class="modal-buttons">
                        <button type="button" class="cancel-btn" onclick="closeAddMachineModal()">Cancel</button>
                        <button type="submit" class="submit-btn">Save Changes</button>
                    </div>
                `;
                
                document.querySelector('#addMachineModal h2').textContent = 'Edit Machine';
                document.getElementById('addMachineModal').style.display = 'block';
                
                initializeFileUpload();
                
                form.onsubmit = function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    
                    fetch('dashboard.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Machine updated successfully!');
                            closeAddMachineModal();
                            window.location.reload();
                        } else {
                            alert('Error: ' + (data.error || 'Update failed'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to update machine: ' + error.message);
                    });
                };
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to load machine details: ' + error.message);
            });
        }

        function initializeFileUpload() {
            const fileInput = document.querySelector('.file-upload input[type="file"]');
            const previewContainer = document.querySelector('.image-preview');
            const fileNameDisplay = document.querySelector('.selected-file-name');
            const previewImage = previewContainer?.querySelector('img');

            if (!fileInput || !previewContainer || !fileNameDisplay) {
                return;
            }

            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.addEventListener('load', function() {
                        if (previewImage) {
                            previewImage.src = this.result;
                            previewContainer.classList.add('active');
                        }
                    });
                    fileNameDisplay.textContent = file.name;
                    reader.readAsDataURL(file);
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const addMachineForm = document.getElementById('addMachineForm');
            
            if (addMachineForm) {
                addMachineForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    formData.append('action', 'add_machine');
                    
                    fetch('dashboard.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Machine added successfully!');
                            closeAddMachineModal();
                            window.location.reload();
                        } else {
                            alert('Error: ' + (data.error || 'Failed to add machine'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to add machine: ' + error.message);
                    });
                });
            }
        });

        function showStatusChangeModal(machineName, currentStatus) {
            document.getElementById('currentMachineName').value = machineName;
            
            // Set the current status as selected in the dropdown
            const statusSelect = document.getElementById('statusSelect');
            statusSelect.value = currentStatus;
            
            document.getElementById('statusChangeModal').style.display = 'block';
        }
        
        function closeStatusChangeModal() {
            document.getElementById('statusChangeModal').style.display = 'none';
        }
        
        function confirmStatusChange() {
            const machineName = document.getElementById('currentMachineName').value;
            const newStatus = document.getElementById('statusSelect').value;
            
            const formData = new FormData();
            formData.append('action', 'toggle_status');
            formData.append('machine_name', machineName);
            formData.append('new_status', newStatus);
            
            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
        
        // Keep the original function for backward compatibility if needed
        function toggleMachineStatus(machineName) {
            // Open the status change modal instead of just toggling
            showStatusChangeModal(machineName, ''); // Pass empty for current status, will be fetched separately if needed
        }

        function deleteMachine(machineName) {
            if (confirm('Are you sure you want to delete this machine? This machine will be hidden from the UI but the record will remain in the database.')) {
                console.log('Deleting machine:', machineName);
                fetch('dashboard.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete&machine_name=${encodeURIComponent(machineName)}`
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Delete response:', data);
                    if (data.success) {
                        console.log('About to show alert and reload page...');
                        alert('Machine deleted successfully!');
                        console.log('Alert dismissed, reloading page now...');
                        console.log('Calling location.reload()');
                        location.reload();
                        console.log('After location.reload() call');
                    } else {
                        alert('Error: ' + (data.error || 'Failed to delete machine'));
                        console.error('Delete error:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert('Failed to delete machine: ' + error.message);
                });
            }
        }

        function showAddMachineModal() {
            document.getElementById('addMachineModal').style.display = 'block';
        }

        function closeAddMachineModal() {
            document.getElementById('addMachineModal').style.display = 'none';
            location.reload();
        }

        <?php else: ?>
        // User Functions
        let currentSearchMode = 'all';
        let currentFilter = 'all';
        let lastSearchType = null;

        document.addEventListener('DOMContentLoaded', function() {
            updateResultsCount();
            
            document.getElementById('smartSearch').addEventListener('focus', function() {
                document.getElementById('suggestions').classList.add('active');
            });

            document.getElementById('smartSearch').addEventListener('blur', function() {
                setTimeout(() => {
                    document.getElementById('suggestions').classList.remove('active');
                }, 200);
            });

            document.getElementById('smartSearch').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    performSmartSearch();
                    document.getElementById('suggestions').classList.remove('active');
                }
            });
        });

        function selectQuestion(type) {
            document.querySelectorAll('.question-card').forEach(card => {
                card.classList.remove('active');
            });
            
            event.target.closest('.question-card').classList.add('active');
            
            currentSearchMode = type;
            const searchInput = document.getElementById('smartSearch');
            const modeIndicator = document.getElementById('searchMode');
            
            switch(type) {
                case 'weight':
                    searchInput.placeholder = 'Enter weight in kg (e.g., 7 kg or just 7)';
                    modeIndicator.innerHTML = '<i class="material-icons">scale</i><span>By Weight</span>';
                    break;
                case 'budget':
                    searchInput.placeholder = 'Enter your budget (e.g., 50 baht or just 50)';
                    modeIndicator.innerHTML = '<i class="material-icons">payments</i><span>By Budget</span>';
                    break;
                case 'time':
                    searchInput.placeholder = 'Enter time in minutes (e.g., 30 min or just 30)';
                    modeIndicator.innerHTML = '<i class="material-icons">schedule</i><span>By Time</span>';
                    break;
                case 'available':
                    searchInput.value = '';
                    modeIndicator.innerHTML = '<i class="material-icons">check_circle</i><span>Available Now</span>';
                    currentFilter = 'ว่าง';
                    filterMachines('ว่าง');
                    
                    const availableCount = document.querySelectorAll('[data-status="ว่าง"]').length;
                    if (availableCount > 0) {
                        showRecommendation(
                            'Available Machines', 
                            'These machines are free and ready for immediate use. Book now to secure your spot!',
                            availableCount
                        );
                    }
                    return;
            }
            
            searchInput.focus();
        }

        function applySuggestion(text) {
            document.getElementById('smartSearch').value = text;
            performSmartSearch();
        }

        function performSmartSearch() {
            const input = document.getElementById('smartSearch').value.toLowerCase().trim();
            
            if (!input) {
                resetSearch();
                return;
            }

            const cards = document.querySelectorAll('.machine-card');
            let visibleCount = 0;
            let recommendedMachines = [];
            const number = parseFloat(input.match(/\d+\.?\d*/)?.[0]);

            cards.forEach(card => {
                card.classList.remove('recommended');
                let shouldShow = false;
                let isRecommended = false;

                const capacity = parseFloat(card.dataset.capacity);
                const price = parseFloat(card.dataset.price);
                const time = parseFloat(card.dataset.time);
                const status = card.dataset.status;
                const name = card.dataset.name;

                if (currentSearchMode === 'weight' && number) {
                    if (capacity >= number) {
                        shouldShow = true;
                        if (capacity <= number * 1.5) {
                            isRecommended = true;
                        }
                    }
                    lastSearchType = 'weight';
                } else if (currentSearchMode === 'budget' && number) {
                    if (price <= number) {
                        shouldShow = true;
                        if (price >= number * 0.7) {
                            isRecommended = true;
                        }
                    }
                    lastSearchType = 'budget';
                } else if (currentSearchMode === 'time' && number) {
                    if (time <= number) {
                        shouldShow = true;
                        if (time <= number * 0.8) {
                            isRecommended = true;
                        }
                    }
                    lastSearchType = 'time';
                } else {
                    if (input.includes('kg') || input.includes('kilo')) {
                        if (number && capacity >= number) {
                            shouldShow = true;
                            if (capacity <= number * 1.5) isRecommended = true;
                        }
                        lastSearchType = 'weight';
                    } else if (input.includes('baht') || input.includes('฿') || input.includes('budget') || input.includes('under')) {
                        if (number && price <= number) {
                            shouldShow = true;
                            if (price >= number * 0.7) isRecommended = true;
                        }
                        lastSearchType = 'budget';
                    } else if (input.includes('min') || input.includes('quick') || input.includes('fast')) {
                        if (number && time <= number) {
                            shouldShow = true;
                            if (time <= number * 0.8) isRecommended = true;
                        } else if (!number) {
                            shouldShow = true;
                            if (time <= 30) isRecommended = true;
                        }
                        lastSearchType = 'time';
                    } else if (input.includes('available') || input.includes('free') || input.includes('now')) {
                        shouldShow = status === 'ว่าง';
                        isRecommended = shouldShow;
                        lastSearchType = 'available';
                    } else {
                        shouldShow = name.includes(input) || 
                                   capacity.toString().includes(input) || 
                                   price.toString().includes(input);
                    }
                }

                if (currentFilter !== 'all' && status !== currentFilter) {
                    shouldShow = false;
                    isRecommended = false;
                }

                if (shouldShow && status === 'ว่าง' && isRecommended) {
                    card.classList.add('recommended');
                    recommendedMachines.push(card);
                }

                card.style.display = shouldShow ? 'block' : 'none';
                if (shouldShow) visibleCount++;
            });

            updateResultsCount();
            
            const emptyState = document.getElementById('emptyState');
            const grid = document.getElementById('machinesGrid');
            
            if (visibleCount === 0) {
                grid.style.display = 'none';
                emptyState.classList.add('active');
            } else {
                grid.style.display = 'grid';
                emptyState.classList.remove('active');
            }

            if (recommendedMachines.length > 0) {
                let recommendText = '';
                let recommendTitle = '';
                
                switch(lastSearchType) {
                    case 'weight':
                        recommendTitle = `Perfect for ${number} kg!`;
                        recommendText = `These machines have enough capacity for your ${number} kg of clothes. We recommend machines closest to your needs for best efficiency.`;
                        break;
                    case 'budget':
                        recommendTitle = `Best Value within ${number} ฿`;
                        recommendText = `These machines fit your ${number} ฿ budget and offer the best value for money.`;
                        break;
                    case 'time':
                        recommendTitle = number ? `Done in ${number} minutes or less` : `Fastest Machines`;
                        recommendText = number ? 
                            `These machines will complete your wash within ${number} minutes.` :
                            `These are our fastest washing machines for when you're in a hurry.`;
                        break;
                    case 'available':
                        recommendTitle = `Ready to Use Now`;
                        recommendText = `These machines are available and ready for immediate booking.`;
                        break;
                    default:
                        recommendTitle = `Best Matches Found`;
                        recommendText = `Based on your search, these machines are the best fit for your needs.`;
                }
                
                showRecommendation(recommendTitle, recommendText, recommendedMachines.length);
            } else if (visibleCount > 0) {
                let infoText = '';
                switch(lastSearchType) {
                    case 'weight':
                        infoText = `Showing all machines that can handle ${number} kg or more.`;
                        break;
                    case 'budget':
                        infoText = `Showing all machines within your ${number} ฿ budget.`;
                        break;
                    case 'time':
                        infoText = `Showing all machines that complete washing in ${number} minutes or less.`;
                        break;
                }
                if (infoText) {
                    showRecommendation('Search Results', infoText, visibleCount);
                }
            }
        }

        function showRecommendation(title, text, count = 0) {
            const banner = document.getElementById('recommendationBanner');
            document.getElementById('recommendationTitle').textContent = title;
            document.getElementById('recommendationText').textContent = text;
            
            if (count > 0) {
                document.getElementById('recommendedCount').textContent = 
                    count === 1 ? '1 machine recommended' : `${count} machines recommended`;
                document.getElementById('recommendedCount').style.display = 'inline-block';
            } else {
                document.getElementById('recommendedCount').style.display = 'none';
            }
            
            banner.classList.add('active');
            
            setTimeout(() => {
                banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 300);
        }

        function closeRecommendation() {
            document.getElementById('recommendationBanner').classList.remove('active');
        }

        function filterMachines(status) {
            currentFilter = status;
            
            document.querySelectorAll('.filter-button').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.closest('.filter-button').classList.add('active');

            const cards = document.querySelectorAll('.machine-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardStatus = card.dataset.status;
                
                if (status === 'all') {
                    card.style.display = 'block';
                    visibleCount++;
                } else if (status === 'in-use') {
                    // Show machines that are either in progress or waiting to start
                    if (cardStatus === 'กำลังทำงาน' || cardStatus === 'รอเริ่มทำงาน') {
                        card.style.display = 'block';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                } else {
                    // For other statuses like 'ว่าง'
                    if (cardStatus === status) {
                        card.style.display = 'block';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                }
            });

            updateResultsCount();
            
            const emptyState = document.getElementById('emptyState');
            const grid = document.getElementById('machinesGrid');
            
            if (visibleCount === 0) {
                grid.style.display = 'none';
                emptyState.classList.add('active');
            } else {
                grid.style.display = 'grid';
                emptyState.classList.remove('active');
            }

            if (status === 'ว่าง') {
                const availableCount = document.querySelectorAll('[data-status="ว่าง"]').length;
                if (availableCount > 0) {
                    showRecommendation(
                        'Available Machines', 
                        'These machines are free and ready for immediate use. Book now to secure your spot!',
                        availableCount
                    );
                }
            } else {
                closeRecommendation();
            }
        }

        function updateResultsCount() {
            const cards = document.querySelectorAll('.machine-card');
            let visibleCount = 0;
            
            cards.forEach(card => {
                if (window.getComputedStyle(card).display !== 'none') {
                    visibleCount++;
                }
            });
            
            document.getElementById('resultsCount').textContent = visibleCount;
        }

        function sortMachines() {
            const sortValue = document.getElementById('sortSelect').value;
            const grid = document.getElementById('machinesGrid');
            const cards = Array.from(document.querySelectorAll('.machine-card'));
            
            cards.sort((a, b) => {
                const aCapacity = parseFloat(a.dataset.capacity);
                const bCapacity = parseFloat(b.dataset.capacity);
                const aPrice = parseFloat(a.dataset.price);
                const bPrice = parseFloat(b.dataset.price);
                const aTime = parseFloat(a.dataset.time);
                const bTime = parseFloat(b.dataset.time);
                const aStatus = a.dataset.status;
                const bStatus = b.dataset.status;
                
                if (sortValue === 'default') {
                    if (aStatus === 'ว่าง' && bStatus !== 'ว่าง') return -1;
                    if (aStatus !== 'ว่าง' && bStatus === 'ว่าง') return 1;
                    
                    const aRecommended = a.classList.contains('recommended');
                    const bRecommended = b.classList.contains('recommended');
                    if (aRecommended && !bRecommended) return -1;
                    if (!aRecommended && bRecommended) return 1;
                    
                    return aCapacity - bCapacity;
                }
                
                switch(sortValue) {
                    case 'capacity-low':
                        return aCapacity - bCapacity;
                    case 'capacity-high':
                        return bCapacity - aCapacity;
                    case 'price-low':
                        return aPrice - bPrice;
                    case 'price-high':
                        return bPrice - aPrice;
                    case 'time-low':
                        return aTime - bTime;
                    default:
                        return 0;
                }
            });
            
            cards.forEach(card => grid.appendChild(card));
        }

        function resetSearch() {
            document.getElementById('smartSearch').value = '';
            
            document.querySelectorAll('.question-card').forEach(card => {
                card.classList.remove('active');
            });
            
            currentSearchMode = 'all';
            currentFilter = 'all';
            
            document.getElementById('searchMode').innerHTML = 
                '<i class="material-icons">search</i><span>Search anything</span>';
            
            document.querySelectorAll('.filter-button').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector('[data-filter="all"]').classList.add('active');
            
            document.querySelectorAll('.machine-card').forEach(card => {
                card.style.display = 'block';
                card.classList.remove('recommended');
            });
            
            closeRecommendation();
            
            document.getElementById('emptyState').classList.remove('active');
            document.getElementById('machinesGrid').style.display = 'grid';
            
            updateResultsCount();
            
            document.getElementById('sortSelect').value = 'default';
            sortMachines();
        }
        
        function updateMachineTimer(machineName, endTime) {
            if (!endTime) return;
            
            const timerId = 'timer_' + machineName.replace(/[^a-zA-Z0-9]/g, '_') + '_remaining';
            const timerElement = document.getElementById(timerId);
            
            if (!timerElement) return;
            
            function updateTimer() {
                const now = new Date().getTime();
                const distance = endTime - now;
                
                if (distance > 0) {
                    const minutes = Math.floor(distance / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    
                    const timeString = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                    
                    if (timerElement.textContent !== timeString) {
                        timerElement.textContent = timeString;
                    }
                } else {
                    // Timer expired
                    if (timerElement.textContent !== '00:00') {
                        timerElement.textContent = '00:00';
                    }
                    
                    // Refresh the page to update the status
                    setTimeout(() => location.reload(), 2000);
                }
            }
            
            // Update immediately
            updateTimer();
            
            // Update every second
            setInterval(updateTimer, 1000);
        }
        
        // Function to update timer for 'รอเริ่มทำงาน' status (reservation start time)
        function updateReservationTimer(machineName, startTime) {
            if (!startTime) return;
            
            const timerId = 'timer_' + machineName.replace(/[^a-zA-Z0-9]/g, '_') + '_remaining';
            const timerElement = document.getElementById(timerId);
            
            if (!timerElement) return;
            
            function updateTimer() {
                const now = new Date().getTime();
                const distance = startTime - now;
                
                if (distance > 0) {
                    const minutes = Math.floor(distance / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    
                    const timeString = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                    
                    if (timerElement.textContent !== timeString) {
                        timerElement.textContent = timeString;
                    }
                } else {
                    // Timer expired - reservation should start now
                    if (timerElement.textContent !== '00:00') {
                        timerElement.textContent = '00:00';
                    }
                    
                    // Refresh the page to update the status
                    setTimeout(() => location.reload(), 2000);
                }
            }
            
            // Update immediately
            updateTimer();
            
            // Update every second
            setInterval(updateTimer, 1000);
        }

        <?php endif; ?>

        // Common function to close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>

</body>
</html>