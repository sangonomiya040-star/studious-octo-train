<?php
/**
 * Xóa sách
 */

require_once '../../config/database.php';
require_once '../../includes/functions.php';

requireAdmin();

if (isset($_GET['id'])) {
    $book_id = (int)$_GET['id'];

    if ($book_id > 0) {
        // Kiểm tra xem sách có đang được mượn không
        $borrowing = fetchOne("SELECT borrow_id FROM borrowing WHERE book_id = $book_id AND status = 'borrowing'");

        if ($borrowing) {
            setFlashMessage('error', 'Không thể xóa sách đang được mượn');
        } else {
            $sql = "DELETE FROM books WHERE book_id = $book_id";
            if (query($sql)) {
                setFlashMessage('success', 'Xóa sách thành công');
            } else {
                setFlashMessage('error', 'Xóa sách thất bại');
            }
        }
    }
}

redirect('../books.php');
?>
