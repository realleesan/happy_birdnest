-- Migration: Add support for multiple categories per product
-- Create product_category_relations table for many-to-many relationship

CREATE TABLE IF NOT EXISTS product_category_relations (
    product_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE COMMENT 'Danh mục chính',
    PRIMARY KEY (product_id, category_id),
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE,
    INDEX idx_product (product_id),
    INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Migrate existing data: Copy category_id from products to product_category_relations
INSERT INTO product_category_relations (product_id, category_id, is_primary)
SELECT product_id, category_id, TRUE
FROM products
WHERE category_id IS NOT NULL
ON DUPLICATE KEY UPDATE is_primary = TRUE;

