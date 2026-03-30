-- Tạo bảng để lưu OAuth states
CREATE TABLE IF NOT EXISTS oauth_states (
    id INT AUTO_INCREMENT PRIMARY KEY,
    state VARCHAR(64) NOT NULL UNIQUE,
    provider VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_state (state),
    INDEX idx_created (created_at)
);

-- Xóa các state cũ hơn 10 phút (tự động cleanup)
-- Bạn có thể chạy query này định kỳ hoặc trong code
DELETE FROM oauth_states WHERE created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE);

