<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

// Thống kê tổng quan
$totalBooks = fetchOne("SELECT COUNT(*) as count FROM books")['count'];
$totalUsers = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'member'")['count'];
$totalBorrowing = fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'borrowing'")['count'];
$totalOverdue = fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'borrowing' AND due_date < CURDATE()")['count'];

// Sách mới nhất
$recentBooks = fetchAll("
    SELECT b.*, c.category_name
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.category_id
    ORDER BY b.created_at DESC
    LIMIT 5
");

// Hoạt động gần đây
$recentActivities = fetchAll("
    SELECT br.*, b.title, u.full_name, u.email
    FROM borrowing br
    INNER JOIN books b ON br.book_id = b.book_id
    INNER JOIN users u ON br.user_id = u.user_id
    ORDER BY br.created_at DESC
    LIMIT 8
");

$pageTitle = "Dashboard";
$currentPage = "index";
include 'includes/admin_header.php';
?>

        <!-- Page Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold text-gray-900">Dashboard</h2>
            <p class="text-gray-600 mt-1">Tổng quan hệ thống thư viện</p>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Books -->
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600 mb-1">Tổng số sách</p>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($totalBooks) ?></p>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                </div>
                <a href="books.php" class="text-sm text-blue-600 hover:text-blue-700 font-medium mt-3 inline-block">
                    Xem chi tiết →
                </a>
            </div>

            <!-- Borrowing -->
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600 mb-1">Đang mượn</p>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($totalBorrowing) ?></p>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                </div>
                <a href="borrowing.php" class="text-sm text-emerald-600 hover:text-emerald-700 font-medium mt-3 inline-block">
                    Xem chi tiết →
                </a>
            </div>

            <!-- Total Users -->
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600 mb-1">Người dùng</p>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($totalUsers) ?></p>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                </div>
                <a href="users.php" class="text-sm text-purple-600 hover:text-purple-700 font-medium mt-3 inline-block">
                    Xem chi tiết →
                </a>
            </div>

            <!-- Overdue -->
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600 mb-1">Quá hạn</p>
                        <p class="text-3xl font-bold text-gray-900"><?= number_format($totalOverdue) ?></p>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-red-500 to-red-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <a href="borrowing.php?status=overdue" class="text-sm text-red-600 hover:text-red-700 font-medium mt-3 inline-block">
                    Xem chi tiết →
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Recent Books -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-gray-900">Sách mới nhất</h3>
                            <a href="books.php" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">
                                Xem tất cả →
                            </a>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b border-gray-100">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tên sách</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tác giả</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Danh mục</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Số lượng</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($recentBooks as $book): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-gray-900"><?= htmlspecialchars($book['title']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($book['author'] ?? 'N/A') ?></td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 bg-indigo-100 text-indigo-700 text-xs font-medium rounded-full">
                                                <?= htmlspecialchars($book['category_name'] ?? 'N/A') ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600"><?= $book['quantity'] ?></td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <a href="books.php?action=edit&id=<?= $book['book_id'] ?>" class="text-indigo-600 hover:text-indigo-700 font-medium text-sm">
                                                    Sửa
                                                </a>
                                                <span class="text-gray-300">|</span>
                                                <a href="books.php?action=delete&id=<?= $book['book_id'] ?>" class="text-red-600 hover:text-red-700 font-medium text-sm" onclick="return confirm('Bạn có chắc chắn muốn xóa sách này?')">
                                                    Xóa
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Hoạt động gần đây</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4 max-h-96 overflow-y-auto">
                            <?php foreach ($recentActivities as $activity): ?>
                                <?php
                                $statusIcon = match($activity['status']) {
                                    'returned' => '✅',
                                    'overdue' => '⚠️',
                                    default => '📖'
                                };
                                $statusColor = match($activity['status']) {
                                    'returned' => 'text-emerald-600',
                                    'overdue' => 'text-red-600',
                                    default => 'text-blue-600'
                                };
                                $statusText = match($activity['status']) {
                                    'returned' => 'Đã trả sách',
                                    'overdue' => 'Quá hạn',
                                    default => 'Mượn sách'
                                };
                                ?>
                                <div class="flex gap-3">
                                    <div class="flex-shrink-0 w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center text-xl">
                                        <?= $statusIcon ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 truncate">
                                            <?= htmlspecialchars($activity['full_name']) ?>
                                        </p>
                                        <p class="text-sm text-gray-600 truncate">
                                            <?= htmlspecialchars($activity['title']) ?>
                                        </p>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="text-xs <?= $statusColor ?> font-medium">
                                                <?= $statusText ?>
                                            </span>
                                            <span class="text-xs text-gray-400">•</span>
                                            <span class="text-xs text-gray-500">
                                                <?= formatDateTime($activity['created_at']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<?php include 'includes/admin_footer.php'; ?>
