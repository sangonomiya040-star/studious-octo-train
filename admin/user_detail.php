<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($userId <= 0) {
    redirect('users.php');
}

// Lấy thông tin người dùng
$user = fetchOne("SELECT * FROM users WHERE user_id = ?", [$userId]);

if (!$user) {
    setFlashMessage('error', 'Không tìm thấy người dùng!');
    redirect('users.php');
}

// Thống kê người dùng
$stats = [
    'total_borrowed' => fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE user_id = ?", [$userId])['count'],
    'currently_borrowing' => fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE user_id = ? AND status = 'borrowing'", [$userId])['count'],
    'returned' => fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE user_id = ? AND status = 'returned'", [$userId])['count'],
    'overdue' => fetchOne("SELECT COUNT(*) as count FROM borrowing WHERE user_id = ? AND status = 'borrowing' AND due_date < CURDATE()", [$userId])['count'],
];

// Lịch sử mượn sách
$borrowHistory = fetchAll("
    SELECT br.*, b.title, b.author, b.image, c.category_name,
           DATEDIFF(CURDATE(), br.due_date) as overdue_days
    FROM borrowing br
    INNER JOIN books b ON br.book_id = b.book_id
    LEFT JOIN categories c ON b.category_id = c.category_id
    WHERE br.user_id = ?
    ORDER BY br.borrow_date DESC
    LIMIT 50
", [$userId]);

// Sách yêu thích (mượn nhiều nhất)
$favoriteBooks = fetchAll("
    SELECT b.book_id, b.title, b.author, b.image, c.category_name,
           COUNT(br.borrow_id) as borrow_count
    FROM borrowing br
    INNER JOIN books b ON br.book_id = b.book_id
    LEFT JOIN categories c ON b.category_id = c.category_id
    WHERE br.user_id = ?
    GROUP BY b.book_id
    ORDER BY borrow_count DESC
    LIMIT 5
", [$userId]);

$pageTitle = "Chi Tiết Người Dùng";
$currentPage = "users";
include 'includes/admin_header.php';

// Generate initials for avatar
$nameParts = explode(' ', $user['full_name']);
$initials = '';
if (count($nameParts) >= 2) {
    $initials = strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[count($nameParts) - 1], 0, 1));
} else {
    $initials = strtoupper(mb_substr($user['full_name'], 0, 2));
}
?>

        <!-- Page Header -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold text-gray-900">Chi Tiết Người Dùng</h2>
                    <p class="text-gray-600 mt-1">Xem thông tin chi tiết và lịch sử hoạt động</p>
                </div>
                <a href="users.php" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium">
                    ← Quay lại
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-8">
            <!-- User Info Card -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <div class="text-center mb-6">
                        <div class="w-24 h-24 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-full flex items-center justify-center mx-auto mb-4">
                            <span class="text-white text-3xl font-bold"><?= $initials ?></span>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($user['full_name']) ?></h3>
                        <p class="text-sm text-gray-600">@<?= htmlspecialchars($user['username']) ?></p>
                    </div>

                    <div class="space-y-4 mb-6">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Email</p>
                                <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($user['email']) ?></p>
                            </div>
                        </div>

                        <?php if ($user['phone']): ?>
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Số điện thoại</p>
                                <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($user['phone']) ?></p>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Vai trò</p>
                                <span class="px-2.5 py-1 <?= $user['role'] === 'admin' ? 'bg-purple-50 text-purple-700' : 'bg-gray-100 text-gray-700' ?> text-xs font-semibold rounded">
                                    <?= $user['role'] === 'admin' ? 'Admin' : 'Thành viên' ?>
                                </span>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Trạng thái</p>
                                <span class="px-2.5 py-1 <?php
                                    echo $user['status'] === 'active' ? 'bg-emerald-50 text-emerald-700' :
                                         ($user['status'] === 'inactive' ? 'bg-gray-100 text-gray-700' : 'bg-red-50 text-red-700');
                                ?> text-xs font-semibold rounded">
                                    <?php
                                    echo $user['status'] === 'active' ? 'Hoạt động' :
                                         ($user['status'] === 'inactive' ? 'Tạm ngưng' : 'Bị khóa');
                                    ?>
                                </span>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-gray-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Ngày tham gia</p>
                                <p class="text-sm font-medium text-gray-900"><?= date('d/m/Y', strtotime($user['created_at'])) ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-gray-200">
                        <h4 class="text-sm font-semibold text-gray-900 mb-3">Sách yêu thích</h4>
                        <?php if (count($favoriteBooks) > 0): ?>
                            <div class="space-y-3">
                                <?php foreach ($favoriteBooks as $book): ?>
                                    <div class="flex items-center gap-3 p-2 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                                        <div class="w-10 h-14 rounded overflow-hidden flex-shrink-0 bg-gray-200">
                                            <?php if ($book['image']): ?>
                                                <?php
                                                $imageSrc = (strpos($book['image'], 'http://') === 0 || strpos($book['image'], 'https://') === 0)
                                                    ? $book['image']
                                                    : '../uploads/' . $book['image'];
                                                ?>
                                                <img src="<?= htmlspecialchars($imageSrc) ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <div class="w-full h-full flex items-center justify-center text-2xl">📚</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-medium text-gray-900 truncate"><?= htmlspecialchars($book['title']) ?></p>
                                            <p class="text-xs text-gray-500 truncate"><?= $book['borrow_count'] ?> lần</p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-sm text-gray-500 text-center py-4">Chưa có dữ liệu</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Stats and History -->
            <div class="lg:col-span-2 space-y-8">
                <!-- Stats Cards -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                        <div class="text-center">
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </div>
                            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['total_borrowed']) ?></p>
                            <p class="text-xs text-gray-600 mt-1">Tổng mượn</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                        <div class="text-center">
                            <div class="w-12 h-12 bg-gradient-to-br from-orange-500 to-amber-600 rounded-lg flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                            </div>
                            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['currently_borrowing']) ?></p>
                            <p class="text-xs text-gray-600 mt-1">Đang mượn</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                        <div class="text-center">
                            <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-600 rounded-lg flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['returned']) ?></p>
                            <p class="text-xs text-gray-600 mt-1">Đã trả</p>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                        <div class="text-center">
                            <div class="w-12 h-12 bg-gradient-to-br from-red-500 to-pink-600 rounded-lg flex items-center justify-center mx-auto mb-3">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <p class="text-2xl font-bold text-gray-900"><?= number_format($stats['overdue']) ?></p>
                            <p class="text-xs text-gray-600 mt-1">Quá hạn</p>
                        </div>
                    </div>
                </div>

                <!-- Borrow History -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                    <div class="p-6 border-b border-gray-100">
                        <h3 class="text-lg font-bold text-gray-900">Lịch sử mượn sách</h3>
                    </div>
                    <div class="p-6">
                        <?php if (count($borrowHistory) > 0): ?>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead>
                                        <tr class="border-b border-gray-200">
                                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Sách</th>
                                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Ngày mượn</th>
                                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Hạn trả</th>
                                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Ngày trả</th>
                                            <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Trạng thái</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php foreach ($borrowHistory as $borrow): ?>
                                            <?php
                                            $isOverdue = $borrow['status'] === 'borrowing' && $borrow['overdue_days'] > 0;
                                            $statusClass = '';
                                            $statusText = '';

                                            if ($borrow['status'] === 'returned') {
                                                $statusClass = 'bg-emerald-50 text-emerald-700';
                                                $statusText = 'Đã trả';
                                            } elseif ($isOverdue) {
                                                $statusClass = 'bg-red-50 text-red-700';
                                                $statusText = 'Quá hạn ' . abs($borrow['overdue_days']) . ' ngày';
                                            } else {
                                                $statusClass = 'bg-orange-50 text-orange-700';
                                                $statusText = 'Đang mượn';
                                            }
                                            ?>
                                            <tr class="hover:bg-gray-50 transition">
                                                <td class="py-4 px-4">
                                                    <div class="flex items-center gap-3">
                                                        <div class="w-10 h-14 rounded overflow-hidden flex-shrink-0 bg-gray-200">
                                                            <?php if ($borrow['image']): ?>
                                                                <?php
                                                                $imageSrc = (strpos($borrow['image'], 'http://') === 0 || strpos($borrow['image'], 'https://') === 0)
                                                                    ? $borrow['image']
                                                                    : '../uploads/' . $borrow['image'];
                                                                ?>
                                                                <img src="<?= htmlspecialchars($imageSrc) ?>" class="w-full h-full object-cover">
                                                            <?php else: ?>
                                                                <div class="w-full h-full flex items-center justify-center text-2xl">📚</div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div>
                                                            <p class="text-sm font-medium text-gray-900"><?= htmlspecialchars($borrow['title']) ?></p>
                                                            <p class="text-xs text-gray-500"><?= htmlspecialchars($borrow['author'] ?? 'N/A') ?></p>
                                                        </div>
                                                    </div>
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
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12">
                                <div class="text-6xl mb-4">📭</div>
                                <h3 class="text-xl font-bold text-gray-800 mb-2">Chưa có lịch sử</h3>
                                <p class="text-gray-600">Người dùng này chưa mượn sách nào</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

<?php include 'includes/admin_footer.php'; ?>
