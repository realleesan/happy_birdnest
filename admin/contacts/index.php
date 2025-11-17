<?php
/**
 * Contacts Management - List
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Quản Lý Liên Hệ';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Liên Hệ']
];

require_once __DIR__ . '/../includes/header.php';

// Get database connection
$db = getConnection();

// Pagination
$items_per_page = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(c.name LIKE :search OR c.email LIKE :search OR c.phone LIKE :search OR c.subject LIKE :search)";
    $params[':search'] = "%{$search}%";
}

if ($status_filter !== 'all') {
    $where_conditions[] = "c.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(c.created_at) >= :date_from";
    $params[':date_from'] = $date_from;
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(c.created_at) <= :date_to";
    $params[':date_to'] = $date_to;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get total count and contacts
try {
    $count_query = "SELECT COUNT(*) as total FROM contacts c {$where_clause}";
    $count_stmt = $db->prepare($count_query);
    foreach ($params as $key => $value) {
        $count_stmt->bindValue($key, $value);
    }
    $count_stmt->execute();
    $total_items = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil(max(1, $total_items) / $items_per_page);

    $query = "SELECT c.* FROM contacts c {$where_clause} ORDER BY c.created_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Pending (new) count for header badge (optional usage)
    $pending_count = $db->query("SELECT COUNT(*) as cnt FROM contacts WHERE status = 'new'")->fetch(PDO::FETCH_ASSOC)['cnt'];
} catch (PDOException $e) {
    error_log("Contacts List Error: " . $e->getMessage());
    $contacts = [];
    $total_items = 0;
    $total_pages = 1;
    $pending_count = 0;
}

// Handle quick status change
function redirect_self() {
    $qs = $_GET;
    unset($qs['set_status'], $qs['id']);
    $url = 'index.php' . (count($qs) ? ('?' . http_build_query($qs)) : '');
    header('Location: ' . $url);
    exit;
}

if (isset($_GET['set_status'], $_GET['id'])) {
    $contact_id = (int)$_GET['id'];
    $new_status = $_GET['set_status'];
    if (in_array($new_status, ['new', 'processing', 'resolved'], true)) {
        try {
            $upd = $db->prepare("UPDATE contacts SET status = :status WHERE contact_id = :id");
            $upd->execute([':status' => $new_status, ':id' => $contact_id]);
        } catch (PDOException $e) {
            error_log('Update contact status failed: ' . $e->getMessage());
        }
    }
    redirect_self();
}

// Handle delete
if (isset($_GET['delete'], $_GET['id'])) {
    $del_id = (int)$_GET['id'];
    try {
        $db->prepare("DELETE FROM contacts WHERE contact_id = :id")->execute([':id' => $del_id]);
        header('Location: index.php?success=deleted');
        exit;
    } catch (PDOException $e) {
        error_log('Delete contact failed: ' . $e->getMessage());
        header('Location: index.php?error=delete_failed');
        exit;
    }
}

$success_message = '';
$error_message = '';
if (isset($_GET['success'])) {
    $map = ['deleted' => 'Đã xóa liên hệ thành công!'];
    $success_message = $map[$_GET['success']] ?? 'Thao tác thành công!';
}
if (isset($_GET['error'])) {
    $map = ['delete_failed' => 'Không thể xóa liên hệ. Vui lòng thử lại.'];
    $error_message = $map[$_GET['error']] ?? 'Đã xảy ra lỗi!';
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
        <i class="fas a fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Action Bar -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0 font-crimson fw-semibold">Danh Sách Liên Hệ</h2>
        <p class="text-muted mb-0">Tổng cộng: <strong><?php echo number_format($total_items); ?></strong> liên hệ<?php if ($pending_count): ?> | <span class="text-warning"><?php echo $pending_count; ?> mới</span><?php endif; ?></p>
    </div>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small text-muted fw-semibold">Tìm Kiếm</label>
                <input type="text" class="form-control" name="search" placeholder="Tên, email, SĐT, tiêu đề..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Trạng Thái</label>
                <select name="status" class="form-select">
                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>Tất cả</option>
                    <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>Mới</option>
                    <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Đang xử lý</option>
                    <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Đã xử lý</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Từ ngày</label>
                <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted fw-semibold">Đến ngày</label>
                <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-gold w-100 me-2">
                    <i class="fas fa-search me-1"></i>Lọc
                </button>
                <a href="index.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo"></i>
                </a>
            </div>
        </form>
    </div>
    </div>

<!-- Contacts Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (count($contacts) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 60px;">#</th>
                            <th>Khách Hàng</th>
                            <th>Liên Hệ</th>
                            <th>Tiêu Đề</th>
                            <th>Ngày</th>
                            <th>Trạng Thái</th>
                            <th style="width: 200px;">Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contacts as $idx => $c): ?>
                            <tr>
                                <td><?php echo $offset + $idx + 1; ?></td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($c['name']); ?></div>
                                </td>
                                <td>
                                    <div class="small"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($c['email']); ?></div>
                                    <div class="small"><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($c['phone']); ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($c['subject']); ?></div>
                                    <?php if (!empty($c['message'])): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars(mb_substr($c['message'], 0, 80)) . (mb_strlen($c['message']) > 80 ? '...' : ''); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($c['created_at']); ?></td>
                                <td><?php echo statusBadge($c['status']); ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="view.php?id=<?php echo $c['contact_id']; ?>" class="btn btn-outline-info" title="Xem chi tiết"><i class="fas fa-eye"></i></a>
                                        <a href="?set_status=processing&id=<?php echo $c['contact_id']; ?>" class="btn btn-outline-primary" title="Đánh dấu đang xử lý"><i class="fas fa-spinner"></i></a>
                                        <a href="?set_status=resolved&id=<?php echo $c['contact_id']; ?>" class="btn btn-outline-success" title="Đánh dấu đã xử lý"><i class="fas fa-check"></i></a>
                                        <a href="?delete=1&id=<?php echo $c['contact_id']; ?>" class="btn btn-outline-danger" title="Xóa" onclick="return confirm('Bạn có chắc chắn muốn xóa liên hệ này?');"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
                <div class="card-footer bg-white border-top">
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center mb-0">
                            <?php if ($page > 1): ?>
                                <li class="page-item"><a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"><i class="fas fa-chevron-left"></i></a></li>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if ($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item"><a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"><i class="fas fa-chevron-right"></i></a></li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-envelope fa-3x text-muted mb-3"></i>
                <h5 class="font-crimson">Không tìm thấy liên hệ nào</h5>
                <p class="text-muted">Hãy thử thay đổi bộ lọc.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


