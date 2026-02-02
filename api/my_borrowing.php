<?php
/**
 * API lấy danh sách sách đang mượn của user
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

requireLogin();

$user_id = $_SESSION['user_id'];
$status = escape($_GET['status'] ?? 'borrowing');

// Build query
$where = "user_id = $user_id";

if ($status === 'borrowing') {
    $where .= " AND status = 'borrowing'";
} elseif ($status === 'returned') {
    $where .= " AND status = 'returned'";
}

// Get borrowing records
$sql = "SELECT b.*, bk.title, bk.author, bk.image, bk.book_id,
        DATEDIFF(CURDATE(), b.due_date) as days_overdue
        FROM borrowing b
        JOIN books bk ON b.book_id = bk.book_id
        WHERE $where
        ORDER BY b.created_at DESC";

$borrowings = fetchAll($sql);

// Return JSON
if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'data' => $borrowings
    ]);
    exit();
}

return $borrowings;
?>
