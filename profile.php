<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Ngăn cache để luôn load dữ liệu mới
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Kiểm tra đăng nhập
requireLogin();

// Lấy thông tin user đầy đủ từ database
$currentUserId = $_SESSION['user_id'];
$conn = getConnection();

// Query cụ thể từng column để đảm bảo lấy được phone và address
$sql = "SELECT user_id, username, password, full_name, email, phone, address, role, status, created_at, updated_at FROM users WHERE user_id = " . (int)$currentUserId;
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database error");
}

$userProfile = mysqli_fetch_assoc($result);

if (!$userProfile) {
    // User không tồn tại, logout
    session_destroy();
    redirect('login.php');
}

// Xử lý cập nhật thông tin cá nhân
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullName = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    // Validate
    if (empty($fullName)) {
        setFlashMessage('error', 'Họ tên không được để trống');
    } elseif (empty($email)) {
        setFlashMessage('error', 'Email không được để trống');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        setFlashMessage('error', 'Email không hợp lệ');
    } else {
        // Kiểm tra email đã tồn tại chưa (trừ email của user hiện tại)
        $checkEmail = fetchOne("SELECT user_id FROM users WHERE email = ? AND user_id != ?", [$email, $userProfile['user_id']]);
        if ($checkEmail) {
            setFlashMessage('error', 'Email đã được sử dụng bởi tài khoản khác');
        } else {
            // Cập nhật thông tin
            $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, updated_at = NOW() WHERE user_id = ?";
            $conn = getConnection();
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ssssi', $fullName, $email, $phone, $address, $userProfile['user_id']);

            if ($stmt->execute()) {
                // Cập nhật session
                $_SESSION['full_name'] = $fullName;
                $_SESSION['email'] = $email;

                $stmt->close();

                // Redirect để tránh resubmit và hiển thị thông báo
                setFlashMessage('success', 'Cập nhật thông tin thành công!');
                header('Location: profile.php');
                exit();
            } else {
                setFlashMessage('error', 'Có lỗi xảy ra, vui lòng thử lại');
            }
            $stmt->close();
        }
    }
}

// Xử lý đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    // Validate
    if (empty($currentPassword)) {
        setFlashMessage('error', 'Vui lòng nhập mật khẩu hiện tại');
    } elseif (empty($newPassword)) {
        setFlashMessage('error', 'Vui lòng nhập mật khẩu mới');
    } elseif (strlen($newPassword) < 6) {
        setFlashMessage('error', 'Mật khẩu mới phải có ít nhất 6 ký tự');
    } elseif ($newPassword !== $confirmPassword) {
        setFlashMessage('error', 'Mật khẩu xác nhận không khớp');
    } elseif (!password_verify($currentPassword, $userProfile['password'])) {
        setFlashMessage('error', 'Mật khẩu hiện tại không đúng');
    } else {
        // Cập nhật mật khẩu
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE user_id = ?";
        $conn = getConnection();
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $hashedPassword, $userProfile['user_id']);

        if ($stmt->execute()) {
            $stmt->close();

            // Redirect để tránh resubmit và hiển thị thông báo
            setFlashMessage('success', 'Đổi mật khẩu thành công!');
            header('Location: profile.php');
            exit();
        } else {
            setFlashMessage('error', 'Có lỗi xảy ra, vui lòng thử lại');
        }
        $stmt->close();
    }
}

// Lấy thống kê hoạt động
$stats = [
    'total_borrowed' => countRows('borrowing', 'WHERE user_id = ?', [$userProfile['user_id']]),
    'currently_borrowing' => countRows('borrowing', 'WHERE user_id = ? AND status = ?', [$userProfile['user_id'], 'borrowing']),
    'returned' => countRows('borrowing', 'WHERE user_id = ? AND status = ?', [$userProfile['user_id'], 'returned']),
    'overdue' => countRows('borrowing', 'WHERE user_id = ? AND status = ?', [$userProfile['user_id'], 'overdue'])
];

// Lấy lịch sử mượn sách gần đây
$recentBorrows = fetchAll("
    SELECT b.*, bk.title, bk.author, bk.image
    FROM borrowing b
    JOIN books bk ON b.book_id = bk.book_id
    WHERE b.user_id = ?
    ORDER BY b.borrow_date DESC
    LIMIT 5
", [$userProfile['user_id']]);

$pageTitle = "Thông tin cá nhân";
include 'includes/header.php';
?>

<style>
    .smooth-shadow {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    }
</style>

<!-- Main Content -->
<main class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Thông tin cá nhân</h1>
            <p class="text-gray-600">Quản lý thông tin tài khoản và bảo mật</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Sidebar - User Info & Stats -->
            <div class="lg:col-span-1 space-y-6">
                <!-- User Card -->
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <div class="flex flex-col items-center text-center">
                        <div class="w-24 h-24 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-3xl font-bold mb-4 shadow-lg">
                            <?= strtoupper(substr($userProfile['full_name'], 0, 2)) ?>
                        </div>
                        <h2 class="text-xl font-bold text-gray-900 mb-1"><?= clean($userProfile['full_name']) ?></h2>
                        <p class="text-sm text-gray-500 mb-2"><?= clean($userProfile['email']) ?></p>
                        <?php if (isAdmin()): ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-gradient-to-r from-amber-500 to-orange-500 text-white text-xs font-bold rounded-full">
                            🔑 Quản trị viên
                        </span>
                        <?php else: ?>
                        <span class="inline-flex items-center gap-1 px-3 py-1 bg-gradient-to-r from-indigo-500 to-purple-600 text-white text-xs font-bold rounded-full">
                            👤 Thành viên
                        </span>
                        <?php endif; ?>
                        <div class="mt-4 pt-4 border-t border-gray-100 w-full text-left">
                            <p class="text-xs text-gray-500 mb-1">Ngày tham gia</p>
                            <p class="text-sm font-semibold text-gray-900"><?= date('d/m/Y', strtotime($userProfile['created_at'] ?? date('Y-m-d H:i:s'))) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl p-4 text-white smooth-shadow">
                        <p class="text-2xl font-bold mb-1"><?= $stats['total_borrowed'] ?></p>
                        <p class="text-xs opacity-90">Tổng số lượt mượn</p>
                    </div>
                    <div class="bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl p-4 text-white smooth-shadow">
                        <p class="text-2xl font-bold mb-1"><?= $stats['currently_borrowing'] ?></p>
                        <p class="text-xs opacity-90">Đang mượn</p>
                    </div>
                    <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-4 text-white smooth-shadow">
                        <p class="text-2xl font-bold mb-1"><?= $stats['returned'] ?></p>
                        <p class="text-xs opacity-90">Đã trả</p>
                    </div>
                    <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl p-4 text-white smooth-shadow">
                        <p class="text-2xl font-bold mb-1"><?= $stats['overdue'] ?></p>
                        <p class="text-xs opacity-90">Quá hạn</p>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <h3 class="text-lg font-bold text-gray-900 mb-4">Hoạt động gần đây</h3>
                    <?php if (count($recentBorrows) > 0): ?>
                    <div class="space-y-3">
                        <?php foreach ($recentBorrows as $borrow): ?>
                        <div class="flex gap-3 p-2 hover:bg-gray-50 rounded-lg transition">
                            <?php
                            // Kiểm tra xem image có phải URL hay đường dẫn local
                            $imageSrc = 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=100&h=150&fit=crop';
                            if ($borrow['image']) {
                                if (strpos($borrow['image'], 'http://') === 0 || strpos($borrow['image'], 'https://') === 0) {
                                    $imageSrc = $borrow['image'];
                                } else {
                                    $imageSrc = 'uploads/' . $borrow['image'];
                                }
                            }
                            ?>
                            <img src="<?= htmlspecialchars($imageSrc) ?>"
                                 alt="<?= clean($borrow['title']) ?>"
                                 class="w-12 h-16 object-cover rounded"
                                 onerror="this.src='https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=100&h=150&fit=crop'">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-gray-900 truncate"><?= clean($borrow['title']) ?></p>
                                <p class="text-xs text-gray-500 truncate"><?= clean($borrow['author']) ?></p>
                                <span class="inline-block mt-1 px-2 py-0.5 text-xs font-medium rounded-full
                                    <?php if ($borrow['status'] === 'borrowing'): ?>
                                        bg-blue-100 text-blue-700
                                    <?php elseif ($borrow['status'] === 'returned'): ?>
                                        bg-emerald-100 text-emerald-700
                                    <?php else: ?>
                                        bg-red-100 text-red-700
                                    <?php endif; ?>">
                                    <?php
                                    if ($borrow['status'] === 'borrowing') {
                                        echo 'Đang mượn';
                                    } elseif ($borrow['status'] === 'returned') {
                                        echo 'Đã trả';
                                    } else {
                                        echo 'Quá hạn';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-sm text-gray-500 text-center py-4">Chưa có hoạt động nào</p>
                    <?php endif; ?>
                    <a href="my_books.php" class="block mt-4 text-center text-sm font-medium text-indigo-600 hover:text-indigo-700">
                        Xem tất cả →
                    </a>
                </div>
            </div>

            <!-- Right Content - Forms -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Update Profile Form -->
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        Thông tin cá nhân
                    </h3>
                    <form method="POST" class="space-y-4" autocomplete="off">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Họ và tên *</label>
                                <input type="text" name="full_name" value="<?= htmlspecialchars($userProfile['full_name'], ENT_QUOTES, 'UTF-8') ?>" required
                                       autocomplete="off"
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Email *</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($userProfile['email'], ENT_QUOTES, 'UTF-8') ?>" required
                                       autocomplete="off"
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Số điện thoại</label>
                                <input type="tel" name="phone" value="<?= htmlspecialchars($userProfile['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required
                                       autocomplete="off"
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Địa chỉ</label>
                                <input type="text" name="address" value="<?= htmlspecialchars($userProfile['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required
                                       autocomplete="off"
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                        </div>
                        <div class="flex justify-end pt-4">
                            <button type="submit" name="update_profile"
                                    class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold rounded-lg hover:shadow-lg transition">
                                Cập nhật thông tin
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Change Password Form -->
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        Đổi mật khẩu
                    </h3>
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Mật khẩu hiện tại *</label>
                            <input type="password" name="current_password" required
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Mật khẩu mới *</label>
                                <input type="password" name="new_password" required minlength="6"
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <p class="text-xs text-gray-500 mt-1">Tối thiểu 6 ký tự</p>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">Xác nhận mật khẩu mới *</label>
                                <input type="password" name="confirm_password" required minlength="6"
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            </div>
                        </div>
                        <div class="flex justify-end pt-4">
                            <button type="submit" name="change_password"
                                    class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold rounded-lg hover:shadow-lg transition">
                                Đổi mật khẩu
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Account Info -->
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <h3 class="text-xl font-bold text-gray-900 mb-6 flex items-center gap-2">
                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Thông tin tài khoản
                    </h3>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center py-3 border-b border-gray-100">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">ID tài khoản</p>
                                <p class="text-sm text-gray-500">Mã định danh duy nhất</p>
                            </div>
                            <span class="text-sm font-mono text-gray-700">#<?= str_pad($userProfile['user_id'], 6, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <div class="flex justify-between items-center py-3 border-b border-gray-100">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">Loại tài khoản</p>
                                <p class="text-sm text-gray-500">Vai trò trong hệ thống</p>
                            </div>
                            <span class="text-sm font-semibold <?= isAdmin() ? 'text-amber-600' : 'text-indigo-600' ?>">
                                <?= isAdmin() ? 'Quản trị viên' : 'Thành viên' ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-3">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">Ngày tham gia</p>
                                <p class="text-sm text-gray-500">Thành viên từ</p>
                            </div>
                            <span class="text-sm text-gray-700"><?= date('d/m/Y H:i', strtotime($userProfile['created_at'] ?? date('Y-m-d H:i:s'))) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>