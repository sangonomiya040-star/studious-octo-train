<?php
/**
 * Xử lý đăng ký tài khoản
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = escape($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = escape($_POST['full_name'] ?? '');
    $email = escape($_POST['email'] ?? '');
    $phone = escape($_POST['phone'] ?? '');

    // Validate
    $errors = [];

    if (empty($username)) {
        $errors[] = 'Vui lòng nhập tên đăng nhập';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Tên đăng nhập phải có ít nhất 3 ký tự';
    }

    if (empty($full_name)) {
        $errors[] = 'Vui lòng nhập họ tên';
    }

    if (empty($email)) {
        $errors[] = 'Vui lòng nhập email';
    } elseif (!isValidEmail($email)) {
        $errors[] = 'Email không hợp lệ';
    }

    if (!empty($phone) && !isValidPhone($phone)) {
        $errors[] = 'Số điện thoại không hợp lệ';
    }

    if (empty($password)) {
        $errors[] = 'Vui lòng nhập mật khẩu';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự';
    }

    if ($password !== $confirm_password) {
        $errors[] = 'Mật khẩu xác nhận không khớp';
    }

    // Kiểm tra username đã tồn tại
    $checkUsername = fetchOne("SELECT user_id FROM users WHERE username = '$username'");
    if ($checkUsername) {
        $errors[] = 'Tên đăng nhập đã tồn tại';
    }

    // Kiểm tra email đã tồn tại
    $checkEmail = fetchOne("SELECT user_id FROM users WHERE email = '$email'");
    if ($checkEmail) {
        $errors[] = 'Email đã được sử dụng';
    }

    if (!empty($errors)) {
        setFlashMessage('error', implode('<br>', $errors));
        redirect('../login.php');
    }

    // Hash password
    $hashedPassword = hashPassword($password);

    // Insert user
    $sql = "INSERT INTO users (username, password, full_name, email, phone, role, status)
            VALUES ('$username', '$hashedPassword', '$full_name', '$email', '$phone', 'member', 'active')";

    if (query($sql)) {
        setFlashMessage('success', 'Đăng ký thành công! Vui lòng đăng nhập');
        redirect('../login.php');
    } else {
        setFlashMessage('error', 'Đăng ký thất bại, vui lòng thử lại');
        redirect('../login.php');
    }
} else {
    redirect('../login.php');
}
?>
