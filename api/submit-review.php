<?php
// Include config trước để force HTTPS redirect nếu cần (cho non-AJAX requests)
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Chỉ cho phép POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Kiểm tra đăng nhập
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Vui lòng đăng nhập để gửi đánh giá',
        'require_login' => true
    ]);
    exit();
}

// Kết nối database
require_once __DIR__ . '/../includes/database.php';
$db = getDB();
$pdo = $db->getConnection();

try {
    // Lấy dữ liệu từ POST
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
    $reviewer_name = trim($_POST['reviewer_name'] ?? '');
    $reviewer_email = trim($_POST['reviewer_email'] ?? '');
    $review_title = trim($_POST['review_title'] ?? '');
    $review_comment = trim($_POST['review_comment'] ?? '');
    
    // Validation
    $errors = [];
    
    if ($product_id <= 0) {
        $errors[] = 'ID sản phẩm không hợp lệ';
    }
    
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Vui lòng chọn đánh giá từ 1-5 sao';
    }
    
    if (empty($reviewer_name)) {
        $errors[] = 'Vui lòng nhập họ tên';
    }
    
    if (empty($reviewer_email) || !filter_var($reviewer_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Vui lòng nhập email hợp lệ';
    }
    
    if (empty($review_comment)) {
        $errors[] = 'Vui lòng nhập nội dung đánh giá';
    }
    
    // Kiểm tra sản phẩm có tồn tại không
    if ($product_id > 0) {
        $check_product = $pdo->prepare("SELECT product_id FROM products WHERE product_id = ? AND is_active = 1");
        $check_product->execute([$product_id]);
        if (!$check_product->fetch()) {
            $errors[] = 'Sản phẩm không tồn tại';
        }
    }
    
    if (!empty($errors)) {
        echo json_encode([
            'success' => false,
            'message' => 'Có lỗi xảy ra',
            'errors' => $errors
        ]);
        exit();
    }
    
    // Lấy user_id từ session (đã đăng nhập)
    $user_id = $_SESSION['user_id'];
    
    // Kiểm tra xem bảng có cột reviewer_name chưa
    $check_columns = $pdo->query("SHOW COLUMNS FROM product_reviews LIKE 'reviewer_name'");
    $has_reviewer_name = $check_columns->fetch();
    
    if ($has_reviewer_name) {
        // Bảng đã có cột mới, sử dụng cú pháp đầy đủ
        $insert_review = $pdo->prepare("
            INSERT INTO product_reviews 
            (product_id, user_id, rating, title, comment, reviewer_name, reviewer_email, is_approved) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ");
        
        $result = $insert_review->execute([
            $product_id,
            $user_id,
            $rating,
            $review_title,
            $review_comment,
            $reviewer_name,
            $reviewer_email
        ]);
    } else {
        // Bảng chưa có cột mới, sử dụng cú pháp cũ
        $insert_review = $pdo->prepare("
            INSERT INTO product_reviews 
            (product_id, user_id, rating, title, comment, is_approved) 
            VALUES (?, ?, ?, ?, ?, 0)
        ");
        
        $result = $insert_review->execute([
            $product_id,
            $user_id,
            $rating,
            $review_title,
            $review_comment
        ]);
    }
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Cảm ơn đánh giá của bạn! Đánh giá đang chờ kiểm duyệt.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Có lỗi xảy ra khi lưu đánh giá. Vui lòng thử lại.'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Error submitting review: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi database: ' . $e->getMessage(),
        'debug' => [
            'product_id' => $product_id ?? 'null',
            'rating' => $rating ?? 'null',
            'reviewer_name' => $reviewer_name ?? 'null',
            'reviewer_email' => $reviewer_email ?? 'null'
        ]
    ]);
} catch (Exception $e) {
    error_log("Error submitting review: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage(),
        'debug' => [
            'product_id' => $product_id ?? 'null',
            'rating' => $rating ?? 'null',
            'reviewer_name' => $reviewer_name ?? 'null',
            'reviewer_email' => $reviewer_email ?? 'null'
        ]
    ]);
}
?>
