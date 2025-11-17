-- Thêm cột role vào bảng users nếu chưa tồn tại
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS role ENUM('user', 'admin') NOT NULL DEFAULT 'user' AFTER password_hash;

-- Thêm cột username nếu chưa tồn tại (để tương thích với dữ liệu từ admin_users)
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS username VARCHAR(100) UNIQUE AFTER user_id;

-- Cập nhật username từ email nếu username là NULL
UPDATE users 
SET username = REPLACE(SUBSTRING_INDEX(email, '@', 1), '.', '_')
WHERE username IS NULL;

-- Di chuyển dữ liệu từ admin_users sang users (nếu cần)
-- Lưu ý: Chỉ thực hiện nếu chưa di chuyển trước đó
INSERT INTO users (username, email, password_hash, first_name, last_name, role, is_active, created_at, updated_at)
SELECT 
    au.username,
    au.email,
    au.password_hash,
    -- Tách full_name thành first_name và last_name (lấy từ đầu đến khoảng trắng đầu tiên làm first_name, phần còn lại là last_name)
    SUBSTRING_INDEX(au.full_name, ' ', 1) as first_name,
    IF(LOCATE(' ', au.full_name) > 0, 
       SUBSTRING(au.full_name, LOCATE(' ', au.full_name) + 1), 
       '') as last_name,
    -- Nếu role là super_admin hoặc admin thì để là 'admin', ngược lại là 'user'
    CASE 
        WHEN au.role IN ('super_admin', 'admin') THEN 'admin'
        ELSE 'user'
    END as role,
    au.is_active,
    au.created_at,
    NOW() as updated_at
FROM admin_users au
WHERE NOT EXISTS (
    SELECT 1 FROM users u WHERE u.email = au.email
);

-- Xóa bảng admin_users nếu không còn cần thiết
-- LƯU Ý: Chỉ bỏ comment dòng dưới nếu bạn chắc chắn muốn xóa bảng admin_users
 DROP TABLE IF EXISTS admin_users;

-- Thêm index cho cột role để tối ưu hiệu suất truy vấn
CREATE INDEX IF NOT EXISTS idx_role ON users(role);

-- Cập nhật các trường cần thiết cho tài khoản admin
-- UPDATE users SET role = 'admin' WHERE email = 'admin@example.com';
