<?php
/**
 * Common Functions
 * Các hàm dùng chung trong hệ thống
 */

// Bắt đầu session nếu chưa có
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Kiểm tra đăng nhập
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Kiểm tra quyền admin
 */
function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

/**
 * Lấy thông tin user hiện tại
 */
function getCurrentUser() {
    if (isLoggedIn()) {
        return [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'full_name' => $_SESSION['full_name'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['role']
        ];
    }
    return null;
}

/**
 * Redirect đến trang khác
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Kiểm tra và redirect nếu chưa đăng nhập
 */
function requireLogin() {
    if (!isLoggedIn()) {
        redirect('login.php');
    }
}

/**
 * Kiểm tra và redirect nếu không phải admin
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirect('index.php');
    }
}

/**
 * Set flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_type'] = $type; // success, error, warning, info
    $_SESSION['flash_message'] = $message;
}

/**
 * Get flash message
 * Supports both new format (flash_message) and old format (success, error, warning, info)
 */
function getFlashMessage() {
    // Check new format first
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_type']);
        unset($_SESSION['flash_message']);
        return ['type' => $type, 'message' => $message];
    }

    // Check old format for backward compatibility
    $oldTypes = ['success', 'error', 'warning', 'info'];
    foreach ($oldTypes as $type) {
        if (isset($_SESSION[$type])) {
            $message = $_SESSION[$type];
            unset($_SESSION[$type]);
            return ['type' => $type, 'message' => $message];
        }
    }

    return null;
}

/**
 * Hiển thị flash message HTML
 */
function displayFlashMessage() {
    $flash = getFlashMessage();
    if ($flash) {
        $colors = [
            'success' => 'bg-green-50 border-green-500 text-green-700',
            'error' => 'bg-red-50 border-red-500 text-red-700',
            'warning' => 'bg-yellow-50 border-yellow-500 text-yellow-700',
            'info' => 'bg-blue-50 border-blue-500 text-blue-700'
        ];
        $color = $colors[$flash['type']] ?? $colors['info'];
        echo "<div class='mb-4 p-4 border-l-4 rounded {$color}'>{$flash['message']}</div>";
    }
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone
 */
function isValidPhone($phone) {
    return preg_match('/^[0-9]{10,11}$/', $phone);
}

/**
 * Hash password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify password
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Sanitize output
 */
function clean($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Format date
 */
function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '';
    return date($format, strtotime($date));
}

/**
 * Format datetime
 */
function formatDateTime($datetime, $format = 'd/m/Y H:i') {
    if (empty($datetime)) return '';
    return date($format, strtotime($datetime));
}

/**
 * Tính số ngày giữa 2 ngày
 */
function daysBetween($date1, $date2) {
    $d1 = new DateTime($date1);
    $d2 = new DateTime($date2);
    return $d1->diff($d2)->days;
}

/**
 * Upload file ảnh
 */
function uploadImage($file, $targetDir = 'uploads/') {
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/jpg'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Không có file được upload'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Lỗi khi upload file'];
    }

    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Chỉ chấp nhận file ảnh (JPG, PNG, GIF)'];
    }

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'File quá lớn (tối đa 5MB)'];
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $targetDir . $filename;

    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
    }

    return ['success' => false, 'message' => 'Không thể lưu file'];
}

/**
 * Pagination
 */
function paginate($total, $perPage = 10, $currentPage = 1) {
    $totalPages = ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_prev' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages
    ];
}

/**
 * Tạo URL phân trang
 */
function paginationUrl($page) {
    $url = $_SERVER['PHP_SELF'];
    $params = $_GET;
    $params['page'] = $page;
    return $url . '?' . http_build_query($params);
}

/**
 * Lấy giá trị setting theo key
 */
function getSetting($key, $default = '') {
    require_once __DIR__ . '/../config/database.php';
    $conn = getConnection();

    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        return $row['setting_value'];
    }

    return $default;
}

/**
 * Lấy tất cả settings
 */
function getAllSettings() {
    require_once __DIR__ . '/../config/database.php';
    $conn = getConnection();

    $result = $conn->query("SELECT * FROM settings ORDER BY setting_key");
    $settings = [];

    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row;
    }

    return $settings;
}

/**
 * Cập nhật giá trị setting
 */
function updateSetting($key, $value) {
    require_once __DIR__ . '/../config/database.php';
    $conn = getConnection();

    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
    $stmt->bind_param("ss", $value, $key);

    return $stmt->execute();
}

/**
 * Cập nhật nhiều settings cùng lúc
 */
function updateSettings($data) {
    require_once __DIR__ . '/../config/database.php';
    $conn = getConnection();

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");

        foreach ($data as $key => $value) {
            $stmt->bind_param("ss", $value, $key);
            $stmt->execute();
        }

        $conn->commit();
        return true;
    } catch (Exception $e) {
        $conn->rollback();
        return false;
    }
}
?>
