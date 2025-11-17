<?php
/**
 * View Contact Details
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Chi Tiết Liên Hệ';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Liên Hệ'],
    ['url' => 'view.php', 'label' => 'Chi Tiết']
];

require_once __DIR__ . '/../includes/header.php';

$db = getConnection();

// Get contact ID
$contact_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($contact_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Handle status update
$success_message = '';
$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $new_status = $_POST['status'];
    if (in_array($new_status, ['new', 'processing', 'resolved'], true)) {
        try {
            $stmt = $db->prepare("UPDATE contacts SET status = :status WHERE contact_id = :id");
            $stmt->execute([':status' => $new_status, ':id' => $contact_id]);
            $success_message = 'Đã cập nhật trạng thái liên hệ!';
        } catch (PDOException $e) {
            error_log('Update contact status error: ' . $e->getMessage());
            $error_message = 'Không thể cập nhật trạng thái. Vui lòng thử lại.';
        }
    }
}

// Load contact
try {
    $stmt = $db->prepare("SELECT * FROM contacts WHERE contact_id = :id");
    $stmt->execute([':id' => $contact_id]);
    $contact = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$contact) {
        header('Location: index.php?error=not_found');
        exit;
    }
} catch (PDOException $e) {
    error_log('View contact error: ' . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

function formatDate($date) {
    return !empty($date) ? date('d/m/Y H:i', strtotime($date)) : 'N/A';
}

function statusBadge($status) {
    $labels = ['new' => 'Mới', 'processing' => 'Đang xử lý', 'resolved' => 'Đã xử lý'];
    $classes = ['new' => 'bg-warning', 'processing' => 'bg-info', 'resolved' => 'bg-success'];
    $label = $labels[$status] ?? $status;
    $class = $classes[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . '">' . $label . '</span>';
}
?>

<?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Main Content -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-envelope me-2"></i>Chi Tiết Liên Hệ
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Tiêu đề:</strong><br>
                    <?php echo htmlspecialchars($contact['subject']); ?>
                </div>
                <div class="mb-3">
                    <strong>Nội dung:</strong>
                    <div class="p-3 bg-light rounded mt-1">
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($contact['message'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold"><i class="fas fa-user me-2"></i>Thông Tin Khách Hàng</h5>
            </div>
            <div class="card-body">
                <div class="mb-2"><strong>Họ tên:</strong><br><?php echo htmlspecialchars($contact['name']); ?></div>
                <div class="mb-2"><strong>Email:</strong><br><?php echo htmlspecialchars($contact['email']); ?></div>
                <div class="mb-2"><strong>Số điện thoại:</strong><br><?php echo htmlspecialchars($contact['phone']); ?></div>
                <div class="mb-2"><strong>Ngày gửi:</strong><br><?php echo formatDate($contact['created_at']); ?></div>
                <div class="mb-2"><strong>Trạng thái:</strong><br><?php echo statusBadge($contact['status']); ?></div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold"><i class="fas fa-cog me-2"></i>Thao Tác</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="mb-2">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Cập nhật trạng thái</label>
                        <select name="status" class="form-select">
                            <option value="new" <?php echo $contact['status'] === 'new' ? 'selected' : ''; ?>>Mới</option>
                            <option value="processing" <?php echo $contact['status'] === 'processing' ? 'selected' : ''; ?>>Đang xử lý</option>
                            <option value="resolved" <?php echo $contact['status'] === 'resolved' ? 'selected' : ''; ?>>Đã xử lý</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-gold w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Lưu Trạng Thái
                    </button>
                </form>

                <a href="index.php" class="btn btn-outline-secondary w-100">
                    <i class="fas fa-arrow-left me-2"></i>Quay Lại
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


