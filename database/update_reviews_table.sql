-- Add missing columns to product_reviews table
ALTER TABLE `product_reviews`
ADD COLUMN `reviewer_name` varchar(100) NOT NULL AFTER `user_id`,
ADD COLUMN `reviewer_email` varchar(255) NOT NULL AFTER `reviewer_name`,
MODIFY COLUMN `is_verified_purchase` tinyint(1) DEFAULT 0,
MODIFY COLUMN `is_approved` tinyint(1) DEFAULT 0,
MODIFY COLUMN `created_at` timestamp DEFAULT CURRENT_TIMESTAMP;
