<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

// Lấy bộ lọc
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Xây dựng query
$where = [];
$params = [];

if ($status !== 'all') {
    if ($status === 'overdue') {
        $where[] = "(br.status = 'borrowing' AND br.due_date < CURDATE())";
    } else {
        $where[] = "br.status = ?";
        $params[] = $status;
    }
}

if ($search) {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR b.title LIKE ?)";
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Đếm tổng số
$conn = getConnection();
$countSql = "SELECT COUNT(*) as total
             FROM borrowing br
             INNER JOIN users u ON br.user_id = u.user_id
             INNER JOIN books b ON br.book_id = b.book_id
             $whereClause";
$stmt = $conn->prepare($countSql);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$totalRecords = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Lấy danh sách
$sql = "SELECT br.*, b.title, b.author, b.image,
               u.full_name, u.email, u.phone,
               DATEDIFF(CURDATE(), br.due_date) as overdue_days
        FROM borrowing br
        INNER JOIN users u ON br.user_id = u.user_id
        INNER JOIN books b ON br.book_id = b.book_id
        $whereClause
        ORDER BY br.borrow_date DESC
        LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params) - 2) . 'ii';
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$borrowings = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalPages = ceil($totalRecords / $perPage);

// Thống kê
$stats = [
    'all' => fetchOne("SELECT COUNT(*) as count FROM borrowing")['count'],
    'pending' => fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'pending'")['count'],
    'borrowing' => fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'borrowing'")['count'],
    'returned' => fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'returned'")['count'],
    'overdue' => fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'borrowing' AND due_date < CURDATE()")['count'],
];

$pageTitle = "Quản Lý Mượn/Trả";
$currentPage = "borrowing";
include 'includes/admin_header.php';
?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Tổng số</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($stats['all']) ?></h3>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Chờ lấy</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($stats['pending']) ?></h3>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-blue-400 to-cyan-500 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Đang mượn</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($stats['borrowing']) ?></h3>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-orange-500 to-amber-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Đã trả</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($stats['returned']) ?></h3>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Quá hạn</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($stats['overdue']) ?></h3>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-red-500 to-pink-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Borrowing List -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="p-6 border-b border-gray-100">
                <h3 class="text-lg font-bold text-gray-900">Danh sách mượn/trả sách</h3>
            </div>

            <div class="p-6">
                <!-- Search and Filter Tabs -->
                <div class="mb-6">
                    <form method="GET" class="flex flex-col sm:flex-row gap-3 mb-4">
                        <div class="flex-1 relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Tìm người dùng hoặc sách..."
                                   class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                            <svg class="w-5 h-5 text-gray-400 absolute right-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
                        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition font-medium">
                            Tìm kiếm
                        </button>
                    </form>

                    <!-- Status Filter Tabs -->
                    <div class="flex flex-wrap gap-2">
                        <a href="?status=all<?= $search ? '&search=' . urlencode($search) : '' ?>"
                           class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $status === 'all' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                            Tất cả (<?= number_format($stats['all']) ?>)
                        </a>
                        <a href="?status=pending<?= $search ? '&search=' . urlencode($search) : '' ?>"
                           class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $status === 'pending' ? 'bg-cyan-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                            Chờ lấy sách (<?= number_format($stats['pending']) ?>)
                        </a>
                        <a href="?status=borrowing<?= $search ? '&search=' . urlencode($search) : '' ?>"
                           class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $status === 'borrowing' ? 'bg-orange-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                            Đang mượn (<?= number_format($stats['borrowing']) ?>)
                        </a>
                        <a href="?status=returned<?= $search ? '&search=' . urlencode($search) : '' ?>"
                           class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $status === 'returned' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                            Đã trả (<?= number_format($stats['returned']) ?>)
                        </a>
                        <a href="?status=overdue<?= $search ? '&search=' . urlencode($search) : '' ?>"
                           class="px-4 py-2 rounded-lg text-sm font-medium transition <?= $status === 'overdue' ? 'bg-red-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                            Quá hạn (<?= number_format($stats['overdue']) ?>)
                        </a>
                    </div>
                </div>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">ID</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Người mượn</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Sách</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Ngày mượn</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Hạn trả</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Ngày trả</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Trạng thái</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (count($borrowings) > 0): ?>
                                <?php foreach ($borrowings as $borrow): ?>
                                    <?php
                                    $isOverdue = $borrow['status'] === 'borrowing' && $borrow['overdue_days'] > 0;
                                    $statusClass = '';
                                    $statusText = '';

                                    if ($borrow['status'] === 'pending') {
                                        $statusClass = 'bg-blue-50 text-blue-700';
                                        $statusText = 'Chờ lấy sách';
                                    } elseif ($borrow['status'] === 'returned') {
                                        $statusClass = 'bg-emerald-50 text-emerald-700';
                                        $statusText = 'Đã trả';
                                    } elseif ($isOverdue) {
                                        $statusClass = 'bg-red-50 text-red-700';
                                        $statusText = 'Quá hạn ' . abs($borrow['overdue_days']) . ' ngày';
                                    } else {
                                        $statusClass = 'bg-orange-50 text-orange-700';
                                        $statusText = 'Đang mượn';
                                    }

                                    // Generate user initials
                                    $nameParts = explode(' ', $borrow['full_name']);
                                    $initials = '';
                                    if (count($nameParts) >= 2) {
                                        $initials = strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[count($nameParts) - 1], 0, 1));
                                    } else {
                                        $initials = strtoupper(mb_substr($borrow['full_name'], 0, 2));
                                    }
                                    ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="py-4 px-4 text-sm text-gray-600">#<?= $borrow['borrow_id'] ?></td>
                                        <td class="py-4 px-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-full flex items-center justify-center flex-shrink-0">
                                                    <span class="text-white text-sm font-semibold"><?= $initials ?></span>
                                                </div>
                                                <div>
                                                    <div class="font-medium text-gray-900 text-sm"><?= htmlspecialchars($borrow['full_name']) ?></div>
                                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($borrow['email']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4">
                                            <div class="font-medium text-gray-900 text-sm"><?= htmlspecialchars($borrow['title']) ?></div>
                                            <div class="text-xs text-gray-500"><?= htmlspecialchars($borrow['author'] ?? 'N/A') ?></div>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-gray-600"><?= formatDate($borrow['borrow_date']) ?></td>
                                        <td class="py-4 px-4 text-sm">
                                            <span class="<?= $isOverdue ? 'text-red-600 font-semibold' : 'text-gray-600' ?>">
                                                <?= formatDate($borrow['due_date']) ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-gray-600">
                                            <?= $borrow['return_date'] ? formatDate($borrow['return_date']) : '-' ?>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold <?= $statusClass ?>">
                                                <?= $statusText ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <?php if ($borrow['status'] === 'pending'): ?>
                                                <form action="update_borrow_status.php" method="POST" class="inline">
                                                    <input type="hidden" name="borrow_id" value="<?= $borrow['borrow_id'] ?>">
                                                    <input type="hidden" name="action" value="confirm_pickup">
                                                    <button type="submit" class="px-3 py-1.5 bg-green-600 text-white text-xs font-semibold rounded-lg hover:bg-green-700 transition">
                                                        Xác nhận đã lấy
                                                    </button>
                                                </form>
                                            <?php elseif ($borrow['status'] === 'borrowing'): ?>
                                                <span class="text-xs text-gray-500">-</span>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-500">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center">
                                        <div class="text-gray-400 text-lg">Không tìm thấy kết quả nào</div>
                                        <p class="text-gray-500 text-sm mt-2">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="flex items-center justify-between mt-6">
                        <p class="text-sm text-gray-600">
                            Hiển thị <?= $offset + 1 ?>-<?= min($offset + $perPage, $totalRecords) ?> của <?= number_format($totalRecords) ?> kết quả
                        </p>
                        <div class="flex items-center gap-2">
                            <?php
                            $queryParams = $_GET;

                            // Previous button
                            if ($page > 1):
                                $queryParams['page'] = $page - 1;
                            ?>
                                <a href="?<?= http_build_query($queryParams) ?>"
                                   class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm font-medium transition">
                                    Trước
                                </a>
                            <?php else: ?>
                                <span class="px-3 py-1.5 border border-gray-200 rounded-lg text-sm text-gray-400 cursor-not-allowed">Trước</span>
                            <?php endif; ?>

                            <?php
                            // Page numbers
                            for ($i = 1; $i <= $totalPages; $i++):
                                if ($i == $page || $i == 1 || $i == $totalPages || ($i >= $page - 1 && $i <= $page + 1)):
                                    $queryParams['page'] = $i;
                            ?>
                                    <a href="?<?= http_build_query($queryParams) ?>"
                                       class="px-3 py-1.5 rounded-lg text-sm font-medium transition <?= $i === $page ? 'bg-indigo-600 text-white' : 'border border-gray-300 hover:bg-gray-50' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php elseif ($i == $page - 2 || $i == $page + 2): ?>
                                    <span class="px-2 text-gray-400">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php
                            // Next button
                            if ($page < $totalPages):
                                $queryParams['page'] = $page + 1;
                            ?>
                                <a href="?<?= http_build_query($queryParams) ?>"
                                   class="px-3 py-1.5 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm font-medium transition">
                                    Sau
                                </a>
                            <?php else: ?>
                                <span class="px-3 py-1.5 border border-gray-200 rounded-lg text-sm text-gray-400 cursor-not-allowed">Sau</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

<?php include 'includes/admin_footer.php'; ?>
