<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

requireLogin();

$userId = $_SESSION['user_id'];

// Lấy thông tin settings từ database
$settingsData = fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('contact_address', 'opening_hours', 'contact_phone', 'contact_email')");
$settings = [];
foreach ($settingsData as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}

// Lấy danh sách sách đang mượn (bao gồm pending và borrowing)
$borrowingSql = "SELECT br.*, b.title, b.author, b.image,
                DATEDIFF(CURDATE(), br.borrow_date) as days_passed,
                DATEDIFF(br.due_date, CURDATE()) as days_remaining,
                DATEDIFF(br.due_date, br.borrow_date) as total_days
         FROM borrowing br
         INNER JOIN books b ON br.book_id = b.book_id
         WHERE br.user_id = ? AND br.status IN ('pending', 'borrowing')
         ORDER BY br.status DESC, br.due_date ASC";

$stmt = getConnection()->prepare($borrowingSql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$borrowingBooks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Lấy lịch sử
$historySql = "SELECT br.*, b.title, b.author
         FROM borrowing br
         INNER JOIN books b ON br.book_id = b.book_id
         WHERE br.user_id = ? AND br.status IN ('returned', 'overdue')
         ORDER BY br.return_date DESC
         LIMIT 20";

$stmt = getConnection()->prepare($historySql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$historyBooks = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Sách Của Tôi";
include 'includes/header.php';
?>

<style>
    .smooth-shadow {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    }
    .smooth-shadow:hover {
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }
</style>

<!-- Main Content -->
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Title -->
    <div class="mb-8">
        <h2 class="text-3xl font-bold text-gray-900 mb-2">Sách của tôi</h2>
        <p class="text-gray-600">Quản lý sách đang mượn và lịch sử mượn trả</p>
    </div>

    <!-- Tabs -->
    <div class="mb-6">
        <div class="border-b border-gray-200">
            <nav class="flex gap-8">
                <button id="tab-borrowing" class="pb-4 px-1 border-b-2 border-indigo-600 text-indigo-600 font-medium text-sm">
                    Đang mượn (<?= count($borrowingBooks) ?>)
                </button>
                <button id="tab-history" class="pb-4 px-1 border-b-2 border-transparent text-gray-600 hover:text-gray-900 hover:border-gray-300 font-medium text-sm transition">
                    Lịch sử (<?= count($historyBooks) ?>)
                </button>
            </nav>
        </div>
    </div>

    <!-- Borrowing Books Section -->
    <div id="borrowing-section" class="space-y-4">
        <?php if (count($borrowingBooks) > 0): ?>
            <?php foreach ($borrowingBooks as $item): ?>
                <?php
                $daysRemaining = $item['days_remaining'];
                $totalDays = $item['total_days'];
                $daysPassed = $item['days_passed'];
                $percentage = ($daysPassed / $totalDays) * 100;

                // Kiểm tra trạng thái
                $isPending = $item['status'] === 'pending';

                // Xác định màu sắc dựa trên % thời gian hoặc trạng thái pending
                if ($isPending) {
                    $progressColor = 'bg-blue-500';
                    $textColor = 'text-blue-600';
                    $statusBadge = 'bg-blue-100 text-blue-700';
                    $statusText = 'Chờ lấy sách';
                } elseif ($percentage < 50) {
                    $progressColor = 'bg-emerald-500';
                    $textColor = 'text-emerald-600';
                    $statusBadge = 'bg-emerald-100 text-emerald-700';
                    $statusText = 'Đang mượn';
                } elseif ($percentage < 75) {
                    $progressColor = 'bg-orange-500';
                    $textColor = 'text-orange-600';
                    $statusBadge = 'bg-orange-100 text-orange-700';
                    $statusText = 'Đang mượn';
                } else {
                    $progressColor = 'bg-red-500';
                    $textColor = 'text-red-600';
                    $statusBadge = 'bg-red-100 text-red-700';
                    $statusText = 'Đang mượn - Sắp hết hạn';
                }

                $imageSrc = '';
                if ($item['image']) {
                    $imageSrc = (strpos($item['image'], 'http://') === 0 || strpos($item['image'], 'https://') === 0)
                        ? $item['image']
                        : 'uploads/' . $item['image'];
                }
                ?>

                <div class="bg-white rounded-xl smooth-shadow p-6 hover:shadow-lg transition border border-gray-100">
                    <div class="flex flex-col md:flex-row gap-6">
                        <!-- Book Cover -->
                        <div class="w-32 h-48 flex-shrink-0 rounded-lg overflow-hidden bg-gradient-to-br from-indigo-400 to-purple-600 mx-auto md:mx-0">
                            <?php if ($imageSrc): ?>
                                <img src="<?= htmlspecialchars($imageSrc) ?>"
                                     alt="<?= htmlspecialchars($item['title']) ?>"
                                     class="w-full h-full object-cover"
                                     onerror="this.src='https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=200&h=300&fit=crop'">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-6xl">📚</div>
                            <?php endif; ?>
                        </div>

                        <!-- Book Info -->
                        <div class="flex-1 space-y-3">
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <h3 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($item['title']) ?></h3>
                                    <span class="px-3 py-1 <?= $statusBadge ?> text-xs font-semibold rounded-full">
                                        <?= $statusText ?>
                                    </span>
                                </div>
                                <p class="text-gray-600 text-sm">Tác giả: <?= htmlspecialchars($item['author'] ?? 'Không rõ') ?></p>
                            </div>

                            <?php if ($isPending): ?>
                                <!-- Hiển thị cho trạng thái Chờ lấy sách -->
                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 text-sm">
                                    <div class="flex items-start gap-2">
                                        <svg class="w-5 h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <div class="flex-1">
                                            <p class="font-semibold text-blue-900 mb-1">Vui lòng đến lấy sách</p>
                                            <p class="text-blue-700 mb-2">Bạn đã đặt mượn sách thành công. Hãy đến thư viện để lấy sách.</p>
                                            <button onclick="showAddressModal()" class="text-blue-600 hover:text-blue-800 font-semibold text-xs underline">
                                                📍 Xem địa chỉ và giờ mở cửa
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <!-- Hiển thị cho trạng thái Đang mượn -->
                                <div class="grid grid-cols-2 gap-4 text-sm">
                                    <div>
                                        <span class="text-gray-500">Ngày mượn:</span>
                                        <span class="font-medium text-gray-900 ml-2"><?= date('d/m/Y', strtotime($item['borrow_date'])) ?></span>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Hạn trả:</span>
                                        <span class="font-medium <?= $textColor ?> ml-2"><?= date('d/m/Y', strtotime($item['due_date'])) ?>
                                            <?php if ($daysRemaining >= 0): ?>
                                                (còn <?= $daysRemaining ?> ngày)
                                            <?php else: ?>
                                                (quá hạn <?= abs($daysRemaining) ?> ngày)
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <div class="flex-1 bg-gray-200 rounded-full h-2">
                                        <div class="<?= $progressColor ?> h-2 rounded-full" style="width: <?= min($percentage, 100) ?>%"></div>
                                    </div>
                                    <span class="text-xs text-gray-600"><?= round($percentage) ?>% thời gian</span>
                                </div>
                            <?php endif; ?>

                            <div class="flex flex-wrap gap-3 pt-2">
                                <?php if (!$isPending): ?>
                                    <form action="user/renew_book.php" method="POST" class="inline" onsubmit="return confirm('Xác nhận gia hạn sách này thêm 7 ngày?')">
                                        <input type="hidden" name="borrow_id" value="<?= $item['borrow_id'] ?>">
                                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-lg hover:bg-indigo-700 transition">
                                            Gia hạn
                                        </button>
                                    </form>
                                    <form action="user/return_book.php" method="POST" class="inline" onsubmit="return confirm('Xác nhận trả sách này?')">
                                        <input type="hidden" name="borrow_id" value="<?= $item['borrow_id'] ?>">
                                        <button type="submit" class="px-4 py-2 bg-emerald-600 text-white text-sm font-semibold rounded-lg hover:bg-emerald-700 transition">
                                            Trả sách
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="book_detail.php?id=<?= $item['book_id'] ?>" class="px-4 py-2 border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 transition">
                                    Chi tiết
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="bg-white rounded-xl smooth-shadow p-12 text-center">
                <div class="text-6xl mb-4">📭</div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Chưa có sách đang mượn</h3>
                <p class="text-gray-600 mb-4">Bạn chưa mượn sách nào</p>
                <a href="books.php" class="inline-block px-6 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:shadow-lg transition">
                    Khám phá sách
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- History Section -->
    <div id="history-section" class="hidden">
        <?php if (count($historyBooks) > 0): ?>
            <div class="bg-white rounded-xl smooth-shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Tên sách</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Ngày mượn</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Ngày trả</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Trạng thái</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($historyBooks as $item): ?>
                                <?php
                                $isOverdue = $item['status'] === 'overdue';
                                $statusClass = $isOverdue ? 'bg-red-100 text-red-700' : 'bg-emerald-100 text-emerald-700';
                                $statusText = $isOverdue ? 'Trả trễ' : 'Đã trả';
                                ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900"><?= htmlspecialchars($item['title']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($item['author'] ?? 'Không rõ') ?></div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?= date('d/m/Y', strtotime($item['borrow_date'])) ?></td>
                                    <td class="px-6 py-4 text-sm text-gray-600"><?= date('d/m/Y', strtotime($item['return_date'])) ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-3 py-1 <?= $statusClass ?> text-xs font-semibold rounded-full"><?= $statusText ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="book_detail.php?id=<?= $item['book_id'] ?>" class="text-indigo-600 hover:text-indigo-700 text-sm font-medium">Xem chi tiết</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-xl smooth-shadow p-12 text-center">
                <div class="text-6xl mb-4">📜</div>
                <h3 class="text-2xl font-bold text-gray-800 mb-2">Chưa có lịch sử</h3>
                <p class="text-gray-600">Bạn chưa có lịch sử mượn trả sách nào</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
    // Tab Switching
    const tabBorrowing = document.getElementById('tab-borrowing');
    const tabHistory = document.getElementById('tab-history');
    const borrowingSection = document.getElementById('borrowing-section');
    const historySection = document.getElementById('history-section');

    tabBorrowing.addEventListener('click', () => {
        tabBorrowing.classList.add('border-indigo-600', 'text-indigo-600');
        tabBorrowing.classList.remove('border-transparent', 'text-gray-600');
        tabHistory.classList.remove('border-indigo-600', 'text-indigo-600');
        tabHistory.classList.add('border-transparent', 'text-gray-600');

        borrowingSection.classList.remove('hidden');
        historySection.classList.add('hidden');
    });

    tabHistory.addEventListener('click', () => {
        tabHistory.classList.add('border-indigo-600', 'text-indigo-600');
        tabHistory.classList.remove('border-transparent', 'text-gray-600');
        tabBorrowing.classList.remove('border-indigo-600', 'text-indigo-600');
        tabBorrowing.classList.add('border-transparent', 'text-gray-600');

        historySection.classList.remove('hidden');
        borrowingSection.classList.add('hidden');
    });

    // Modal thông báo địa chỉ lấy sách
    // Function để hiển thị modal khi click nút "Xem địa chỉ"
    window.showAddressModal = function() {
        const modal = document.getElementById('pickup-info-modal');
        if (modal) {
            modal.classList.remove('hidden');
        }
    }

    // Function để đóng modal
    window.closeAddressModal = function() {
        const modal = document.getElementById('pickup-info-modal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    // Setup event listeners sau khi DOM load
    document.addEventListener('DOMContentLoaded', function() {
        const pickupInfoModal = document.getElementById('pickup-info-modal');
        const closePickupModal = document.getElementById('close-pickup-modal');

        // Xử lý click nút "Đã hiểu"
        if (closePickupModal) {
            closePickupModal.addEventListener('click', window.closeAddressModal);
        }

        // Xử lý click bên ngoài modal (overlay)
        if (pickupInfoModal) {
            pickupInfoModal.addEventListener('click', function(e) {
                if (e.target === pickupInfoModal) {
                    window.closeAddressModal();
                }
            });
        }

        // Tự động hiển thị modal sau khi mượn sách thành công
        <?php if (isset($_SESSION['show_pickup_modal']) && $_SESSION['show_pickup_modal']): ?>
            window.showAddressModal();
            <?php
            unset($_SESSION['show_pickup_modal']);
            unset($_SESSION['new_borrow_id']);
            ?>
        <?php endif; ?>
    });
</script>

<!-- Modal Thông Báo Địa Chỉ Lấy Sách -->
<div id="pickup-info-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-8 transform transition-all">
        <div class="text-center mb-6">
            <div class="w-20 h-20 bg-gradient-to-br from-green-100 to-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-10 h-10 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 mb-2">Đặt mượn sách thành công!</h3>
            <p class="text-gray-600 text-sm">Vui lòng đến thư viện để lấy sách trong thời gian mở cửa</p>
        </div>

        <div class="bg-gradient-to-br from-indigo-50 to-purple-50 rounded-xl p-6 mb-6 space-y-4">
            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-indigo-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <div>
                    <p class="font-semibold text-gray-900 mb-1">Địa chỉ thư viện</p>
                    <p class="text-gray-700 text-sm"><?= htmlspecialchars($settings['contact_address'] ?? 'Số 1 Đại Cồ Việt, Hai Bà Trưng, Hà Nội') ?></p>
                </div>
            </div>

            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-indigo-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <p class="font-semibold text-gray-900 mb-1">Giờ mở cửa</p>
                    <div class="text-gray-700 text-sm space-y-1">
                        <?php
                        $opening_hours = $settings['opening_hours'] ?? 'Thứ 2 - Thứ 6: 8:00 - 17:00, Thứ 7: 8:00 - 12:00';
                        // Tách các dòng bằng dấu phẩy hoặc xuống dòng
                        $hours_lines = preg_split('/[,\n]+/', $opening_hours);
                        foreach ($hours_lines as $line):
                            $line = trim($line);
                            if ($line):
                        ?>
                            <p>• <?= htmlspecialchars($line) ?></p>
                        <?php
                            endif;
                        endforeach;
                        ?>
                    </div>
                </div>
            </div>

            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-indigo-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                </svg>
                <div>
                    <p class="font-semibold text-gray-900 mb-1">Liên hệ</p>
                    <p class="text-gray-700 text-sm">Điện thoại: <?= htmlspecialchars($settings['contact_phone'] ?? '024-1234-5678') ?></p>
                    <p class="text-gray-700 text-sm">Email: <?= htmlspecialchars($settings['contact_email'] ?? 'library@example.com') ?></p>
                </div>
            </div>
        </div>

        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
            <div class="flex items-start gap-2">
                <svg class="w-5 h-5 text-yellow-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <p class="text-yellow-800 text-xs">
                    <strong>Lưu ý:</strong> Vui lòng mang theo thẻ sinh viên/CCCD khi đến lấy sách. Sách sẽ được giữ trong 3 ngày, sau đó hệ thống sẽ tự động hủy đơn mượn.
                </p>
            </div>
        </div>

        <button id="close-pickup-modal" class="w-full px-6 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold rounded-lg hover:shadow-lg transition">
            Đã hiểu
        </button>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
