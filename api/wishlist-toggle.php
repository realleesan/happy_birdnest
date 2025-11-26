<?php
/**
 * Wishlist Toggle API
 * Xử lý thêm/xóa sản phẩm khỏi wishlist
 */

// Include config trước để force HTTPS redirect nếu cần (cho non-AJAX requests)
require_once __DIR__ . '/../includes/config.php';

// Bắt đầu session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set content type
header('Content-Type: application/json');

// Kiểm tra method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit;
}

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Bạn cần đăng nhập để sử dụng tính năng này',
        'require_login' => true
    ]);
    exit;
}

// Lấy dữ liệu từ request
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : '';

// Validate input
if ($product_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID sản phẩm không hợp lệ'
    ]);
    exit;
}

if (!in_array($action, ['add', 'remove'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Hành động không hợp lệ'
    ]);
    exit;
}

try {
    // Kết nối database
    require_once __DIR__ . '/../includes/database.php';
    $db = getDB();
    $pdo = $db->getConnection();
    
    $user_id = $_SESSION['user_id'];
    
    // Kiểm tra sản phẩm có tồn tại không
    $product_check = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ? AND is_active = 1");
    $product_check->execute([$product_id]);
    
    if (!$product_check->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Sản phẩm không tồn tại hoặc đã bị vô hiệu hóa'
        ]);
        exit;
    }
    
    if ($action === 'add') {
        // Thêm vào wishlist
        try {
            $insert_stmt = $pdo->prepare("
                INSERT INTO wishlist (user_id, product_id) 
                VALUES (?, ?)
            ");
            $insert_stmt->execute([$user_id, $product_id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Đã thêm vào danh sách yêu thích',
                'action' => 'added'
            ]);
            
        } catch (PDOException $e) {
            // Nếu lỗi duplicate key, có nghĩa là đã tồn tại trong wishlist
            if ($e->getCode() == 23000) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Sản phẩm đã có trong danh sách yêu thích',
                    'action' => 'already_exists'
                ]);
            } else {
                throw $e;
            }
        }
        
    } else if ($action === 'remove') {
        // Xóa khỏi wishlist
        $delete_stmt = $pdo->prepare("
            DELETE FROM wishlist 
            WHERE user_id = ? AND product_id = ?
        ");
        $delete_stmt->execute([$user_id, $product_id]);
        
        if ($delete_stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Đã xóa khỏi danh sách yêu thích',
                'action' => 'removed'
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'message' => 'Sản phẩm không có trong danh sách yêu thích',
                'action' => 'not_found'
            ]);
        }
    }
    
} catch (PDOException $e) {
    error_log("Wishlist toggle error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Có lỗi xảy ra khi xử lý yêu cầu. Vui lòng thử lại sau.'
    ]);
} catch (Exception $e) {
    error_log("Wishlist toggle error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Có lỗi xảy ra. Vui lòng thử lại sau.'
    ]);
}
?>
