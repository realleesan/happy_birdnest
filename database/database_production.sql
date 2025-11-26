SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- =============================================
-- Happy Bird's Nest Database Schema
-- Database: hap69489_yensaovlxx (Production)
-- Version: 1.0
-- Created: 2025-10-14
-- NOTE: This file is for production import via phpMyAdmin
-- DROP DATABASE and CREATE DATABASE commands have been removed
-- =============================================

-- =============================================
-- TABLE: site_settings - Cấu hình chung của website
-- =============================================
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: office_locations - Địa chỉ văn phòng/chi nhánh
-- =============================================
CREATE TABLE IF NOT EXISTS `office_locations` (
  `location_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `location_name` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `business_hours` varchar(100) DEFAULT NULL,
  `map_embed_code` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- INSERT: Dữ liệu mẫu cho site_settings
-- =============================================
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES 
('contact_info', '{"address1":"123 Đường Số 1, Phường 2","address2":"Quận 3, TP. Hồ Chí Minh","phone":"0909 123 456","email":"info@happybirdnest.com","business_hours_weekdays":"8:00 - 17:00","business_hours_weekends":"8:00 - 12:00","social_facebook":"https://facebook.com/happybirdnest","social_zalo":"https://zalo.me/0909123456","social_youtube":"https://youtube.com/happybirdnest","social_tiktok":"https://tiktok.com/@happybirdnest"}');

-- =============================================
-- INSERT: Dữ liệu mẫu cho office_locations
-- =============================================
INSERT INTO `office_locations` 
(`location_name`, `address`, `phone`, `email`, `business_hours`, `map_embed_code`, `is_active`, `display_order`) 
VALUES
('Trụ Sở Chính', '123 Đường Số 1, Phường 2, Quận 3, TP. Hồ Chí Minh', '028 1234 5678', 'hq@happybirdnest.com', 'Thứ 2 - Thứ 6: 8:00 - 17:00', '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3919.3192820143014!2d106.6640853!3d10.7868359!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31752ed2392c44df%3A0xd2ecb62e0d050fe9!2sFPT-Aptech%20Computer%20Education%20HCM!5e0!3m2!1svi!2s!4v1697000000000!5m2!1svi!2s" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy"></iframe>', 1, 1),
('Chi Nhánh Hà Nội', '456 Đường Láng, Quận Đống Đa, Hà Nội', '024 8765 4321', 'hanoi@happybirdnest.com', 'Thứ 2 - Thứ 6: 8:00 - 17:00', '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3724.096609283513!2d105.8041064!3d21.0285114!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135ab5e2e3c3f1d%3A0x1a1a1a1a1a1a1a1a!2sHo%C3%A0n%20Ki%E1%BA%BFm%20Lake!5e0!3m2!1svi!2s!4v1697000000000!5m2!1svi!2s" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy"></iframe>', 1, 2),
('Chi Nhánh Đà Nẵng', '789 Đường 2/9, Quận Hải Châu, Đà Nẵng', '0236 123 4567', 'danang@happybirdnest.com', 'Thứ 2 - Thứ 6: 8:00 - 17:00', '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3833.9244627094486!2d108.2021641!3d16.0677794!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x314219c792024a1b%3A0x1a1a1a1a1a1a1a1a!2sDragon%20Bridge!5e0!3m2!1svi!2s!4v1697000000000!5m2!1svi!2s" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy"></iframe>', 1, 3);

-- =============================================
-- TABLE: users - Quản lý người dùng
-- =============================================
CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other') DEFAULT NULL,
    avatar_url VARCHAR(255),
    loyalty_points INT UNSIGNED DEFAULT 0,
    user_level ENUM('bronze', 'silver', 'gold', 'platinum') DEFAULT 'bronze',
    email_verified BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: categories - Danh mục sản phẩm
-- =============================================
CREATE TABLE categories (
    category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(255) NOT NULL,
    category_slug VARCHAR(255) NOT NULL UNIQUE,
    parent_id INT UNSIGNED DEFAULT NULL,
    description TEXT,
    image_url VARCHAR(255),
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(category_id) ON DELETE SET NULL,
    INDEX idx_slug (category_slug),
    INDEX idx_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: products - Sản phẩm
-- =============================================
CREATE TABLE products (
    product_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    product_slug VARCHAR(255) NOT NULL UNIQUE,
    sku VARCHAR(100) UNIQUE,
    description TEXT,
    short_description VARCHAR(500),
    price DECIMAL(15,2) NOT NULL,
    original_price DECIMAL(15,2),
    stock_quantity INT UNSIGNED DEFAULT 0,
    weight DECIMAL(10,2) COMMENT 'Khối lượng (gram)',
    origin VARCHAR(255) DEFAULT 'Khánh Hòa, Việt Nam',
    storage_instructions TEXT,
    expiry_months INT UNSIGNED DEFAULT 24,
    featured BOOLEAN DEFAULT FALSE,
    badge VARCHAR(50),
    view_count INT UNSIGNED DEFAULT 0,
    sold_count INT UNSIGNED DEFAULT 0,
    rating_average DECIMAL(3,2) DEFAULT 0.00,
    review_count INT UNSIGNED DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE RESTRICT,
    INDEX idx_category (category_id),
    INDEX idx_slug (product_slug),
    FULLTEXT idx_search (product_name, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: product_images
-- =============================================
CREATE TABLE product_images (
    image_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: product_tags
-- =============================================
CREATE TABLE product_tags (
    tag_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tag_name VARCHAR(100) NOT NULL UNIQUE,
    tag_slug VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: product_tag_relations
-- =============================================
CREATE TABLE product_tag_relations (
    product_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, tag_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (tag_id) REFERENCES product_tags(tag_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: product_reviews
-- =============================================
CREATE TABLE product_reviews (
    review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    title VARCHAR(255),
    comment TEXT,
    is_verified_purchase BOOLEAN DEFAULT FALSE,
    is_approved BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: addresses
-- =============================================
CREATE TABLE addresses (
    address_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    recipient_name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255),
    ward VARCHAR(100),
    district VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: orders
-- =============================================
CREATE TABLE orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(50) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    address_id INT UNSIGNED,
    order_status ENUM('pending', 'confirmed', 'processing', 'shipping', 'delivered', 'cancelled') DEFAULT 'pending',
    payment_method ENUM('cod', 'bank_transfer', 'momo', 'vnpay') NOT NULL,
    payment_status ENUM('unpaid', 'paid', 'refunded') DEFAULT 'unpaid',
    subtotal DECIMAL(15,2) NOT NULL,
    shipping_fee DECIMAL(15,2) DEFAULT 0,
    discount_amount DECIMAL(15,2) DEFAULT 0,
    total_amount DECIMAL(15,2) NOT NULL,
    coupon_code VARCHAR(50),
    customer_note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    FOREIGN KEY (address_id) REFERENCES addresses(address_id) ON DELETE SET NULL,
    INDEX idx_order_code (order_code),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: order_items
-- =============================================
CREATE TABLE order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price DECIMAL(15,2) NOT NULL,
    total_price DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: coupons
-- =============================================
CREATE TABLE coupons (
    coupon_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coupon_code VARCHAR(50) NOT NULL UNIQUE,
    coupon_name VARCHAR(255) NOT NULL,
    discount_type ENUM('percentage', 'fixed_amount') NOT NULL,
    discount_value DECIMAL(15,2) NOT NULL,
    min_order_amount DECIMAL(15,2) DEFAULT 0,
    usage_limit INT UNSIGNED,
    usage_count INT UNSIGNED DEFAULT 0,
    valid_from TIMESTAMP NULL,
    valid_to TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (coupon_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: cart
-- =============================================
CREATE TABLE cart (
    cart_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED,
    session_id VARCHAR(255),
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_session (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: wishlist
-- =============================================
CREATE TABLE wishlist (
    wishlist_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: news_categories
-- =============================================
CREATE TABLE news_categories (
    news_category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(255) NOT NULL,
    category_slug VARCHAR(255) NOT NULL UNIQUE,
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: news
-- =============================================
CREATE TABLE news (
    news_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    news_category_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    excerpt TEXT,
    content LONGTEXT NOT NULL,
    featured_image VARCHAR(255),
    author_name VARCHAR(255) DEFAULT 'Admin',
    view_count INT UNSIGNED DEFAULT 0,
    is_published BOOLEAN DEFAULT TRUE,
    published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_category_id) REFERENCES news_categories(news_category_id) ON DELETE RESTRICT,
    INDEX idx_slug (slug),
    FULLTEXT idx_search (title, excerpt, content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: news_tags
-- =============================================
CREATE TABLE news_tags (
    news_tag_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tag_name VARCHAR(100) NOT NULL UNIQUE,
    tag_slug VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: news_tag_relations
-- =============================================
CREATE TABLE news_tag_relations (
    news_id INT UNSIGNED NOT NULL,
    news_tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (news_id, news_tag_id),
    FOREIGN KEY (news_id) REFERENCES news(news_id) ON DELETE CASCADE,
    FOREIGN KEY (news_tag_id) REFERENCES news_tags(news_tag_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: contacts
-- =============================================
CREATE TABLE contacts (
    contact_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'processing', 'resolved') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: testimonials
-- =============================================
CREATE TABLE testimonials (
    testimonial_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    customer_position VARCHAR(255),
    customer_avatar VARCHAR(255),
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    testimonial_text TEXT NOT NULL,
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: team_members
-- =============================================
CREATE TABLE team_members (
    member_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    position VARCHAR(255) NOT NULL,
    bio TEXT,
    avatar VARCHAR(255),
    experience_years INT UNSIGNED,
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: admin_users
-- =============================================
CREATE TABLE admin_users (
    admin_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'editor') DEFAULT 'editor',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABLE: product_category_relations
-- =============================================
CREATE TABLE IF NOT EXISTS `product_category_relations` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`product_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `product_category_relations_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  CONSTRAINT `product_category_relations_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- INSERT SAMPLE DATA
-- =============================================

-- Admin user (password: admin123)
INSERT INTO admin_users (username, email, password_hash, full_name, role) VALUES
('admin', 'admin@happybirdnest.vn', '$2y$12$LQv3c1yycEn8.dQjny3lVuEFFjkb8qBWqbcBPlaYftuyAuVhoqQga', 'Administrator', 'super_admin');

-- Categories
INSERT INTO categories (category_name, category_slug, description, display_order) VALUES
('Yến Sào Tinh Chế', 'yen-sao-tinh-che', 'Yến sào đã được làm sạch và tinh chế cao cấp', 1),
('Yến Sào Nguyên Tổ', 'yen-sao-nguyen-to', 'Yến sào nguyên tổ tự nhiên', 2),
('Yến Sào Chưng Sẵn', 'yen-sao-chung-san', 'Yến sào đã chưng sẵn tiện lợi', 3),
('Quà Tặng Cao Cấp', 'qua-tang-cao-cap', 'Bộ quà tặng yến sào sang trọng', 4);

-- Product tags
INSERT INTO product_tags (tag_name, tag_slug) VALUES
('Yến Sào', 'yen-sao'),
('Sức Khỏe', 'suc-khoe'),
('Dinh Dưỡng', 'dinh-duong'),
('Cao Cấp', 'cao-cap'),
('Tự Nhiên', 'tu-nhien'),
('Bổ Dưỡng', 'bo-duong');

-- News categories
INSERT INTO news_categories (category_name, category_slug, display_order) VALUES
('Sản phẩm mới', 'san-pham-moi', 1),
('Khuyến mãi', 'khuyen-mai', 2),
('Thương hiệu', 'thuong-hieu', 3),
('Chính sách', 'chinh-sach', 4);

-- News tags
INSERT INTO news_tags (tag_name, tag_slug) VALUES
('Yến Sào', 'yen-sao'),
('Sức Khỏe', 'suc-khoe'),
('Dinh Dưỡng', 'dinh-duong'),
('Khuyến Mãi', 'khuyen-mai'),
('Ưu Đãi', 'uu-dai'),
('Sản Phẩm Mới', 'san-pham-moi');

-- Testimonials
INSERT INTO testimonials (customer_name, customer_position, rating, testimonial_text, display_order) VALUES
('Chị Nguyễn Thị Lan', 'Doanh nhân', 5, 'Sản phẩm yến sào của Happy Bird\'s Nest thực sự chất lượng cao. Tôi đã sử dụng được 6 tháng và cảm thấy sức khỏe cải thiện rõ rệt.', 1),
('Anh Trần Văn Minh', 'Giám đốc', 5, 'Tôi thường mua làm quà tặng đối tác. Bao bì sang trọng, chất lượng tuyệt vời. Rất hài lòng với dịch vụ.', 2),
('Chị Lê Thị Hoa', 'Bác sĩ', 5, 'Là bác sĩ, tôi rất kỹ tính về chất lượng. Yến sào ở đây đạt chuẩn quốc tế, an toàn cho sức khỏe.', 3);

-- Team members
INSERT INTO team_members (full_name, position, experience_years, display_order) VALUES
('Nguyễn Thị Hồng', 'Chuyên Gia Dinh Dưỡng', 15, 1),
('Trần Văn Minh', 'Chuyên Gia Chế Biến', 12, 2),
('Lê Thị Thu Hà', 'Chuyên Gia Kiểm Định', 10, 3),
('Phạm Văn Tú', 'Chăm Sóc Khách Hàng', 8, 4);

-- Sample products
INSERT INTO products (category_id, product_name, product_slug, sku, description, short_description, price, original_price, stock_quantity, weight, badge, featured, sold_count, rating_average, review_count) VALUES
(1, 'Yến Sào Tinh Chế Cao Cấp', 'yen-sao-tinh-che-cao-cap', 'YS-TC-001', 'Yến sào cao cấp được khai thác từ các đảo yến tự nhiên, đảm bảo chất lượng và độ tinh khiết cao. Sản phẩm giàu dinh dưỡng, tốt cho sức khỏe.', 'Yến sào tinh chế 100% tự nhiên, giàu dinh dưỡng', 2500000, 3000000, 50, 100, 'Bán Chạy', 1, 128, 4.8, 128),
(2, 'Yến Sào Nguyên Tổ Đặc Biệt', 'yen-sao-nguyen-to-dac-biet', 'YS-NT-001', 'Yến sào nguyên tổ tự nhiên, chưa qua chế biến, giữ nguyên dinh dưỡng tự nhiên. Thích hợp cho người cần bồi bổ sức khỏe.', 'Yến sào nguyên tổ cao cấp, nguyên chất 100%', 4500000, 5200000, 30, 100, 'Cao Cấp', 1, 95, 5.0, 95),
(4, 'Bộ Quà Tặng Doanh Nghiệp', 'bo-qua-tang-doanh-nghiep', 'YS-QT-001', 'Bộ quà tặng yến sào cao cấp, bao bì sang trọng, thích hợp làm quà tặng đối tác, khách hàng VIP.', 'Bộ quà tặng yến sào sang trọng, đẳng cấp', 8900000, 10500000, 20, 500, 'Quà Tặng', 1, 67, 4.9, 67),
(1, 'Yến Sào Hoàng Gia Premium', 'yen-sao-hoang-gia-premium', 'YS-HG-001', 'Yến sào cao cấp nhất, dành riêng cho khách hàng VIP. Chất lượng đỉnh cao, độc quyền.', 'Yến sào đẳng cấp hoàng gia, độc quyền', 12000000, 15000000, 10, 100, 'Độc Quyền', 1, 43, 5.0, 43),
(1, 'Yến Sào Tinh Chế Loại A', 'yen-sao-tinh-che-loai-a', 'YS-TC-002', 'Yến sào tinh chế loại A, chất lượng cao, giá cả phải chăng. Phù hợp cho mọi gia đình.', 'Yến sào tinh chế chất lượng cao', 1800000, 2200000, 80, 100, 'Giảm Giá', 0, 156, 4.5, 156),
(3, 'Yến Sào Chưng Sẵn Hũ 70ml', 'yen-sao-chung-san-hu-70ml', 'YS-CS-001', 'Yến sào đã chưng sẵn, tiện lợi sử dụng ngay. Đóng hũ thủy tinh cao cấp.', 'Yến sào chưng sẵn tiện lợi', 350000, 450000, 100, 70, 'Mới', 0, 234, 4.7, 234),
(2, 'Yến Sào Nguyên Tổ Loại B', 'yen-sao-nguyen-to-loai-b', 'YS-NT-002', 'Yến sào nguyên tổ loại B, chất lượng tốt, giá cả hợp lý.', 'Yến sào nguyên tổ giá tốt', 3200000, 3800000, 40, 100, NULL, 0, 78, 4.6, 78),
(1, 'Yến Sào Tinh Chế Loại B', 'yen-sao-tinh-che-loai-b', 'YS-TC-003', 'Yến sào tinh chế loại B, phù hợp cho người mới sử dụng.', 'Yến sào tinh chế giá rẻ', 1500000, 1800000, 60, 100, NULL, 0, 89, 4.4, 89);

-- Product images
INSERT INTO product_images (product_id, image_url, is_primary, display_order) VALUES
(1, 'demo/mockup/yensao.png', 1, 1),
(2, 'demo/mockup/yensao.png', 1, 1),
(3, 'demo/mockup/yensao.png', 1, 1),
(4, 'demo/mockup/yensao.png', 1, 1),
(5, 'demo/mockup/yensao.png', 1, 1),
(6, 'demo/mockup/yensao.png', 1, 1),
(7, 'demo/mockup/yensao.png', 1, 1),
(8, 'demo/mockup/yensao.png', 1, 1);

-- Product category relations
INSERT INTO product_category_relations (product_id, category_id, is_primary) VALUES
(1, 1, 1),
(2, 2, 1),
(3, 4, 1),
(4, 1, 1),
(5, 1, 1),
(6, 3, 1),
(7, 2, 1),
(8, 1, 1);

-- Product tag relations
INSERT INTO product_tag_relations (product_id, tag_id) VALUES
(1, 1), (1, 2), (1, 3), (1, 4),
(2, 1), (2, 2), (2, 4), (2, 5),
(3, 1), (3, 4), (3, 6),
(4, 1), (4, 4), (4, 5),
(5, 1), (5, 2), (5, 3),
(6, 1), (6, 2), (6, 6),
(7, 1), (7, 2), (7, 5),
(8, 1), (8, 2), (8, 3);

-- Sample news
INSERT INTO news (news_category_id, title, slug, excerpt, content, featured_image, view_count, published_at) VALUES
(1, 'Ra mắt dòng sản phẩm yến sào cao cấp mới 2025', 'ra-mat-dong-san-pham-yen-sao-cao-cap-moi-2025', 'Happy Bird\'s Nest tự hào giới thiệu dòng sản phẩm yến sào cao cấp mới nhất năm 2025 với chất lượng vượt trội.', '<p>Yến sào từ lâu đã được biết đến như một trong những thực phẩm quý giá nhất. Với dòng sản phẩm mới, chúng tôi cam kết mang đến chất lượng tốt nhất.</p><h3>Đặc điểm nổi bật</h3><ul><li>100% tự nhiên</li><li>Chứng nhận VSATTP</li><li>Giàu dinh dưỡng</li></ul>', 'demo/mockup/yensao.png', 156, NOW()),
(2, 'Khuyến mãi lớn mừng khai trương chi nhánh mới', 'khuyen-mai-lon-mung-khai-truong-chi-nhanh-moi', 'Giảm giá lên đến 30% cho tất cả sản phẩm yến sào nhân dịp khai trương chi nhánh mới tại Hà Nội.', '<p>Chương trình khuyến mãi đặc biệt với nhiều ưu đãi hấp dẫn dành cho khách hàng.</p><h3>Ưu đãi</h3><ul><li>Giảm 30% toàn bộ sản phẩm</li><li>Tặng quà cho đơn hàng trên 2 triệu</li><li>Miễn phí vận chuyển</li></ul>', 'demo/mockup/yensao.png', 234, NOW()),
(3, 'Câu chuyện thương hiệu Happy Bird\'s Nest', 'cau-chuyen-thuong-hieu-happy-birds-nest', 'Hành trình 10 năm xây dựng và phát triển thương hiệu yến sào uy tín hàng đầu Việt Nam.', '<p>Từ những ngày đầu thành lập, Happy Bird\'s Nest đã đặt mục tiêu trở thành thương hiệu yến sào uy tín nhất.</p>', 'demo/mockup/yensao.png', 189, NOW()),
(4, 'Chính sách đổi trả và bảo hành sản phẩm', 'chinh-sach-doi-tra-va-bao-hanh-san-pham', 'Tìm hiểu về chính sách đổi trả linh hoạt và cam kết bảo hành chất lượng sản phẩm.', '<p>Chúng tôi cam kết đổi trả sản phẩm trong vòng 7 ngày nếu có bất kỳ vấn đề nào về chất lượng.</p>', 'demo/mockup/yensao.png', 145, NOW());

-- News tag relations
INSERT INTO news_tag_relations (news_id, news_tag_id) VALUES
(1, 1), (1, 2), (1, 6),
(2, 1), (2, 4), (2, 5),
(3, 1), (3, 2),
(4, 1), (4, 2);

COMMIT;

