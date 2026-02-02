<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

// Xử lý cập nhật trạng thái người dùng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $userId = (int)$_POST['user_id'];
    $status = $_POST['status'];

    if (query("UPDATE users SET status = ? WHERE user_id = ?", [$status, $userId])) {
        setFlashMessage('success', 'Cập nhật trạng thái thành công!');
    } else {
        setFlashMessage('error', 'Lỗi khi cập nhật trạng thái!');
    }
    redirect('users.php');
}

// Xử lý cập nhật vai trò
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $userId = (int)$_POST['user_id'];
    $role = $_POST['role'];

    if (query("UPDATE users SET role = ? WHERE user_id = ?", [$role, $userId])) {
        setFlashMessage('success', 'Cập nhật vai trò thành công!');
    } else {
        setFlashMessage('error', 'Lỗi khi cập nhật vai trò!');
    }
    redirect('users.php');
}

// Lấy bộ lọc
$role = isset($_GET['role']) ? $_GET['role'] : 'all';
$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Xây dựng query
$where = [];
$params = [];

if ($role !== 'all') {
    $where[] = "role = ?";
    $params[] = $role;
}

if ($status !== 'all') {
    $where[] = "status = ?";
    $params[] = $status;
}

if ($search) {
    $where[] = "(full_name LIKE ? OR email LIKE ? OR username LIKE ?)";
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Đếm tổng số người dùng
$conn = getConnection();
$countSql = "SELECT COUNT(*) as total FROM users $whereClause";
$stmt = $conn->prepare($countSql);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$totalUsers = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Lấy danh sách người dùng
$sql = "SELECT u.*,
        (SELECT COUNT(*) FROM borrowing WHERE user_id = u.user_id) as total_borrowed,
        (SELECT COUNT(*) FROM borrowing WHERE user_id = u.user_id AND status = 'borrowing') as currently_borrowing
        FROM users u
        $whereClause
        ORDER BY u.created_at DESC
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
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalPages = ceil($totalUsers / $perPage);

// Thống kê
$stats = [
    'total' => fetchOne("SELECT COUNT(*) as count FROM users")['count'],
    'admin' => fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")['count'],
    'member' => fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'member'")['count'],
    'active' => fetchOne("SELECT COUNT(*) as count FROM users WHERE status = 'active'")['count'],
    'inactive' => fetchOne("SELECT COUNT(*) as count FROM users WHERE status = 'inactive'")['count'],
    'banned' => fetchOne("SELECT COUNT(*) as count FROM users WHERE status = 'banned'")['count'],
];

// Tính người dùng mới tháng này
$newThisMonth = fetchOne("SELECT COUNT(*) as count FROM users WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")['count'];

$pageTitle = "Quản Lý Người Dùng";
$currentPage = "users";
include 'includes/admin_header.php';
?>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Tổng người dùng</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($stats['total']) ?></h3>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Hoạt động</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($stats['active']) ?></h3>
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
                        <p class="text-sm text-gray-600 mb-1">Bị khóa</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($stats['banned']) ?></h3>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-red-500 to-pink-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm hover:shadow-md transition p-6 border border-gray-100">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600 mb-1">Mới tháng này</p>
                        <h3 class="text-3xl font-bold text-gray-900"><?= number_format($newThisMonth) ?></h3>
                    </div>
                    <div class="w-14 h-14 bg-gradient-to-br from-orange-500 to-amber-600 rounded-xl flex items-center justify-center">
                        <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="p-6 border-b border-gray-100">
                <h3 class="text-lg font-bold text-gray-900">Danh sách người dùng</h3>
            </div>

            <div class="p-6">
                <!-- Search and Filter -->
                <form method="GET" class="flex flex-col sm:flex-row gap-3 mb-6">
                    <div class="flex-1 relative">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                               placeholder="Tìm kiếm người dùng..."
                               class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        <svg class="w-5 h-5 text-gray-400 absolute right-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <select name="role" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        <option value="all" <?= $role === 'all' ? 'selected' : '' ?>>Tất cả vai trò</option>
                        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="member" <?= $role === 'member' ? 'selected' : '' ?>>Thành viên</option>
                    </select>
                    <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                        <option value="banned" <?= $status === 'banned' ? 'selected' : '' ?>>Bị cấm</option>
                    </select>
                    <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition font-medium">
                        Tìm kiếm
                    </button>
                </form>

                <!-- Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Người dùng</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Email</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Vai trò</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Trạng thái</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Mượn sách</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Ngày tham gia</th>
                                <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Hành động</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (count($users) > 0): ?>
                                <?php foreach ($users as $user): ?>
                                    <?php
                                    // Generate initials for avatar
                                    $nameParts = explode(' ', $user['full_name']);
                                    $initials = '';
                                    if (count($nameParts) >= 2) {
                                        $initials = strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr($nameParts[count($nameParts) - 1], 0, 1));
                                    } else {
                                        $initials = strtoupper(mb_substr($user['full_name'], 0, 2));
                                    }

                                    // Avatar colors based on role
                                    $avatarColor = $user['role'] === 'admin' ? 'from-indigo-600 to-purple-600' : 'from-emerald-600 to-teal-600';
                                    if ($user['status'] === 'banned') {
                                        $avatarColor = 'from-gray-400 to-gray-600';
                                    }

                                    // Row opacity for banned users
                                    $rowOpacity = $user['status'] === 'banned' ? 'opacity-60' : '';
                                    ?>
                                    <tr class="hover:bg-gray-50 transition <?= $rowOpacity ?>">
                                        <td class="py-4 px-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-10 h-10 bg-gradient-to-br <?= $avatarColor ?> rounded-full flex items-center justify-center flex-shrink-0">
                                                    <span class="text-white text-sm font-semibold"><?= $initials ?></span>
                                                </div>
                                                <div>
                                                    <div class="font-medium text-gray-900 text-sm"><?= htmlspecialchars($user['full_name']) ?></div>
                                                    <div class="text-xs text-gray-500">@<?= htmlspecialchars($user['username']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-gray-700"><?= htmlspecialchars($user['email']) ?></td>
                                        <td class="py-4 px-4">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                                <input type="hidden" name="update_role" value="1">
                                                <select name="role" onchange="if(confirm('Xác nhận thay đổi vai trò?')) this.form.submit()"
                                                        class="px-2 py-1 text-xs font-semibold rounded border-0 <?= $user['role'] === 'admin' ? 'bg-purple-50 text-purple-700' : 'bg-gray-100 text-gray-700' ?>">
                                                    <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                                    <option value="member" <?= $user['role'] === 'member' ? 'selected' : '' ?>>User</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td class="py-4 px-4">
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                                <input type="hidden" name="update_status" value="1">
                                                <select name="status" onchange="if(confirm('Xác nhận thay đổi trạng thái?')) this.form.submit()"
                                                        class="px-2 py-1 text-xs font-semibold rounded border-0 <?php
                                                            echo $user['status'] === 'active' ? 'bg-emerald-50 text-emerald-700' :
                                                                 ($user['status'] === 'inactive' ? 'bg-gray-100 text-gray-700' : 'bg-red-50 text-red-700');
                                                        ?>">
                                                    <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Hoạt động</option>
                                                    <option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
                                                    <option value="banned" <?= $user['status'] === 'banned' ? 'selected' : '' ?>>Bị khóa</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td class="py-4 px-4 text-center">
                                            <div class="text-sm font-semibold text-indigo-600"><?= $user['currently_borrowing'] ?></div>
                                            <div class="text-xs text-gray-500">/ <?= $user['total_borrowed'] ?> tổng</div>
                                        </td>
                                        <td class="py-4 px-4 text-sm text-gray-700">
                                            <?= date('d/m/Y', strtotime($user['created_at'])) ?>
                                        </td>
                                        <td class="py-4 px-4">
                                            <a href="user_detail.php?id=<?= $user['user_id'] ?>"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition text-sm font-medium">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                                Xem
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <div class="text-gray-400 text-lg">Không tìm thấy người dùng nào</div>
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
                            Hiển thị <?= $offset + 1 ?>-<?= min($offset + $perPage, $totalUsers) ?> của <?= number_format($totalUsers) ?> kết quả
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
