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

// ================================================================
// DATABASE CONFIGURATION
// ================================================================

// XAMPP Default Settings (Modify these values for your environment)
define('DB_HOST', 'localhost');      // Database server hostname
define('DB_USERNAME', 'root');       // Database username
define('DB_PASSWORD', '');           // Database password (empty for XAMPP)
define('DB_NAME', 'jamoon_laundry'); // Database name
define('DB_CHARSET', 'utf8mb4');     // Character set for full Unicode support

define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Throw exceptions on errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Return associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                   // Use real prepared statements
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"      // Set charset
]);

// ================================================================
// DATABASE CONNECTION
// ================================================================

try {
    // Create PDO connection string
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );
    
    // Establish database connection
    $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, DB_OPTIONS);
    
    // Optional: Test connection with a simple query
    $pdo->query('SELECT 1');
    
} catch (PDOException $e) {
    // Enhanced error handling for different scenarios
    
    // Log error details (in production, log to file instead of displaying)
    error_log('Database Connection Error: ' . $e->getMessage());
    
    // User-friendly error messages based on error type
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
    
    // Display error (customize based on environment)
    if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
        // Show detailed error in development
        die('<h2>Database Connection Failed</h2>' . 
            '<p><strong>Error:</strong> ' . $errorMessage . '</p>' .
            '<p><strong>Details:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>' .
            '<p>Please check your database configuration in connectDB.php</p>');
    } else {
        // Generic error for production
        die('<h2>Service Temporarily Unavailable</h2>' . 
            '<p>We\'re experiencing technical difficulties. Please try again later.</p>');
    }
}

// ================================================================
// HELPER FUNCTIONS
// ================================================================

/**
 * Test database connection
 * @return bool True if connection is working
 */
function testDatabaseConnection() {
    global $pdo;
    try {
        $stmt = $pdo->query('SELECT 1');
        return $stmt !== false;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get database statistics
 * @return array Database information
 */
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

// Optional: Uncomment for debugging (remove in production)
/*
if (isset($_GET['debug']) && $_GET['debug'] === 'db') {
    echo '<pre>';
    print_r(getDatabaseInfo());
    echo '</pre>';
    exit;
}
*/

?>
