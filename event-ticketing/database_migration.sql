-- Migration: Thêm cột github_id vào bảng users để hỗ trợ GitHub OAuth
-- Chạy câu lệnh này trong phpMyAdmin hoặc MySQL client

-- Kiểm tra và thêm cột github_id nếu chưa tồn tại
ALTER TABLE users ADD COLUMN IF NOT EXISTS github_id VARCHAR(100) DEFAULT NULL;

-- Tạo index cho github_id để tìm kiếm nhanh hơn
CREATE INDEX idx_github_id ON users(github_id);

-- Cho phép password NULL (đối với user đăng ký qua OAuth)
ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NULL;

-- Thêm cột username nếu chưa có (tùy chọn)
ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(100) DEFAULT NULL;

-- Cập nhật username từ email nếu cần
UPDATE users SET username = SUBSTRING_INDEX(email, '@', 1) WHERE username IS NULL;

