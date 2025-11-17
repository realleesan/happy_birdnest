<?php
/**
 * News Tags Management
 * Happy Bird's Nest - Admin Panel
 */

$page_title = 'Quản Lý Tags Tin Tức';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Tin Tức'],
    ['url' => 'tags.php', 'label' => 'Tags']
];

require_once __DIR__ . '/../includes/header.php';

$db = getConnection();

$success_message = '';
$error_message = '';

// Handle delete
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $tag_id = (int)$_GET['id'];
    try {
        // Delete tag (relations will be cascade deleted)
        $delete_stmt = $db->prepare("DELETE FROM news_tags WHERE news_tag_id = :id");
        $delete_stmt->execute(['id' => $tag_id]);
        header('Location: tags.php?success=deleted');
        exit;
    } catch (PDOException $e) {
        error_log("Delete Tag Error: " . $e->getMessage());
        header('Location: tags.php?error=delete_failed');
        exit;
    }
}

// Handle form submission (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tag_id = isset($_POST['tag_id']) ? (int)$_POST['tag_id'] : 0;
    $tag_name = trim($_POST['tag_name'] ?? '');
    
    $errors = [];
    
    if (empty($tag_name)) {
        $errors[] = 'Vui lòng nhập tên tag.';
    }
    
    // Generate slug
    $tag_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $tag_name)));
    $tag_slug = preg_replace('/-+/', '-', $tag_slug);
    $tag_slug = trim($tag_slug, '-');
    
    if (empty($errors)) {
        try {
            if ($tag_id > 0) {
                // Update existing tag
                $check_slug = $db->prepare("SELECT COUNT(*) as count FROM news_tags WHERE tag_slug = :slug AND news_tag_id != :id");
                $check_slug->execute(['slug' => $tag_slug, 'id' => $tag_id]);
                
                if ($check_slug->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
                    $errors[] = 'Tag với slug này đã tồn tại.';
                } else {
                    $stmt = $db->prepare("UPDATE news_tags SET tag_name = :name, tag_slug = :slug WHERE news_tag_id = :id");
                    $stmt->execute(['name' => $tag_name, 'slug' => $tag_slug, 'id' => $tag_id]);
                    $success_message = 'Đã cập nhật tag thành công!';
                }
            } else {
                // Insert new tag
                $check_slug = $db->prepare("SELECT COUNT(*) as count FROM news_tags WHERE tag_slug = :slug");
                $check_slug->execute(['slug' => $tag_slug]);
                
                if ($check_slug->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
                    $errors[] = 'Tag với slug này đã tồn tại.';
                } else {
                    $stmt = $db->prepare("INSERT INTO news_tags (tag_name, tag_slug) VALUES (:name, :slug)");
                    $stmt->execute(['name' => $tag_name, 'slug' => $tag_slug]);
                    $success_message = 'Đã thêm tag mới thành công!';
                }
            }
            
            if (!empty($errors)) {
                $error_message = implode('<br>', $errors);
            }
        } catch (PDOException $e) {
            error_log("Tag Save Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi lưu tag. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// Get tag for editing
$edit_tag = null;
if (isset($_GET['edit']) && isset($_GET['id'])) {
    $edit_id = (int)$_GET['id'];
    try {
        $stmt = $db->prepare("SELECT * FROM news_tags WHERE news_tag_id = :id");
        $stmt->execute(['id' => $edit_id]);
        $edit_tag = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get Tag Error: " . $e->getMessage());
    }
}

// Success/Error messages
if (isset($_GET['success'])) {
    $messages = ['deleted' => 'Đã xóa tag thành công!'];
    $success_message = $messages[$_GET['success']] ?? 'Thao tác thành công!';
}

if (isset($_GET['error'])) {
    $messages = ['delete_failed' => 'Không thể xóa tag. Vui lòng thử lại.'];
    $error_message = $messages[$_GET['error']] ?? 'Đã xảy ra lỗi!';
}

// Get all tags with usage count
try {
    $tags = $db->query("
        SELECT t.*, 
               COUNT(ntr.news_id) as usage_count
        FROM news_tags t
        LEFT JOIN news_tag_relations ntr ON t.news_tag_id = ntr.news_tag_id
        GROUP BY t.news_tag_id
        ORDER BY usage_count DESC, t.tag_name ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Get Tags Error: " . $e->getMessage());
    $tags = [];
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
    <!-- Left: Add/Edit Form -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-<?php echo $edit_tag ? 'edit' : 'plus'; ?> me-2"></i>
                    <?php echo $edit_tag ? 'Sửa Tag' : 'Thêm Tag Mới'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?php if ($edit_tag): ?>
                        <input type="hidden" name="tag_id" value="<?php echo $edit_tag['news_tag_id']; ?>">
                        <a href="tags.php" class="btn btn-sm btn-outline-secondary mb-3">
                            <i class="fas fa-arrow-left me-1"></i>Hủy sửa
                        </a>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tên Tag <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               name="tag_name" 
                               required
                               value="<?php echo htmlspecialchars($edit_tag['tag_name'] ?? ''); ?>"
                               placeholder="VD: Yến sào, Chăm sóc sức khỏe...">
                        <small class="text-muted">Slug sẽ tự động tạo từ tên tag</small>
                    </div>
                    
                    <button type="submit" class="btn btn-gold w-100">
                        <i class="fas fa-save me-2"></i>
                        <?php echo $edit_tag ? 'Cập Nhật' : 'Thêm Tag'; ?>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Right: Tags List -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0 font-crimson fw-semibold">
                    <i class="fas fa-tags me-2"></i>Danh Sách Tags
                </h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($tags) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Tên Tag</th>
                                    <th>Slug</th>
                                    <th>Sử Dụng</th>
                                    <th style="width: 150px;">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tags as $tag): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($tag['tag_name']); ?></strong>
                                        </td>
                                        <td>
                                            <code class="small"><?php echo htmlspecialchars($tag['tag_slug']); ?></code>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo number_format($tag['usage_count']); ?> bài viết</span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="tags.php?edit=1&id=<?php echo $tag['news_tag_id']; ?>" 
                                                   class="btn btn-outline-primary" 
                                                   title="Sửa">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="tags.php?delete=1&id=<?php echo $tag['news_tag_id']; ?>" 
                                                   class="btn btn-outline-danger" 
                                                   title="Xóa"
                                                   onclick="return confirm('Bạn có chắc chắn muốn xóa tag này? Tất cả liên kết với bài viết sẽ bị xóa.');">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                        <h5 class="font-crimson">Chưa có tag nào</h5>
                        <p class="text-muted">Hãy thêm tag đầu tiên của bạn.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

