<?php
/**
 * ONYX Watch Store - Database Connection
 * Uses PDO with Prepared Statements & Exception Handling
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_host = 'localhost';
$db_name = 'onyx_db';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

$dsn = "mysql:host=$db_host;dbname=$db_name;charset=$db_charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // Log detailed error to log file
    $log_path = __DIR__ . '/../logs/error.log';
    $log_message = "[" . date('Y-m-d H:i:s') . "] Database Connection Error: " . $e->getMessage() . "\n";
    @error_log($log_message, 3, $log_path);

    // If database doesn't exist yet, offer easy setup redirect
    if ($e->getCode() == 1049 || strpos($e->getMessage(), "Unknown database") !== false) {
        $setup_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/Onyx/setup.php";
        die("
            <div style='font-family: sans-serif; background: #0a0c10; color: #fff; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;'>
                <div style='background: #2B2B2B; border: 1px solid #C9A227; border-radius: 12px; padding: 40px; max-width: 550px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.3), 0 0 25px rgba(201,162,39,0.2);'>
                    <h2 style='color: #C9A227; margin-top: 0; font-size: 24px; font-family: serif; letter-spacing: 1px;'>ONYX Store Setup Required</h2>
                    <p style='color: #D4D4D8; font-size: 15px; line-height: 1.6;'>Database <code>onyx_db</code> has not been initialized yet. Click below to run the one-click database installer and seed default catalog data.</p>
                    <a href='$setup_url' style='display: inline-block; background: #C9A227; color: #FFFFFF; font-weight: bold; text-decoration: none; padding: 12px 28px; border-radius: 6px; margin-top: 15px;'>Run Database Setup &rarr;</a>
                </div>
            </div>
        ");
    }

    // Generic fallback error message
    die("
        <div style='font-family: sans-serif; background: #0a0c10; color: #fff; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;'>
            <div style='background: #141720; border: 1px solid #e53e3e; border-radius: 12px; padding: 40px; max-width: 550px; text-align: center;'>
                <h2 style='color: #fc8181; margin-top: 0;'>Service Temporarily Unavailable</h2>
                <p style='color: #a0aec0;'>We are currently experiencing technical difficulties connecting to the system. Please ensure your MySQL server is running in XAMPP and try again.</p>
            </div>
        </div>
    ");
}
