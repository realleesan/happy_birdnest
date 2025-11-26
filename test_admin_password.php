<?php
/**
 * Test script to verify admin password hash.
 * Usage: upload to web root and open in browser (remove after use).
 *
 * This script will:
 *  - connect to database via includes/database.php
 *  - select any user with username 'admin' or email 'admin@happybirdnest.vn'
 *  - show basic info and run password_verify('admin123', password_hash)
 *
 * IMPORTANT: delete this file after testing.
 */

// Load config and database helper
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';

try {
    // getConnection() returns a PDO instance from includes/database.php
    $pdo = getConnection();
} catch (Exception $e) {
    echo "<h2>Database connection error</h2>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    exit;
}

$testPassword = 'admin123';

$sql = "SELECT user_id, username, email, password_hash, role, is_active FROM users WHERE username = ? OR email = ? ORDER BY user_id LIMIT 5";
$stmt = $pdo->prepare($sql);
$stmt->execute(['admin', 'admin@happybirdnest.vn']);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Admin password check</h2>";
if (empty($rows)) {
    echo "<p>No users found with username 'admin' or email 'admin@happybirdnest.vn'.</p>";
    exit;
}

echo "<table border='1' cellpadding='6' cellspacing='0'>";
echo "<tr><th>user_id</th><th>username</th><th>email</th><th>role</th><th>is_active</th><th>password_verify('admin123')</th><th>password_hash (partial)</th></tr>";
foreach ($rows as $row) {
    $verify = password_verify($testPassword, $row['password_hash']) ? 'MATCH' : 'NO MATCH';
    // show only first 20 chars of hash for safety
    $partialHash = htmlspecialchars(substr($row['password_hash'], 0, 20) . '...');
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['user_id']) . "</td>";
    echo "<td>" . htmlspecialchars($row['username']) . "</td>";
    echo "<td>" . htmlspecialchars($row['email']) . "</td>";
    echo "<td>" . htmlspecialchars($row['role']) . "</td>";
    echo "<td>" . htmlspecialchars($row['is_active']) . "</td>";
    echo "<td><strong>" . $verify . "</strong></td>";
    echo "<td><code>" . $partialHash . "</code></td>";
    echo "</tr>";
}
echo "</table>";

echo "<p><strong>Reminder:</strong> delete <code>test_admin_password.php</code> from the server after you finish testing.</p>";


