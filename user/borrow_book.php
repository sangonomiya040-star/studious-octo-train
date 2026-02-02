<?php
/**
 * Xử lý mượn sách
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_id = (int)($_POST['book_id'] ?? 0);
    $user_id = $_SESSION['user_id'];

    // Validate
    if ($book_id <= 0) {
        setFlashMessage('error', 'Sách không hợp lệ');
        redirect('../books.php');
    }

    // Kiểm tra sách có sẵn không
    $book = fetchOne("SELECT * FROM books WHERE book_id = $book_id AND available > 0");

    if (!$book) {
        setFlashMessage('error', 'Sách không còn sẵn để mượn');
        redirect('../books.php');
    }

    // Kiểm tra user đã mượn sách này chưa trả
    $existing = fetchOne("SELECT borrow_id FROM borrowing WHERE user_id = $user_id AND book_id = $book_id AND status = 'borrowing'");

    if ($existing) {
        setFlashMessage('error', 'Bạn đang mượn sách này rồi');
        redirect('../books.php');
    }

    // Tính ngày hạn trả (14 ngày)
    $borrow_date = date('Y-m-d');
    $due_date = date('Y-m-d', strtotime('+14 days'));

    // Insert borrowing với status là 'pending' (chờ lấy sách)
    $sql = "INSERT INTO borrowing (user_id, book_id, borrow_date, due_date, status)
            VALUES ($user_id, $book_id, '$borrow_date', '$due_date', 'pending')";

    if (query($sql)) {
        // Cập nhật available
        query("UPDATE books SET available = available - 1 WHERE book_id = $book_id");

        // Lưu borrow_id vào session để hiển thị modal
        $borrow_id = getConnection()->insert_id;
        $_SESSION['show_pickup_modal'] = true;
        $_SESSION['new_borrow_id'] = $borrow_id;

        setFlashMessage('success', 'Đặt mượn sách thành công! Vui lòng đến thư viện để lấy sách.');
    } else {
        setFlashMessage('error', 'Mượn sách thất bại');
    }

    redirect('../my_books.php');
} else {
    redirect('../books.php');
}
?>
