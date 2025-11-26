<?php
/**
 * Reset admin password safely by generating a bcrypt hash via PHP
 * Usage: upload to web root and open in browser, then delete the file.
 *
 * This script will:
 *  - require config and database helpers
 *  - generate a bcrypt hash for the chosen password
 *  - update users matching user_id=1 OR username='admin' OR email='admin@happybirdnest.vn'
 *  - print results
 *
 * IMPORTANT: remove this file immediately after use.
 */

// Change this password if you want a different one
$newPassword = 'admin123';

// Load application bootstrap
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/database.php';

try {
    $pdo = getConnection(); // returns PDO
} catch (Exception $e) {
    echo "<h2>Database connection error</h2>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    exit;
}

// Generate password hash (bcrypt)
$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

// Prepare update statement
$sql = "UPDATE users SET password_hash = ? WHERE user_id = 1 OR username = ? OR email = ?";
$stmt = $pdo->prepare($sql);
$params = [$newHash, 'admin', 'admin@happybirdnest.vn'];

try {
    $success = $stmt->execute($params);
    $rowCount = $stmt->rowCount();
} catch (PDOException $e) {
    echo "<h2>Error updating password</h2>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    exit;
}

echo "<h2>Reset admin password result</h2>";
echo "<p>Target password: <strong>" . htmlspecialchars($newPassword) . "</strong></p>";
echo "<p>Generated hash length: <strong>" . strlen($newHash) . "</strong></p>";
echo "<p>Rows affected: <strong>" . htmlspecialchars($rowCount) . "</strong></p>";

// Verify update by selecting matching rows and checking password_verify
$checkSql = "SELECT user_id, username, email, password_hash FROM users WHERE user_id = 1 OR username = ? OR email = ? LIMIT 5";
$checkStmt = $pdo->prepare($checkSql);
$checkStmt->execute(['admin', 'admin@happybirdnest.vn']);
$rows = $checkStmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    echo "<p>No matching admin rows found after update.</p>";
} else {
    echo "<table border='1' cellpadding='6' cellspacing='0'>";
    echo "<tr><th>user_id</th><th>username</th><th>email</th><th>password_verify</th><th>hash (partial)</th></tr>";
    foreach ($rows as $row) {
        $verified = password_verify($newPassword, $row['password_hash']) ? 'MATCH' : 'NO MATCH';
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['user_id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
        echo "<td><strong>" . $verified . "</strong></td>";
        echo "<td><code>" . htmlspecialchars(substr($row['password_hash'], 0, 20) . '...') . "</code></td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<p><strong>Security reminder:</strong> delete <code>reset_admin_password.php</code> immediately after verifying the login works.</p>";


