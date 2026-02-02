-- ================================================
-- LIBRARY MANAGEMENT SYSTEM - DATABASE
-- Hệ thống Quản lý Thư viện
-- ================================================

-- Tạo database
CREATE DATABASE IF NOT EXISTS library_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_management;

-- ================================================
-- Bảng Categories (Danh mục sách)
-- ================================================
CREATE TABLE IF NOT EXISTS categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Bảng Books (Sách)
-- ================================================
CREATE TABLE IF NOT EXISTS books (
    book_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(100),
    publisher VARCHAR(100),
    publish_year INT,
    isbn VARCHAR(20) UNIQUE,
    category_id INT,
    quantity INT DEFAULT 0,
    available INT DEFAULT 0,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL,
    INDEX idx_title (title),
    INDEX idx_author (author),
    INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Bảng Users (Người dùng)
-- ================================================
CREATE TABLE IF NOT EXISTS users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('admin', 'member') DEFAULT 'member',
    status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- Bảng Borrowing (Mượn sách)
-- ================================================
CREATE TABLE IF NOT EXISTS borrowing (
    borrow_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('pending', 'borrowing', 'returned', 'overdue') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_book (book_id),
    INDEX idx_status (status),
    INDEX idx_borrow_date (borrow_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================

-- ================================================
-- INSERT DỮ LIỆU MẪU
-- ================================================

-- Thêm danh mục sách
INSERT INTO categories (category_name, description) VALUES
('Công nghệ thông tin', 'Sách về lập trình, phần mềm, CNTT'),
('Kinh tế - Quản lý', 'Sách về kinh tế, quản trị kinh doanh'),
('Văn học', 'Sách văn học trong nước và nước ngoài'),
('Kỹ năng sống', 'Sách phát triển bản thân, kỹ năng mềm'),
('Khoa học - Công nghệ', 'Sách khoa học tự nhiên, công nghệ'),
('Tâm lý - Tư duy', 'Sách về tâm lý học, tư duy');

-- Thêm tài khoản (mật khẩu: password123)
INSERT INTO users (username, password, full_name, email, phone, role, status) VALUES
('admin', '$2y$10$CwTycUXWue0Thq9StjUM0uJ8qQ5ZQbqQJ8FqN8qGqQqJ8FqN8qGq', 'Quản trị viên', 'admin@library.com', '0123456789', 'admin', 'active'),
('nguyenvana', '$2y$10$CwTycUXWue0Thq9StjUM0uJ8qQ5ZQbqQJ8FqN8qGqQqJ8FqN8qGq', 'Nguyễn Văn A', 'nguyenvana@gmail.com', '0987654321', 'member', 'active');

-- Thêm sách mẫu
INSERT INTO books (title, author, publisher, publish_year, isbn, category_id, quantity, available, description, image) VALUES
('Lập trình Web với PHP & MySQL', 'Nguyễn Văn An', 'NXB Giáo dục', 2023, '978-1234567890', 1, 12, 12, 'Sách hướng dẫn lập trình PHP và MySQL', 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=400&h=600&fit=crop'),
('Marketing 5.0', 'Philip Kotler', 'NXB Trẻ', 2022, '978-1234567891', 2, 8, 8, 'Marketing thời đại số', 'https://images.unsplash.com/photo-1532012197267-da84d127e765?w=400&h=600&fit=crop'),
('Nhà Giả Kim', 'Paulo Coelho', 'NXB Văn học', 2020, '978-1234567892', 3, 5, 5, 'Tiểu thuyết nổi tiếng', 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?w=400&h=600&fit=crop'),
('Đắc Nhân Tâm', 'Dale Carnegie', 'NXB Tổng hợp', 2019, '978-1234567893', 4, 0, 0, 'Nghệ thuật giao tiếp', 'https://images.unsplash.com/photo-1512820790803-83ca734da794?w=400&h=600&fit=crop'),
('Sapiens: Lược Sử Loài Người', 'Yuval Noah Harari', 'NXB Thế giới', 2021, '978-1234567894', 5, 15, 15, 'Lịch sử loài người', 'https://images.unsplash.com/photo-1544947950-fa07a98d237f?w=400&h=600&fit=crop');

-- ================================================
-- Bảng Settings (Cài đặt hệ thống)
-- ================================================
CREATE TABLE IF NOT EXISTS settings (
    setting_id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('text', 'textarea', 'number', 'email', 'phone', 'url') DEFAULT 'text',
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thêm dữ liệu mặc định cho settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'Hệ thống Quản lý Thư viện', 'text', 'Tên website/hệ thống'),
('site_description', 'Hệ thống quản lý thư viện trực tuyến hiện đại', 'textarea', 'Mô tả về website'),
('contact_email', 'library@example.com', 'email', 'Email liên hệ'),
('contact_phone', '024-1234-5678', 'phone', 'Số điện thoại liên hệ'),
('contact_address', 'Số 1 Đại Cồ Việt, Hai Bà Trưng, Hà Nội', 'textarea', 'Địa chỉ'),
('opening_hours', 'Thứ 2 - Thứ 6: 8:00 - 17:00, Thứ 7: 8:00 - 12:00', 'textarea', 'Giờ mở cửa'),
('max_borrow_days', '14', 'number', 'Số ngày mượn tối đa'),
('max_books_per_user', '5', 'number', 'Số sách tối đa mỗi người được mượn'),
('facebook_url', '', 'url', 'Link Facebook'),
('twitter_url', '', 'url', 'Link Twitter'),
('instagram_url', '', 'url', 'Link Instagram');

-- ================================================
-- VIEW để xem thông tin mượn sách chi tiết
-- ================================================
CREATE OR REPLACE VIEW v_borrowing_detail AS
SELECT
    b.borrow_id,
    b.borrow_date,
    b.due_date,
    b.return_date,
    b.status,
    u.user_id,
    u.username,
    u.full_name,
    u.email,
    bk.book_id,
    bk.title,
    bk.author,
    bk.image,
    DATEDIFF(CURDATE(), b.due_date) as days_overdue
FROM borrowing b
JOIN users u ON b.user_id = u.user_id
JOIN books bk ON b.book_id = bk.book_id;
