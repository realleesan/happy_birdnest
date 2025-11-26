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
    
    // Debug session info
    error_log("Add to cart - Session ID: " . session_id());
    error_log("Add to cart - User ID: " . ($_SESSION['user_id'] ?? 'Not set'));
    error_log("Add to cart - Session data: " . print_r($_SESSION, true));
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng',
            'require_login' => true,
            'debug' => [
                'session_id' => session_id(),
                'user_id' => $_SESSION['user_id'] ?? 'Not set',
                'session_data' => $_SESSION
            ]
        ]);
        exit();
    }
    
    // Get POST data
    $product_id = $_POST['product_id'] ?? null;
    $quantity = $_POST['quantity'] ?? 1;
    
    // Validate input
    if (empty($product_id) || !is_numeric($product_id)) {
        echo json_encode([
            'success' => false,
            'message' => 'ID sản phẩm không hợp lệ'
        ]);
        exit();
    }
    
    $quantity = max(1, (int)$quantity);
    $user_id = $_SESSION['user_id'];
    
    // Check if product exists and is active
    $stmt = $pdo->prepare("
        SELECT product_id, product_name, price, stock_quantity 
        FROM products 
        WHERE product_id = ? AND is_active = 1
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode([
            'success' => false,
            'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh'
        ]);
        exit();
    }
    
    // Check stock availability
    if ($product['stock_quantity'] > 0 && $quantity > $product['stock_quantity']) {
        echo json_encode([
            'success' => false,
            'message' => 'Số lượng yêu cầu vượt quá số lượng tồn kho (' . $product['stock_quantity'] . ' sản phẩm)'
        ]);
        exit();
    }
    
    // Check if product is already in cart
    $stmt = $pdo->prepare("
        SELECT cart_id, quantity 
        FROM cart 
        WHERE user_id = ? AND product_id = ?
    ");
    $stmt->execute([$user_id, $product_id]);
    $existing_cart = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_cart) {
        // Update existing cart item
        $new_quantity = $existing_cart['quantity'] + $quantity;
        
        // Check if new quantity exceeds stock
        if ($product['stock_quantity'] > 0 && $new_quantity > $product['stock_quantity']) {
            echo json_encode([
                'success' => false,
                'message' => 'Tổng số lượng trong giỏ hàng vượt quá số lượng tồn kho'
            ]);
            exit();
        }
        
        $stmt = $pdo->prepare("
            UPDATE cart 
            SET quantity = ?, created_at = NOW() 
            WHERE cart_id = ?
        ");
        $stmt->execute([$new_quantity, $existing_cart['cart_id']]);
        
        $message = "Đã cập nhật số lượng sản phẩm trong giỏ hàng";
    } else {
        // Add new item to cart
        $stmt = $pdo->prepare("
            INSERT INTO cart (user_id, product_id, quantity, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $product_id, $quantity]);
        
        $message = "Đã thêm sản phẩm vào giỏ hàng thành công";
    }
    
    // Get updated cart count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as item_count, SUM(quantity) as total_quantity 
        FROM cart 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => $message,
        'cart_count' => (int)$cart_info['item_count'],
        'cart_quantity' => (int)$cart_info['total_quantity'],
        'product' => [
            'id' => $product['product_id'],
            'name' => $product['product_name'],
            'price' => $product['price'],
            'quantity' => $quantity
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Add to cart error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Có lỗi xảy ra khi thêm sản phẩm vào giỏ hàng'
    ]);
} catch (Exception $e) {
    error_log("Add to cart error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Có lỗi xảy ra: ' . $e->getMessage()
    ]);
}
?>
