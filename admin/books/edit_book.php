<?php
/**
 * Sửa thông tin sách
 */

require_once '../../config/database.php';
require_once '../../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_id = (int)($_POST['book_id'] ?? 0);
    $title = escape($_POST['title'] ?? '');
    $author = escape($_POST['author'] ?? '');
    $publisher = escape($_POST['publisher'] ?? '');
    $publish_year = (int)($_POST['publish_year'] ?? 0);
    $isbn = escape($_POST['isbn'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $description = escape($_POST['description'] ?? '');

    // Validate
    if (empty($title) || $book_id <= 0) {
        setFlashMessage('error', 'Dữ liệu không hợp lệ');
        redirect('../books.php');
    }

    // Upload image nếu có
    $imageUpdate = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadImage($_FILES['image'], '../../uploads/');
        if ($upload['success']) {
            $imageUpdate = ", image = '{$upload['filename']}'";
        }
    }

    // Update
    $sql = "UPDATE books SET
            title = '$title',
            author = '$author',
            publisher = '$publisher',
            publish_year = $publish_year,
            isbn = '$isbn',
            category_id = $category_id,
            quantity = $quantity,
            description = '$description'
            $imageUpdate
            WHERE book_id = $book_id";

    if (query($sql)) {
        setFlashMessage('success', 'Cập nhật sách thành công');
    } else {
        setFlashMessage('error', 'Cập nhật sách thất bại');
    }

    redirect('../books.php');
} else {
    redirect('../books.php');
}
?>
