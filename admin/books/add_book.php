<?php
/**
 * Thêm sách mới
 */

require_once '../../config/database.php';
require_once '../../includes/functions.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = escape($_POST['title'] ?? '');
    $author = escape($_POST['author'] ?? '');
    $publisher = escape($_POST['publisher'] ?? '');
    $publish_year = (int)($_POST['publish_year'] ?? 0);
    $isbn = escape($_POST['isbn'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    $description = escape($_POST['description'] ?? '');

    // Upload image
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload = uploadImage($_FILES['image'], '../../uploads/');
        if ($upload['success']) {
            $image = $upload['filename'];
        }
    }

    // Validate
    if (empty($title)) {
        setFlashMessage('error', 'Vui lòng nhập tên sách');
        redirect('../books.php');
    }

    // Insert
    $sql = "INSERT INTO books (title, author, publisher, publish_year, isbn, category_id, quantity, available, description, image)
            VALUES ('$title', '$author', '$publisher', $publish_year, '$isbn', $category_id, $quantity, $quantity, '$description', '$image')";

    if (query($sql)) {
        setFlashMessage('success', 'Thêm sách thành công');
    } else {
        setFlashMessage('error', 'Thêm sách thất bại');
    }

    redirect('../books.php');
} else {
    redirect('../books.php');
}
?>
