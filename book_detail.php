<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Lấy ID sách
$bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$bookId) {
    redirect('books.php');
}

// Lấy thông tin sách
$book = fetchOne("
    SELECT b.*, c.category_name
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.category_id
    WHERE b.book_id = ?
", [$bookId]);

if (!$book) {
    redirect('books.php');
}

// Kiểm tra xem người dùng đã mượn sách này chưa
$hasBorrowed = false;
$borrowStatus = null;
if (isLoggedIn()) {
    $userId = $_SESSION['user_id'];
    $borrowing = fetchOne("
        SELECT * FROM borrowing
        WHERE user_id = ? AND book_id = ? AND status IN ('pending', 'borrowing')
    ", [$userId, $bookId]);
    if ($borrowing) {
        $hasBorrowed = true;
        $borrowStatus = $borrowing['status'];
    }
}

// Lấy sách liên quan (cùng danh mục)
$relatedBooks = fetchAll("
    SELECT b.*, c.category_name
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.category_id
    WHERE b.category_id = ? AND b.book_id != ?
    ORDER BY RAND()
    LIMIT 3
", [$book['category_id'], $bookId]);

$pageTitle = $book['title'];
include 'includes/header.php';
?>

<style>
    .smooth-shadow {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    }
    .smooth-shadow:hover {
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.04);
    }
    .line-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>

<!-- Main Content -->
<main class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-sm mb-6">
            <a href="index.php" class="text-gray-600 hover:text-indigo-600">Trang chủ</a>
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <a href="books.php" class="text-gray-600 hover:text-indigo-600">Danh sách sách</a>
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
            </svg>
            <span class="text-gray-900 font-medium">Chi tiết sách</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column - Book Info -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Book Header -->
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <div class="flex flex-col md:flex-row gap-6">
                        <!-- Book Cover -->
                        <div class="w-full md:w-64 flex-shrink-0">
                            <div class="aspect-[2/3] rounded-xl overflow-hidden shadow-lg">
                                <?php if ($book['image']): ?>
                                    <?php
                                    // Kiểm tra xem image có phải URL hay đường dẫn local
                                    $imageSrc = (strpos($book['image'], 'http://') === 0 || strpos($book['image'], 'https://') === 0)
                                        ? $book['image']
                                        : 'uploads/' . $book['image'];
                                    ?>
                                    <img src="<?= htmlspecialchars($imageSrc) ?>"
                                         alt="<?= htmlspecialchars($book['title']) ?>"
                                         class="w-full h-full object-cover"
                                         onerror="this.src='https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=400&h=600&fit=crop'">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-6xl bg-gradient-to-br from-indigo-100 to-purple-100">
                                        📚
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Book Details -->
                        <div class="flex-1 space-y-4">
                            <div>
                                <div class="flex items-start justify-between mb-2">
                                    <h1 class="text-3xl font-bold text-gray-900"><?= htmlspecialchars($book['title']) ?></h1>
                                    <?php if (strtotime($book['created_at']) > strtotime('-7 days')): ?>
                                    <span class="px-3 py-1 bg-blue-500 text-white text-xs font-bold rounded">MỚI</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-lg text-gray-600"><?= htmlspecialchars($book['author'] ?? 'Không rõ tác giả') ?></p>
                            </div>

                            <!-- Info Grid -->
                            <div class="grid grid-cols-2 gap-4 py-4 border-y border-gray-200">
                                <div>
                                    <p class="text-sm text-gray-600">Danh mục</p>
                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars($book['category_name'] ?? 'Chưa phân loại') ?></p>
                                </div>
                                <?php if ($book['publisher']): ?>
                                <div>
                                    <p class="text-sm text-gray-600">Nhà xuất bản</p>
                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars($book['publisher']) ?></p>
                                </div>
                                <?php endif; ?>
                                <?php if ($book['publish_year']): ?>
                                <div>
                                    <p class="text-sm text-gray-600">Năm xuất bản</p>
                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars($book['publish_year']) ?></p>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <p class="text-sm text-gray-600">Số lượng</p>
                                    <p class="font-semibold text-gray-900"><?= $book['quantity'] ?> cuốn</p>
                                </div>
                                <?php if ($book['isbn']): ?>
                                <div>
                                    <p class="text-sm text-gray-600">ISBN</p>
                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars($book['isbn']) ?></p>
                                </div>
                                <?php endif; ?>
                            </div>

                            <!-- Availability -->
                            <div class="flex items-center gap-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 <?= $book['available'] > 0 ? 'bg-emerald-500' : 'bg-red-500' ?> rounded-full"></div>
                                    <span class="font-semibold <?= $book['available'] > 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                                        <?= $book['available'] > 0 ? 'Còn ' . $book['available'] . ' bản' : 'Hết sách' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <?php if ($book['description']): ?>
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-4">Mô tả sách</h2>
                    <div class="prose prose-sm max-w-none text-gray-700 leading-relaxed">
                        <?= nl2br(htmlspecialchars($book['description'])) ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Reviews Section -->
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <h2 class="text-xl font-bold text-gray-900 mb-6">Đánh giá từ độc giả</h2>

                    <div class="space-y-6">
                        <!-- Sample Review 1 -->
                        <div class="border-b border-gray-200 pb-6 last:border-0 last:pb-0">
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 bg-gradient-to-br from-indigo-600 to-purple-600 rounded-full flex items-center justify-center flex-shrink-0">
                                    <span class="text-white text-sm font-semibold">NV</span>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <div>
                                            <h4 class="font-semibold text-gray-900">Nguyễn Văn A</h4>
                                            <p class="text-sm text-gray-600"><?= date('d/m/Y') ?></p>
                                        </div>
                                        <div class="flex items-center">
                                            <?php for ($i = 0; $i < 5; $i++): ?>
                                            <svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="text-gray-700 text-sm leading-relaxed">
                                        Cuốn sách rất chi tiết và dễ hiểu, phù hợp cho người mới bắt đầu. Các ví dụ thực tế giúp mình áp dụng ngay vào dự án. Rất recommend!
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Sample Review 2 -->
                        <div class="border-b border-gray-200 pb-6 last:border-0 last:pb-0">
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 bg-gradient-to-br from-emerald-600 to-teal-600 rounded-full flex items-center justify-center flex-shrink-0">
                                    <span class="text-white text-sm font-semibold">LT</span>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <div>
                                            <h4 class="font-semibold text-gray-900">Lê Thị Anh</h4>
                                            <p class="text-sm text-gray-600"><?= date('d/m/Y', strtotime('-3 days')) ?></p>
                                        </div>
                                        <div class="flex items-center">
                                            <?php for ($i = 0; $i < 4; $i++): ?>
                                            <svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                            <?php endfor; ?>
                                            <svg class="w-4 h-4 text-gray-300" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <p class="text-gray-700 text-sm leading-relaxed">
                                        Nội dung tốt nhưng có một số phần hơi cũ, cần cập nhật theo các phiên bản mới hơn. Overall vẫn là cuốn sách đáng đọc.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Sample Review 3 -->
                        <div class="border-b border-gray-200 pb-6 last:border-0 last:pb-0">
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 bg-gradient-to-br from-orange-600 to-red-600 rounded-full flex items-center justify-center flex-shrink-0">
                                    <span class="text-white text-sm font-semibold">PD</span>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-2">
                                        <div>
                                            <h4 class="font-semibold text-gray-900">Phạm Đức Minh</h4>
                                            <p class="text-sm text-gray-600"><?= date('d/m/Y', strtotime('-7 days')) ?></p>
                                        </div>
                                        <div class="flex items-center">
                                            <?php for ($i = 0; $i < 5; $i++): ?>
                                            <svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="text-gray-700 text-sm leading-relaxed">
                                        Tuyệt vời! Là giáo trình chính trong môn học của mình. Giảng viên giới thiệu và rất hữu ích. Code mẫu chạy tốt, giải thích rõ ràng.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button class="mt-6 text-indigo-600 font-semibold hover:text-indigo-700 text-sm">
                        Xem tất cả đánh giá →
                    </button>
                </div>
            </div>

            <!-- Right Column - Actions -->
            <div class="space-y-6">
                <!-- Borrow Card -->
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between pb-4 border-b border-gray-200">
                            <span class="text-gray-600">Tình trạng</span>
                            <span class="px-3 py-1 <?= $book['available'] > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' ?> font-semibold rounded-full text-sm">
                                <?= $book['available'] > 0 ? 'Còn ' . $book['available'] . ' bản' : 'Hết sách' ?>
                            </span>
                        </div>

                        <div class="space-y-3">
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">Thời gian mượn</span>
                                <span class="font-semibold text-gray-900">14 ngày</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">Số lần gia hạn</span>
                                <span class="font-semibold text-gray-900">Tối đa 2 lần</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="text-gray-600">Phạt trả trễ</span>
                                <span class="font-semibold text-gray-900">5.000đ/ngày</span>
                            </div>
                        </div>

                        <?php if (!isLoggedIn()): ?>
                            <a href="login.php" class="block w-full py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-center font-semibold rounded-lg hover:shadow-lg transition">
                                Đăng nhập để mượn sách
                            </a>
                        <?php elseif ($hasBorrowed): ?>
                            <?php if ($borrowStatus === 'pending'): ?>
                                <div class="w-full py-3 bg-blue-100 text-blue-800 text-center font-semibold rounded-lg">
                                    Đang chờ lấy sách
                                </div>
                            <?php else: ?>
                                <div class="w-full py-3 bg-yellow-100 text-yellow-800 text-center font-semibold rounded-lg">
                                    Bạn đang mượn sách này
                                </div>
                            <?php endif; ?>
                        <?php elseif ($book['available'] <= 0): ?>
                            <button disabled class="w-full py-3 bg-gray-300 text-gray-500 font-semibold rounded-lg cursor-not-allowed">
                                Hết sách
                            </button>
                        <?php else: ?>
                            <button id="borrow-btn" class="w-full py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold rounded-lg hover:shadow-lg transition">
                                Mượn sách
                            </button>
                        <?php endif; ?>

                        <div class="pt-4 border-t border-gray-200">
                            <p class="text-xs text-gray-600 text-center">
                                Bạn có thể mượn tối đa 5 cuốn sách cùng lúc
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Related Books -->
                <?php if (count($relatedBooks) > 0): ?>
                <div class="bg-white rounded-xl smooth-shadow p-6">
                    <h3 class="font-bold text-gray-900 mb-4">Sách liên quan</h3>
                    <div class="space-y-4">
                        <?php foreach ($relatedBooks as $relatedBook): ?>
                        <a href="book_detail.php?id=<?= $relatedBook['book_id'] ?>" class="flex gap-3 hover:bg-gray-50 p-2 rounded-lg transition">
                            <div class="w-16 h-24 rounded overflow-hidden flex-shrink-0 bg-gray-200">
                                <?php if ($relatedBook['image']): ?>
                                    <?php
                                    $relatedImageSrc = (strpos($relatedBook['image'], 'http://') === 0 || strpos($relatedBook['image'], 'https://') === 0)
                                        ? $relatedBook['image']
                                        : 'uploads/' . $relatedBook['image'];
                                    ?>
                                    <img src="<?= htmlspecialchars($relatedImageSrc) ?>"
                                         alt="<?= htmlspecialchars($relatedBook['title']) ?>"
                                         class="w-full h-full object-cover"
                                         onerror="this.src='https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=100&h=150&fit=crop'">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-3xl">📚</div>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="font-semibold text-sm text-gray-900 line-clamp-2 mb-1"><?= htmlspecialchars($relatedBook['title']) ?></h4>
                                <p class="text-xs text-gray-600 mb-1"><?= htmlspecialchars($relatedBook['author'] ?? 'Không rõ tác giả') ?></p>
                                <span class="text-xs <?= $relatedBook['available'] > 0 ? 'text-emerald-600' : 'text-red-600' ?> font-medium">
                                    <?= $relatedBook['available'] > 0 ? 'Còn ' . $relatedBook['available'] : 'Hết sách' ?>
                                </span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Modal Mượn Sách -->
<div id="borrow-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 transform transition-all">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-gradient-to-br from-indigo-100 to-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <h3 class="text-xl font-bold text-gray-900 mb-2">Xác nhận mượn sách</h3>
            <p class="text-gray-600 text-sm">Bạn có chắc chắn muốn mượn cuốn sách này?</p>
        </div>

        <div class="bg-gray-50 rounded-xl p-4 mb-6">
            <div class="flex gap-4">
                <div class="w-16 h-24 rounded overflow-hidden bg-gray-200 flex-shrink-0">
                    <?php if ($book['image']): ?>
                        <img src="<?= htmlspecialchars($imageSrc) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-3xl">📚</div>
                    <?php endif; ?>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 mb-1"><?= htmlspecialchars($book['title']) ?></h4>
                    <p class="text-sm text-gray-600 mb-2"><?= htmlspecialchars($book['author'] ?? 'Không rõ tác giả') ?></p>
                    <p class="text-xs text-gray-500">Hạn trả: <span class="font-medium text-gray-900"><?= date('d/m/Y', strtotime('+14 days')) ?></span></p>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <button id="cancel-borrow" class="flex-1 px-4 py-3 border-2 border-gray-300 text-gray-700 font-semibold rounded-lg hover:bg-gray-50 transition">
                Hủy
            </button>
            <form action="user/borrow_book.php" method="POST" class="flex-1">
                <input type="hidden" name="book_id" value="<?= $book['book_id'] ?>">
                <button type="submit" class="w-full px-4 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold rounded-lg hover:shadow-lg transition">
                    Xác nhận
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Borrow book functionality
    const borrowBtn = document.getElementById('borrow-btn');
    const borrowModal = document.getElementById('borrow-modal');
    const cancelBorrow = document.getElementById('cancel-borrow');

    if (borrowBtn) {
        borrowBtn.addEventListener('click', () => {
            borrowModal.classList.remove('hidden');
        });
    }

    if (cancelBorrow) {
        cancelBorrow.addEventListener('click', () => {
            borrowModal.classList.add('hidden');
        });
    }

    if (borrowModal) {
        borrowModal.addEventListener('click', (e) => {
            if (e.target === borrowModal) {
                borrowModal.classList.add('hidden');
            }
        });
    }
</script>

<?php include 'includes/footer.php'; ?>
