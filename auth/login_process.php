<?php
/**
 * Xử lý đăng nhập
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate
    if (empty($username) || empty($password)) {
        setFlashMessage('error', 'Vui lòng nhập đầy đủ thông tin');
        redirect('../login.php');
    }

    // Tìm user (bỏ kiểm tra status trong SQL để kiểm tra riêng)
    $sql = "SELECT * FROM users WHERE (username = ? OR email = ?) LIMIT 1";
    $user = fetchOne($sql, [$username, $username]);

    if (!$user) {
        setFlashMessage('error', 'Tài khoản không tồn tại');
        redirect('../login.php');
    }

    // Kiểm tra password trước
    if (!verifyPassword($password, $user['password'])) {
        setFlashMessage('error', 'Mật khẩu không chính xác');
        redirect('../login.php');
    }

    // Kiểm tra trạng thái tài khoản
    if ($user['status'] === 'banned') {
        setFlashMessage('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên để được hỗ trợ.');
        redirect('../login.php');
    }

    if ($user['status'] === 'inactive') {
        setFlashMessage('warning', 'Tài khoản của bạn đang bị tạm ngưng. Vui lòng liên hệ quản trị viên để được kích hoạt lại.');
        redirect('../login.php');
    }

    // Đăng nhập thành công - lưu vào session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];

    setFlashMessage('success', 'Đăng nhập thành công! Chào mừng ' . $user['full_name']);

    // Redirect về trang chủ cho cả admin và user
    // Admin sẽ thấy nút "Quản trị" ở header để vào trang admin
    redirect('../index.php');
} else {
    redirect('../login.php');
}
?>
