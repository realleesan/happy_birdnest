<?php
/**
 * Add News
 * Happy Bird's Nest - Admin Panel
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

// Get news categories
$categories = $db->query("SELECT * FROM news_categories WHERE is_active = 1 ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);

// Get existing tags
$tags = $db->query("SELECT * FROM news_tags ORDER BY tag_name")->fetchAll(PDO::FETCH_ASSOC);

$success_message = '';
$error_message = '';
$form_data = [
    'news_category_id' => '',
    'title' => '',
    'slug' => '',
    'excerpt' => '',
    'content' => '',
    'featured_image' => '',
    'author_name' => $_SESSION['admin_full_name'] ?? 'Admin',
    'is_published' => 0,
    'published_at' => date('Y-m-d\TH:i')
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_data = [
        'news_category_id' => (int)($_POST['news_category_id'] ?? 0),
        'title' => trim($_POST['title'] ?? ''),
        'slug' => trim($_POST['slug'] ?? ''),
        'excerpt' => trim($_POST['excerpt'] ?? ''),
        'content' => trim($_POST['content'] ?? ''),
                'featured_image' => '', // Will be set via images.php
        'author_name' => trim($_POST['author_name'] ?? 'Admin'),
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
        'published_at' => trim($_POST['published_at'] ?? date('Y-m-d H:i:s'))
    ];
    
    // Selected tags
    $selected_tags = isset($_POST['tags']) && is_array($_POST['tags']) ? array_map('intval', $_POST['tags']) : [];
    // New tags from input
    $new_tags = isset($_POST['new_tags']) ? trim($_POST['new_tags']) : '';
    
    // Validation
    $errors = [];
    
    if (empty($form_data['title'])) {
        $errors[] = 'Vui lòng nhập tiêu đề tin tức.';
    }
    
    if (empty($form_data['news_category_id'])) {
        $errors[] = 'Vui lòng chọn danh mục tin tức.';
    }
    
    if (empty($form_data['content'])) {
        $errors[] = 'Vui lòng nhập nội dung tin tức.';
    }
    
    // Generate slug if empty
    if (empty($form_data['slug'])) {
        // Simple slug generation (can be improved with Vietnamese support)
        $form_data['slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $form_data['title'])));
        $form_data['slug'] = preg_replace('/-+/', '-', $form_data['slug']);
        $form_data['slug'] = trim($form_data['slug'], '-');
    } else {
        $form_data['slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $form_data['slug'])));
        $form_data['slug'] = preg_replace('/-+/', '-', $form_data['slug']);
        $form_data['slug'] = trim($form_data['slug'], '-');
    }
    
    // Check slug uniqueness
    if (!empty($form_data['slug'])) {
        $check_slug = $db->prepare("SELECT COUNT(*) as count FROM news WHERE slug = :slug");
        $check_slug->execute(['slug' => $form_data['slug']]);
        if ($check_slug->fetch(PDO::FETCH_ASSOC)['count'] > 0) {
            $form_data['slug'] .= '-' . time();
        }
    }
    
    // Convert published_at to datetime format
    if (!empty($form_data['published_at'])) {
        $form_data['published_at'] = date('Y-m-d H:i:s', strtotime($form_data['published_at']));
    } else {
        $form_data['published_at'] = date('Y-m-d H:i:s');
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Insert news
            $insert_query = "INSERT INTO news (
                news_category_id, title, slug, excerpt, content, featured_image, 
                author_name, is_published, published_at
            ) VALUES (
                :news_category_id, :title, :slug, :excerpt, :content, :featured_image,
                :author_name, :is_published, :published_at
            )";
            
            $stmt = $db->prepare($insert_query);
            $stmt->execute([
                ':news_category_id' => $form_data['news_category_id'],
                ':title' => $form_data['title'],
                ':slug' => $form_data['slug'],
                ':excerpt' => $form_data['excerpt'] ?: null,
                ':content' => $form_data['content'],
                ':featured_image' => $form_data['featured_image'] ?: null,
                ':author_name' => $form_data['author_name'],
                ':is_published' => $form_data['is_published'],
                ':published_at' => $form_data['published_at']
            ]);
            
            $news_id = $db->lastInsertId();
            
            // Handle tags
            $tag_ids = [];
            
            // Process existing tags
            if (!empty($selected_tags)) {
                $tag_ids = array_merge($tag_ids, $selected_tags);
            }
            
            // Process new tags
            if (!empty($new_tags)) {
                $new_tag_names = array_map('trim', explode(',', $new_tags));
                foreach ($new_tag_names as $tag_name) {
                    if (!empty($tag_name)) {
                        // Check if tag exists
                        $check_tag = $db->prepare("SELECT news_tag_id FROM news_tags WHERE tag_name = :name OR tag_slug = :slug");
                        $tag_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $tag_name)));
                        $check_tag->execute(['name' => $tag_name, 'slug' => $tag_slug]);
                        $existing_tag = $check_tag->fetch(PDO::FETCH_ASSOC);
                        
                        if ($existing_tag) {
                            $tag_ids[] = $existing_tag['news_tag_id'];
                        } else {
                            // Create new tag
                            $insert_tag = $db->prepare("INSERT INTO news_tags (tag_name, tag_slug) VALUES (:name, :slug)");
                            $insert_tag->execute(['name' => $tag_name, 'slug' => $tag_slug]);
                            $tag_ids[] = $db->lastInsertId();
                        }
                    }
                }
            }
            
            // Insert tag relations
            if (!empty($tag_ids)) {
                $tag_ids = array_unique($tag_ids);
                $insert_relation = $db->prepare("INSERT INTO news_tag_relations (news_id, news_tag_id) VALUES (:news_id, :tag_id)");
                foreach ($tag_ids as $tag_id) {
                    try {
                        $insert_relation->execute(['news_id' => $news_id, 'tag_id' => $tag_id]);
                    } catch (PDOException $e) {
                        // Skip duplicate relations
                        continue;
                    }
                }
            }
            
            $db->commit();
            
            header('Location: edit.php?id=' . $news_id . '&success=created');
            exit;
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Add News Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi thêm tin tức. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

$page_title = 'Thêm Tin Tức Mới';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Tin Tức'],
    ['url' => 'add.php', 'label' => 'Thêm Mới']
];

require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="POST" action="" id="newsForm">
    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-lg-8">
            <!-- Basic Information -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Thông Tin Cơ Bản</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tiêu Đề <span class="text-danger">*</span></label>
                        <input type="text" 
                               class="form-control" 
                               name="title" 
                               required
                               value="<?php echo htmlspecialchars($form_data['title']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Slug (URL)</label>
                        <input type="text" 
                               class="form-control" 
                               name="slug" 
                               value="<?php echo htmlspecialchars($form_data['slug']); ?>">
                        <small class="text-muted">Để trống sẽ tự động tạo từ tiêu đề</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Danh Mục <span class="text-danger">*</span></label>
                        <select name="news_category_id" class="form-select" required>
                            <option value="">Chọn danh mục...</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['news_category_id']; ?>"
                                        <?php echo $form_data['news_category_id'] == $category['news_category_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô Tả Ngắn (Excerpt)</label>
                        <textarea name="excerpt" 
                                  class="form-control" 
                                  rows="3"><?php echo htmlspecialchars($form_data['excerpt']); ?></textarea>
                        <small class="text-muted">Mô tả ngắn gọn về bài viết (hiển thị ở trang danh sách)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ảnh Đại Diện</label>
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Sau khi tạo tin tức, bạn có thể vào phần "Sửa" để quản lý ảnh đại diện.
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nội Dung <span class="text-danger">*</span></label>
                        <textarea name="content" 
                                  id="news_content"
                                  class="form-control" 
                                  rows="15"
                                  required><?php echo htmlspecialchars($form_data['content']); ?></textarea>
                        <small class="text-muted">Nội dung đầy đủ của bài viết. Sử dụng thanh công cụ để định dạng văn bản.</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column -->
        <div class="col-lg-4">
            <!-- Publish -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Xuất Bản</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" 
                                   type="checkbox" 
                                   name="is_published" 
                                   id="is_published"
                                   <?php echo $form_data['is_published'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_published">
                                Xuất bản ngay
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ngày Xuất Bản</label>
                        <input type="datetime-local" 
                               class="form-control" 
                               name="published_at"
                               value="<?php echo htmlspecialchars($form_data['published_at']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tác Giả</label>
                        <input type="text" 
                               class="form-control" 
                               name="author_name"
                               value="<?php echo htmlspecialchars($form_data['author_name']); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Tags -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0 font-crimson fw-semibold">Tags</h5>
                </div>
                <div class="card-body">
                    <?php if (count($tags) > 0): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Chọn Tags</label>
                            <div style="max-height: 200px; overflow-y: auto;">
                                <?php foreach ($tags as $tag): ?>
                                    <div class="form-check">
                                        <input class="form-check-input" 
                                               type="checkbox" 
                                               name="tags[]" 
                                               value="<?php echo $tag['news_tag_id']; ?>"
                                               id="tag_<?php echo $tag['news_tag_id']; ?>">
                                        <label class="form-check-label" for="tag_<?php echo $tag['news_tag_id']; ?>">
                                            <?php echo htmlspecialchars($tag['tag_name']); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Thêm Tags Mới</label>
                        <input type="text" 
                               class="form-control form-control-sm" 
                               name="new_tags"
                               placeholder="tag1, tag2, tag3...">
                        <small class="text-muted">Phân cách bằng dấu phẩy</small>
                    </div>
                </div>
            </div>
            
            <!-- Actions -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <button type="submit" class="btn btn-gold w-100 mb-2">
                        <i class="fas fa-save me-2"></i>Lưu Tin Tức
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times me-2"></i>Hủy
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- TinyMCE Editor -->
<script src="https://cdn.tiny.cloud/1/9jir22kdatgac8liz0kq6dg1ke738cftkcotxyk34xsqrtx8/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
// Initialize TinyMCE
tinymce.init({
    selector: '#news_content',
    language: 'vi',
    height: 500,
    menubar: false,
    plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
        'insertdatetime', 'media', 'table', 'code', 'help', 'wordcount'
    ],
    toolbar: 'undo redo | blocks | ' +
        'bold italic forecolor | alignleft aligncenter ' +
        'alignright alignjustify | bullist numlist outdent indent | ' +
        'removeformat | help | link image | code',
    content_style: 'body { font-family: "Crimson Text", serif; font-size: 16px; }',
    branding: false,
    promotion: false,
    setup: function(editor) {
        editor.on('change', function() {
            editor.save();
        });
    }
});

// Auto-generate slug from title
document.querySelector('input[name="title"]').addEventListener('blur', function() {
    const titleInput = this;
    const slugInput = document.querySelector('input[name="slug"]');
    
    if (!slugInput.value && titleInput.value) {
        let slug = titleInput.value.toLowerCase()
            .trim()
            .replace(/[^\w\s-]/g, '')
            .replace(/[\s_-]+/g, '-')
            .replace(/^-+|-+$/g, '');
        slugInput.value = slug;
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

