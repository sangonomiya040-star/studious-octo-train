<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

// Thống kê tổng quan
$totalBooks = fetchOne("SELECT COUNT(*) as count FROM books")['count'];
$totalUsers = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'member'")['count'];
$totalBorrowing = fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'borrowing'")['count'];
$totalReturned = fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'returned'")['count'];
$totalOverdue = fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE status = 'borrowing' AND due_date < CURDATE()")['count'];

// Thống kê theo danh mục
$categoryStats = fetchAll("
    SELECT c.category_name,
           COUNT(DISTINCT b.book_id) as total_books,
           SUM(b.quantity) as total_quantity,
           SUM(b.available) as total_available,
           COUNT(DISTINCT br.borrow_id) as total_borrowed
    FROM categories c
    LEFT JOIN books b ON c.category_id = b.category_id
    LEFT JOIN borrowing br ON b.book_id = br.book_id
    GROUP BY c.category_id, c.category_name
    ORDER BY total_books DESC
");

// Sách được mượn nhiều nhất
$popularBooks = fetchAll("
    SELECT b.book_id, b.title, b.author, b.image, c.category_name,
           COUNT(br.borrow_id) as borrow_count
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.category_id
    INNER JOIN borrowing br ON b.book_id = br.book_id
    GROUP BY b.book_id
    ORDER BY borrow_count DESC
    LIMIT 10
");

// Người dùng tích cực nhất
$activeUsers = fetchAll("
    SELECT u.user_id, u.full_name, u.email, u.created_at,
           COUNT(br.borrow_id) as total_borrowed,
           COUNT(CASE WHEN br.status = 'borrowing' THEN 1 END) as currently_borrowing,
           COUNT(CASE WHEN br.status = 'returned' THEN 1 END) as returned_count
    FROM users u
    LEFT JOIN borrowing br ON u.user_id = br.user_id
    WHERE u.role = 'member'
    GROUP BY u.user_id
    HAVING total_borrowed > 0
    ORDER BY total_borrowed DESC
    LIMIT 10
");

// Thống kê theo tháng (6 tháng gần nhất)
$monthlyStats = fetchAll("
    SELECT
        DATE_FORMAT(borrow_date, '%Y-%m') as month,
        COUNT(*) as total_borrows,
        COUNT(CASE WHEN status = 'returned' THEN 1 END) as returned,
        COUNT(CASE WHEN status = 'borrowing' THEN 1 END) as borrowing
    FROM borrowing
    WHERE borrow_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(borrow_date, '%Y-%m')
    ORDER BY month DESC
");

// Thống kê sách sắp hết
$lowStockBooks = fetchAll("
    SELECT b.book_id, b.title, b.author, b.quantity, b.available, c.category_name
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.category_id
    WHERE b.available <= 2 AND b.available > 0
    ORDER BY b.available ASC
    LIMIT 10
");

// Thống kê sách hết hàng
$outOfStockBooks = fetchAll("
    SELECT b.book_id, b.title, b.author, b.quantity, c.category_name,
           COUNT(br.borrow_id) as waiting_count
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.category_id
    LEFT JOIN borrowing br ON b.book_id = br.book_id AND br.status = 'borrowing'
    WHERE b.available = 0
    GROUP BY b.book_id
    ORDER BY waiting_count DESC
    LIMIT 10
");

$pageTitle = "Thống Kê";
$currentPage = "statistics";
include 'includes/admin_header.php';
?>

        <!-- Page Header -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold text-gray-900">Thống Kê</h2>
            <p class="text-gray-600 mt-1">Tổng quan và phân tích dữ liệu hệ thống</p>
        </div>

        <!-- Overview Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Tổng sách</p>
                <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalBooks) ?></h3>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Người dùng</p>
                <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalUsers) ?></h3>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-amber-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Đang mượn</p>
                <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalBorrowing) ?></h3>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Đã trả</p>
                <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalReturned) ?></h3>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-red-500 to-pink-600 rounded-lg flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
                <p class="text-sm text-gray-600 mb-1">Quá hạn</p>
                <h3 class="text-2xl font-bold text-gray-900"><?= number_format($totalOverdue) ?></h3>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Category Statistics -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900">Thống kê theo danh mục</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <?php foreach ($categoryStats as $index => $stat): ?>
                            <?php
                            $percentage = $stat['total_quantity'] > 0 ? ($stat['total_available'] / $stat['total_quantity']) * 100 : 0;
                            $barColor = $percentage > 50 ? 'bg-emerald-500' : ($percentage > 20 ? 'bg-orange-500' : 'bg-red-500');
                            ?>
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm font-medium text-gray-900"><?= htmlspecialchars($stat['category_name']) ?></span>
                                    <span class="text-sm text-gray-600"><?= $stat['total_books'] ?> đầu sách</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="flex-1 bg-gray-200 rounded-full h-2">
                                        <div class="<?= $barColor ?> h-2 rounded-full transition-all" style="width: <?= min($percentage, 100) ?>%"></div>
                                    </div>
                                    <span class="text-xs text-gray-600 w-16 text-right"><?= $stat['total_available'] ?>/<?= $stat['total_quantity'] ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Monthly Statistics -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900">Thống kê theo tháng (6 tháng gần nhất)</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <?php foreach ($monthlyStats as $stat): ?>
                            <?php
                            $monthName = date('m/Y', strtotime($stat['month'] . '-01'));
                            $maxBorrows = max(array_column($monthlyStats, 'total_borrows'));
                            $percentage = $maxBorrows > 0 ? ($stat['total_borrows'] / $maxBorrows) * 100 : 0;
                            ?>
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm font-medium text-gray-900"><?= $monthName ?></span>
                                    <span class="text-sm text-gray-600"><?= $stat['total_borrows'] ?> lượt</span>
                                </div>
                                <div class="flex gap-2 items-center">
                                    <div class="flex-1 bg-gray-200 rounded-full h-2">
                                        <div class="bg-indigo-500 h-2 rounded-full transition-all" style="width: <?= $percentage ?>%"></div>
                                    </div>
                                    <div class="flex gap-3 text-xs">
                                        <span class="text-emerald-600">✓ <?= $stat['returned'] ?></span>
                                        <span class="text-orange-600">○ <?= $stat['borrowing'] ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Popular Books -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900">Top 10 sách được mượn nhiều nhất</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <?php foreach ($popularBooks as $index => $book): ?>
                            <div class="flex items-center gap-4">
                                <div class="flex-shrink-0 w-8 h-8 bg-gradient-to-br from-yellow-400 to-orange-500 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-bold"><?= $index + 1 ?></span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($book['title']) ?></p>
                                    <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($book['author'] ?? 'N/A') ?></p>
                                </div>
                                <div class="flex-shrink-0">
                                    <span class="px-2.5 py-1 bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-full">
                                        <?= $book['borrow_count'] ?> lượt
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Active Users -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900">Top 10 người dùng tích cực</h3>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        <?php foreach ($activeUsers as $index => $user): ?>
                            <?php
                            $nameParts = explode(' ', $user['full_name']);
                            $initials = '';
                            if (count($nameParts) >= 2) {
                                $initials = strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[count($nameParts) - 1], 0, 1));
                            } else {
                                $initials = strtoupper(mb_substr($user['full_name'], 0, 2));
                            }
                            ?>
                            <div class="flex items-center gap-4">
                                <div class="flex-shrink-0 w-8 h-8 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-full flex items-center justify-center">
                                    <span class="text-white text-sm font-bold"><?= $index + 1 ?></span>
                                </div>
                                <div class="w-10 h-10 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-full flex items-center justify-center flex-shrink-0">
                                    <span class="text-white text-sm font-semibold"><?= $initials ?></span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($user['full_name']) ?></p>
                                    <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($user['email']) ?></p>
                                </div>
                                <div class="flex-shrink-0">
                                    <span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-full">
                                        <?= $user['total_borrowed'] ?> sách
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Low Stock Books -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900">Sách sắp hết</h3>
                </div>
                <div class="p-6">
                    <?php if (count($lowStockBooks) > 0): ?>
                        <div class="space-y-3">
                            <?php foreach ($lowStockBooks as $book): ?>
                                <div class="flex items-center justify-between p-3 bg-orange-50 rounded-lg">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($book['title']) ?></p>
                                        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($book['category_name'] ?? 'N/A') ?></p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-gray-500"><?= $book['available'] ?>/<?= $book['quantity'] ?></span>
                                        <span class="px-2 py-1 bg-orange-200 text-orange-700 text-xs font-semibold rounded">
                                            Còn <?= $book['available'] ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-gray-500 py-8">Không có sách sắp hết</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Out of Stock Books -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                <div class="p-6 border-b border-gray-100">
                    <h3 class="text-lg font-bold text-gray-900">Sách hết hàng</h3>
                </div>
                <div class="p-6">
                    <?php if (count($outOfStockBooks) > 0): ?>
                        <div class="space-y-3">
                            <?php foreach ($outOfStockBooks as $book): ?>
                                <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($book['title']) ?></p>
                                        <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($book['category_name'] ?? 'N/A') ?></p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-gray-500">0/<?= $book['quantity'] ?></span>
                                        <span class="px-2 py-1 bg-red-200 text-red-700 text-xs font-semibold rounded">
                                            Hết
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-gray-500 py-8">Không có sách hết hàng</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

<?php include 'includes/admin_footer.php'; ?>
