<?php
/**
 * API lấy danh sách sách (cho trang books.php)
 */

require_once '../config/database.php';
require_once '../includes/functions.php';

// Lấy parameters
$search = escape($_GET['search'] ?? '');
$category_id = (int)($_GET['category'] ?? 0);
$status = escape($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;

// Build query
$where = [];

if (!empty($search)) {
    $where[] = "(title LIKE '%$search%' OR author LIKE '%$search%' OR isbn LIKE '%$search%')";
}

if ($category_id > 0) {
    $where[] = "category_id = $category_id";
}

if ($status === 'available') {
    $where[] = "available > 0";
} elseif ($status === 'unavailable') {
    $where[] = "available = 0";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$totalSql = "SELECT COUNT(*) as total FROM books $whereClause";
$totalResult = fetchOne($totalSql);
$total = $totalResult['total'] ?? 0;

// Get pagination
$pagination = paginate($total, $perPage, $page);

// Get books
$sql = "SELECT b.*, c.category_name
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.category_id
        $whereClause
        ORDER BY b.created_at DESC
        LIMIT {$pagination['offset']}, $perPage";

$books = fetchAll($sql);

// Return JSON (nếu cần)
if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'data' => $books,
        'pagination' => $pagination
    ]);
    exit();
}

// Hoặc return data để sử dụng trong PHP
return [
    'books' => $books,
    'pagination' => $pagination
];
?>
