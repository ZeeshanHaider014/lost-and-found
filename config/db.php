<?php
$host     = 'localhost';
$dbname   = 'lost_found_db';
$username = 'root';
$password = ''; // XAMPP default is empty password

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("
        <div style='font-family:sans-serif; padding:30px; color:red;'>
            <h2>Database Connection Failed</h2>
            <p>" . $e->getMessage() . "</p>
        </div>
    ");
}
?>