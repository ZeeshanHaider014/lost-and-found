<?php
require_once 'db.php';

echo "<div style='font-family:sans-serif; padding:30px;'>";
echo "<h2 style='color:green;'>✅ Database connected successfully!</h2>";

// Check all tables exist
$tables = ['users', 'categories', 'items', 'claims', 'status_log'];
echo "<h3>Tables found:</h3><ul>";
foreach ($tables as $table) {
    $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
    if ($stmt->rowCount() > 0) {
        echo "<li style='color:green;'>✅ $table</li>";
    } else {
        echo "<li style='color:red;'>❌ $table — NOT FOUND</li>";
    }
}
echo "</ul>";

// Check categories loaded
$stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
$row  = $stmt->fetch();
echo "<p>Categories in DB: <strong>" . $row['total'] . "</strong> (should be 9)</p>";
echo "</div>";
?>