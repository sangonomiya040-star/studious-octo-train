<?php
/**
 * Xử lý gia hạn sách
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

    // Kiểm tra số lần gia hạn (giả sử lưu trong notes dạng JSON hoặc đếm)
    // Tối đa 2 lần gia hạn
    $notes = json_decode($borrowing['notes'] ?? '{}', true);
    $renew_count = $notes['renew_count'] ?? 0;

    if ($renew_count >= 2) {
        setFlashMessage('error', 'Bạn đã gia hạn tối đa 2 lần cho sách này');
        redirect('../my_books.php');
    }

    // Kiểm tra xem có quá hạn không
    $current_date = date('Y-m-d');
    if ($borrowing['due_date'] < $current_date) {
        setFlashMessage('error', 'Không thể gia hạn sách đã quá hạn. Vui lòng trả sách và liên hệ thư viện.');
        redirect('../my_books.php');
    }

    // Gia hạn thêm 7 ngày
    $new_due_date = date('Y-m-d', strtotime($borrowing['due_date'] . ' +7 days'));
    $renew_count++;
    $notes['renew_count'] = $renew_count;
    $notes_json = json_encode($notes);

    // Cập nhật due_date và notes
    $sql = "UPDATE borrowing SET due_date = ?, notes = ? WHERE borrow_id = ?";

    if (query($sql, [$new_due_date, $notes_json, $borrow_id])) {
        setFlashMessage('success', "Gia hạn sách thành công! Hạn mới: " . date('d/m/Y', strtotime($new_due_date)) . " (Đã gia hạn $renew_count/2 lần)");
    } else {
        setFlashMessage('error', 'Gia hạn sách thất bại');
    }

    redirect('../my_books.php');
} else {
    redirect('../my_books.php');
}
?>
