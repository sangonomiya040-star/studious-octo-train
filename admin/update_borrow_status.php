<?php
/**
 * Xử lý cập nhật trạng thái mượn sách từ pending sang borrowing
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrow_id = (int)($_POST['borrow_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // Validate
    if ($borrow_id <= 0) {
        setFlashMessage('error', 'Yêu cầu không hợp lệ');
        redirect('borrowing.php');
    }

    // Kiểm tra borrow record tồn tại và đang ở trạng thái pending
    $borrow = fetchOne("SELECT * FROM borrowing WHERE borrow_id = ?", [$borrow_id]);

    if (!$borrow) {
        setFlashMessage('error', 'Không tìm thấy thông tin mượn sách');
        redirect('borrowing.php');
    }

    if ($action === 'confirm_pickup') {
        // Xác nhận người dùng đã đến lấy sách
        if ($borrow['status'] !== 'pending') {
            setFlashMessage('error', 'Trạng thái không hợp lệ để xác nhận');
            redirect('borrowing.php');
        }

        // Cập nhật trạng thái từ pending sang borrowing
        $sql = "UPDATE borrowing SET status = 'borrowing' WHERE borrow_id = ?";

        if (query($sql, [$borrow_id])) {
            setFlashMessage('success', 'Xác nhận người dùng đã lấy sách thành công!');
        } else {
            setFlashMessage('error', 'Cập nhật trạng thái thất bại');
        }
    } else {
        setFlashMessage('error', 'Hành động không hợp lệ');
    }

    redirect('borrowing.php');
} else {
    redirect('borrowing.php');
}
?>
