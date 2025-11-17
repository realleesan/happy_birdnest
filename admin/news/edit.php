<?php
/**
 * Edit News
 * Happy Bird's Nest - Admin Panel
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$db = getConnection();

// Get news ID
$news_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($news_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit;
}

// Get news
try {
    $stmt = $db->prepare("SELECT * FROM news WHERE news_id = :id");
    $stmt->execute(['id' => $news_id]);
    $news = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$news) {
        header('Location: index.php?error=not_found');
        exit;
    }
    
    // Get categories
    $categories = $db->query("SELECT * FROM news_categories WHERE is_active = 1 ORDER BY category_name")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get existing tags
    $tags = $db->query("SELECT * FROM news_tags ORDER BY tag_name")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get current news tags
    $news_tags_stmt = $db->prepare("SELECT news_tag_id FROM news_tag_relations WHERE news_id = :news_id");
    $news_tags_stmt->execute(['news_id' => $news_id]);
    $current_tag_ids = array_column($news_tags_stmt->fetchAll(PDO::FETCH_ASSOC), 'news_tag_id');
    
} catch (PDOException $e) {
    error_log("Edit News Error: " . $e->getMessage());
    header('Location: index.php?error=load_failed');
    exit;
}

$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $success_message = 'Đã tạo tin tức thành công!';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_data = [
        'news_category_id' => (int)($_POST['news_category_id'] ?? 0),
        'title' => trim($_POST['title'] ?? ''),
        'slug' => trim($_POST['slug'] ?? ''),
        'excerpt' => trim($_POST['excerpt'] ?? ''),
        'content' => trim($_POST['content'] ?? ''),
        'featured_image' => $news['featured_image'] ?? '', // Keep existing, managed via images.php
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
        $form_data['slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $form_data['title'])));
        $form_data['slug'] = preg_replace('/-+/', '-', $form_data['slug']);
        $form_data['slug'] = trim($form_data['slug'], '-');
    } else {
        $form_data['slug'] = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $form_data['slug'])));
        $form_data['slug'] = preg_replace('/-+/', '-', $form_data['slug']);
        $form_data['slug'] = trim($form_data['slug'], '-');
    }
    
    // Check slug uniqueness (excluding current news)
    if (!empty($form_data['slug'])) {
        $check_slug = $db->prepare("SELECT COUNT(*) as count FROM news WHERE slug = :slug AND news_id != :news_id");
        $check_slug->execute(['slug' => $form_data['slug'], 'news_id' => $news_id]);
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
            
            // Update news
            $update_query = "UPDATE news SET
                news_category_id = :news_category_id,
                title = :title,
                slug = :slug,
                excerpt = :excerpt,
                content = :content,
                featured_image = :featured_image,
                author_name = :author_name,
                is_published = :is_published,
                published_at = :published_at
            WHERE news_id = :news_id";
            
            $stmt = $db->prepare($update_query);
            $stmt->execute([
                ':news_category_id' => $form_data['news_category_id'],
                ':title' => $form_data['title'],
                ':slug' => $form_data['slug'],
                ':excerpt' => $form_data['excerpt'] ?: null,
                ':content' => $form_data['content'],
                ':featured_image' => $news['featured_image'] ?: null, // Keep existing, managed via images.php
                ':author_name' => $form_data['author_name'],
                ':is_published' => $form_data['is_published'],
                ':published_at' => $form_data['published_at'],
                ':news_id' => $news_id
            ]);
            
            // Handle tags - Delete existing relations
            $db->prepare("DELETE FROM news_tag_relations WHERE news_id = :news_id")->execute(['news_id' => $news_id]);
            
            // Handle new tags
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
            
            $success_message = 'Đã cập nhật tin tức thành công!';
            $news = array_merge($news, $form_data);
            
            // Reload current tags
            $news_tags_stmt = $db->prepare("SELECT news_tag_id FROM news_tag_relations WHERE news_id = :news_id");
            $news_tags_stmt->execute(['news_id' => $news_id]);
            $current_tag_ids = array_column($news_tags_stmt->fetchAll(PDO::FETCH_ASSOC), 'news_tag_id');
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Update News Error: " . $e->getMessage());
            $error_message = 'Đã xảy ra lỗi khi cập nhật tin tức. Vui lòng thử lại.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}

// Format published_at for datetime-local input
$published_at_formatted = '';
if (!empty($news['published_at'])) {
    $published_at_formatted = date('Y-m-d\TH:i', strtotime($news['published_at']));
}

$page_title = 'Sửa Tin Tức';
$breadcrumbs = [
    ['url' => '../index.php', 'label' => 'Dashboard'],
    ['url' => 'index.php', 'label' => 'Quản Lý Tin Tức'],
    ['url' => 'edit.php?id=' . $news_id, 'label' => 'Sửa']
];

require_once __DIR__ . '/../includes/header.php';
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
                               value="<?php echo htmlspecialchars($news['title']); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Slug (URL)</label>
                        <input type="text" 
                               class="form-control" 
                               name="slug" 
                               value="<?php echo htmlspecialchars($news['slug']); ?>">
                        <small class="text-muted">Để trống sẽ tự động tạo từ tiêu đề</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Danh Mục <span class="text-danger">*</span></label>
                        <select name="news_category_id" class="form-select" required>
                            <option value="">Chọn danh mục...</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['news_category_id']; ?>"
                                        <?php echo ($news['news_category_id'] ?? 0) == $category['news_category_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Mô Tả Ngắn (Excerpt)</label>
                        <textarea name="excerpt" 
                                  class="form-control" 
                                  rows="3"><?php echo htmlspecialchars($news['excerpt'] ?? ''); ?></textarea>
                        <small class="text-muted">Mô tả ngắn gọn về bài viết (hiển thị ở trang danh sách)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ảnh Đại Diện</label>
                        <?php 
                        // Helper function to fix image URL
                        function fixImageUrl($url) {
                            if (empty($url)) return '/Happy_BirdNest/assets/images/placeholder.jpg';
                            
                            if (preg_match('/^https?:\/\//', $url)) {
                                return $url;
                            } elseif (strpos($url, '/') === 0) {
                                if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                                    if (strpos($url, '/Happy_BirdNest/') === false && strpos($url, '/uploads/') !== false) {
                                        return '/Happy_BirdNest' . $url;
                                    }
                                }
                                return $url;
                            } else {
                                $url = '/' . ltrim($url, '/');
                                if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
                                    if (strpos($url, '/Happy_BirdNest/') === false && strpos($url, '/uploads/') !== false) {
                                        $url = '/Happy_BirdNest' . $url;
                                    }
                                }
                                return $url;
                            }
                        }
                        $current_image_url = $news['featured_image'] ?? '';
                        ?>
                        <?php if (!empty($current_image_url)): ?>
                            <div class="mb-2">
                                <img src="<?php echo htmlspecialchars(fixImageUrl($current_image_url)); ?>" 
                                     alt="Featured Image" 
                                     class="img-fluid rounded"
                                     style="max-width: 300px; max-height: 200px; object-fit: cover; background: #f0f0f0;"
                                     onerror="this.src='/Happy_BirdNest/assets/images/placeholder.jpg'; this.onerror=null;">
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning mb-2">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Chưa có hình ảnh
                            </div>
                        <?php endif; ?>
                        <div>
                            <a href="images.php?id=<?php echo $news_id; ?>" class="btn btn-gold btn-sm">
                                <i class="fas fa-image me-2"></i>
                                <?php echo !empty($current_image_url) ? 'Quản Lý Ảnh' : 'Thêm Ảnh'; ?>
                            </a>
                        </div>
                        <small class="text-muted d-block mt-2">Quản lý ảnh đại diện của tin tức</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nội Dung <span class="text-danger">*</span></label>
                        <textarea name="content" 
                                  id="news_content"
                                  class="form-control" 
                                  rows="15"
                                  required><?php echo htmlspecialchars($news['content'] ?? ''); ?></textarea>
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
                                   <?php echo ($news['is_published'] ?? 0) ? 'checked' : ''; ?>>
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
                               value="<?php echo htmlspecialchars($published_at_formatted); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tác Giả</label>
                        <input type="text" 
                               class="form-control" 
                               name="author_name"
                               value="<?php echo htmlspecialchars($news['author_name'] ?? 'Admin'); ?>">
                    </div>
                    
                    <div class="small text-muted mb-3">
                        <div><strong>Lượt xem:</strong> <?php echo number_format($news['view_count'] ?? 0); ?></div>
                        <div><strong>Ngày tạo:</strong> <?php echo date('d/m/Y H:i', strtotime($news['created_at'])); ?></div>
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
                                               id="tag_<?php echo $tag['news_tag_id']; ?>"
                                               <?php echo in_array($tag['news_tag_id'], $current_tag_ids) ? 'checked' : ''; ?>>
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
                        <i class="fas fa-save me-2"></i>Cập Nhật
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-arrow-left me-2"></i>Quay Lại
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

