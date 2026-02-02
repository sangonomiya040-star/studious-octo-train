<?php
/**
 * Xử lý trả sách
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $borrow_id = (int)($_POST['borrow_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    // Validate
    if ($borrow_id <= 0) {
        setFlashMessage('error', 'Yêu cầu không hợp lệ');
        redirect('../my_books.php');
    }

    // Lấy thông tin mượn sách
    $borrowing = fetchOne("SELECT * FROM borrowing WHERE borrow_id = ? AND user_id = ? AND status = 'borrowing'", [$borrow_id, $user_id]);

    if (!$borrowing) {
        setFlashMessage('error', 'Không tìm thấy thông tin mượn sách hoặc sách chưa được lấy');
        redirect('../my_books.php');
    }

    $return_date = date('Y-m-d');

    // Cập nhật status
    $sql = "UPDATE borrowing SET return_date = ?, status = 'returned' WHERE borrow_id = ?";

    if (query($sql, [$return_date, $borrow_id])) {
        // Cập nhật available
        query("UPDATE books SET available = available + 1 WHERE book_id = ?", [$borrowing['book_id']]);

        setFlashMessage('success', 'Trả sách thành công');
    } else {
        setFlashMessage('error', 'Trả sách thất bại');
    }

    redirect('../my_books.php');
} else {
    redirect('../my_books.php');
}
?>
