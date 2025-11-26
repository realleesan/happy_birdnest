<?php
// Include config trước để force HTTPS redirect nếu cần (cho non-AJAX requests)
require_once __DIR__ . '/../includes/config.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure session cookie is set
if (!isset($_COOKIE[session_name()])) {
    setcookie(session_name(), session_id(), 0, '/');
}

// Set content type to JSON
header('Content-Type: application/json');

// Include database connection
require_once __DIR__ . '/../includes/database.php';

try {
    $db = getDB();
    $pdo = $db->getConnection();
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        echo json_encode([
            'success' => true,
            'cart_count' => 0,
            'cart_quantity' => 0
        ]);
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    
    // Get cart count and total quantity
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as item_count, 
            SUM(quantity) as total_quantity 
        FROM cart 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'cart_count' => (int)$cart_info['item_count'],
        'cart_quantity' => (int)$cart_info['total_quantity']
    ]);
    
} catch (PDOException $e) {
    error_log("Get cart count error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'cart_count' => 0,
        'cart_quantity' => 0
    ]);
} catch (Exception $e) {
    error_log("Get cart count error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'cart_count' => 0,
        'cart_quantity' => 0
    ]);
}
?>
