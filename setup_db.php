<?php
/**
 * SETUP DATABASE - Club Connect
 * This script runs the consolidated init.sql file.
 */
$host = "db"; // Using 'db' from config.php or '127.0.0.1' depending on environment
$user = "root";
$pass = "root";
$dbname = "club_management";

// Try to get host from config if it exists
if (file_exists('config.php')) {
    require 'config.php';
}

try {
    // 1. Connect without DB to ensure it exists
    $pdo_base = new PDO("mysql:host=$host;charset=utf8", $user, $pass);
    $pdo_base->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo_base->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8 COLLATE utf8_general_ci");
    echo "Database `$dbname` established.<br>";

    // 2. Connect to the specific DB
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 3. Run consolidated init.sql
    $sql = file_get_contents('init.sql');
    if ($sql === false) {
        throw new Exception("Unable to find init.sql");
    }

    // Execute the SQL. Note: exec() might not handle multiple queries perfectly in all drivers,
    // but the MySQL driver usually handles it if they are separated by semicolons.
    $pdo->exec($sql);
    echo "<h4>✅ Database initialization successful!</h4>";
    echo "<p>Schema and base data have been applied from init.sql.</p>";
    echo "<a href='dashboard.php'>Go to Dashboard</a>";

} catch (Exception $e) {
    echo "<h4 style='color:red;'>❌ Setup error:</h4>" . $e->getMessage();
}
?>
