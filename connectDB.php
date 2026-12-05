<?php
/**
 * Jamoon Laundry Management System - Database Connection
 * 
 * This file establishes a secure connection to the MySQL database
 * using PDO (PHP Data Objects) with proper error handling.
 * 
 * For XAMPP installations:
 * - Host: localhost
 * - Username: root
 * - Password: (empty)
 * - Database: jamoon_laundry
 * 
 * For production deployments, consider using environment variables
 * or a configuration file for security.
 */







define('DB_HOST', getenv('DB_HOST') ?: 'localhost');      
define('DB_USERNAME', getenv('DB_USERNAME') !== false ? getenv('DB_USERNAME') : 'root');
define('DB_PASSWORD', getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '');
define('DB_NAME', getenv('DB_NAME') ?: 'jamoon_laundry'); 
define('DB_CHARSET', 'utf8mb4');     

define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        
    PDO::ATTR_EMULATE_PREPARES   => false,                   
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"      
]);





try {
    
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );
    
    
    $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, DB_OPTIONS);
    
    
    $pdo->query('SELECT 1');
    
} catch (PDOException $e) {
    
    
    
    error_log('Database Connection Error: ' . $e->getMessage());
    
    
    $errorMessage = '';
    
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        $errorMessage = 'Database not found. Please create the database first.';
    } elseif (strpos($e->getMessage(), 'Access denied') !== false) {
        $errorMessage = 'Database access denied. Please check username/password.';
    } elseif (strpos($e->getMessage(), 'Connection refused') !== false) {
        $errorMessage = 'Database server is not running. Please start MySQL service.';
    } else {
        $errorMessage = 'Unable to connect to database. Please check configuration.';
    }
    
    
    if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
        
        die('<h2>Database Connection Failed</h2>' . 
            '<p><strong>Error:</strong> ' . $errorMessage . '</p>' .
            '<p><strong>Details:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>' .
            '<p>Please check your database configuration in connectDB.php</p>');
    } else {
        
        die('<h2>Service Temporarily Unavailable</h2>' . 
            '<p>We\'re experiencing technical difficulties. Please try again later.</p>');
    }
}









function testDatabaseConnection() {
    global $pdo;
    try {
        $stmt = $pdo->query('SELECT 1');
        return $stmt !== false;
    } catch (Exception $e) {
        return false;
    }
}





function getDatabaseInfo() {
    global $pdo;
    try {
        $info = [
            'host' => DB_HOST,
            'database' => DB_NAME,
            'charset' => DB_CHARSET,
            'server_version' => $pdo->getAttribute(PDO::ATTR_SERVER_VERSION),
            'client_version' => $pdo->getAttribute(PDO::ATTR_CLIENT_VERSION)
        ];
        return $info;
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}











?>
