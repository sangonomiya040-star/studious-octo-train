<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Lấy sách nổi bật (12 cuốn mới nhất)
$featuredBooks = fetchAll("
    SELECT b.*, c.category_name
    FROM books b
    LEFT JOIN categories c ON b.category_id = c.category_id
    ORDER BY b.created_at DESC
    LIMIT 12
");

// Lấy thống kê
$stats = [
    'total_books' => fetchOne("SELECT COUNT(*) as total FROM books")['total'] ?? 0,
    'total_users' => fetchOne("SELECT COUNT(*) as total FROM users WHERE role='member'")['total'] ?? 0,
    'total_borrowing' => fetchOne("SELECT COUNT(*) as total FROM borrowing WHERE status='borrowing'")['total'] ?? 0,
    'monthly_borrowing' => fetchOne("SELECT COUNT(*) as total FROM borrowing WHERE MONTH(borrow_date) = MONTH(CURDATE())")['total'] ?? 0
];

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thư Viện Trực Tuyến - Khám phá tri thức</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#6366f1',
                        secondary: '#8b5cf6',
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .book-card {
            transition: all 0.3s ease;
        }

        .book-card:hover {
            transform: translateY(-8px);
        }

        .smooth-shadow {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        }

        .smooth-shadow:hover {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 via-white to-indigo-50">
    <!-- Header -->
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="relative pt-20 pb-32 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50 opacity-70"></div>
        <div class="absolute top-20 right-10 w-72 h-72 bg-purple-300 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-pulse"></div>
        <div class="absolute bottom-20 left-10 w-72 h-72 bg-indigo-300 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-pulse"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-4xl mx-auto">
                <h2 class="text-5xl md:text-6xl font-bold text-gray-900 mb-6 leading-tight">
                    Khám phá thế giới tri thức
                    <span class="bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent"> không giới hạn</span>
                </h2>
                <p class="text-xl text-gray-600 mb-10 leading-relaxed">Hàng ngàn đầu sách chất lượng, sẵn sàng cho bạn khám phá. Mượn sách dễ dàng, trả sách linh hoạt.</p>

                <!-- Search Box -->
                <div class="max-w-3xl mx-auto">
                    <form action="books.php" method="GET" class="relative glass-effect rounded-2xl p-2 shadow-xl">
                        <div class="flex flex-col md:flex-row gap-3">
                            <div class="flex-1 relative">
                                <svg class="absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input type="text" name="search"
                                       placeholder="Tìm tên sách, tác giả, ISBN..."
                                       class="w-full pl-12 pr-4 py-4 bg-white border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-gray-900 placeholder-gray-400">
                            </div>
                            <button type="submit" class="px-8 py-4 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold rounded-xl hover:shadow-xl transition-all duration-200 transform hover:scale-105">
                                Tìm kiếm
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="-mt-16 pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
                <div class="glass-effect rounded-2xl p-6 text-center smooth-shadow">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <div class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['total_books']) ?></div>
                    <div class="text-sm text-gray-600">Đầu sách</div>
                </div>

                <div class="glass-effect rounded-2xl p-6 text-center smooth-shadow">
                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                    </div>
                    <div class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['total_users']) ?></div>
                    <div class="text-sm text-gray-600">Thành viên</div>
                </div>

                <div class="glass-effect rounded-2xl p-6 text-center smooth-shadow">
                    <div class="w-12 h-12 bg-gradient-to-br from-violet-500 to-violet-600 rounded-xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                        </svg>
                    </div>
                    <div class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['total_borrowing']) ?></div>
                    <div class="text-sm text-gray-600">Đang mượn</div>
                </div>

                <div class="glass-effect rounded-2xl p-6 text-center smooth-shadow">
                    <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </div>
                    <div class="text-3xl font-bold text-gray-900 mb-1"><?= number_format($stats['monthly_borrowing']) ?></div>
                    <div class="text-sm text-gray-600">Lượt mượn/tháng</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Books -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between mb-10">
                <div>
                    <h3 class="text-3xl font-bold text-gray-900 mb-2">Sách nổi bật</h3>
                    <p class="text-gray-600">Những cuốn sách được yêu thích nhất</p>
                </div>
                <a href="books.php" class="group flex items-center gap-2 px-5 py-2.5 bg-white border-2 border-indigo-600 text-indigo-600 rounded-xl font-semibold hover:bg-indigo-600 hover:text-white transition">
                    Xem tất cả
                    <svg class="w-5 h-5 group-hover:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                    </svg>
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-4">
                <?php foreach ($featuredBooks as $book): ?>
                <div class="book-card bg-white rounded-xl overflow-hidden smooth-shadow border border-gray-100 group">
                    <a href="book_detail.php?id=<?= $book['book_id'] ?>">
                        <div class="relative aspect-[2/3] overflow-hidden bg-gray-100">
                            <?php if ($book['available'] <= 0): ?>
                            <div class="absolute top-2 right-2 px-2 py-1 bg-red-500 text-white text-xs font-bold rounded z-10">HẾT</div>
                            <?php elseif (strtotime($book['created_at']) > strtotime('-7 days')): ?>
                            <div class="absolute top-2 right-2 px-2 py-1 bg-blue-500 text-white text-xs font-bold rounded z-10">MỚI</div>
                            <?php endif; ?>
                            <img src="<?= clean($book['image']) ?>"
                                 alt="<?= clean($book['title']) ?>"
                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                 onerror="this.src='https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=400&h=600&fit=crop'">
                        </div>
                        <div class="p-3">
                            <h4 class="font-semibold text-sm mb-1 text-gray-900 line-clamp-2 leading-tight"><?= clean($book['title']) ?></h4>
                            <p class="text-xs text-gray-600 mb-2"><?= clean($book['author']) ?></p>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1">
                                    <?php if ($book['available'] > 0): ?>
                                    <div class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></div>
                                    <span class="text-xs text-emerald-600 font-medium">Còn <?= $book['available'] ?></span>
                                    <?php else: ?>
                                    <div class="w-1.5 h-1.5 bg-red-500 rounded-full"></div>
                                    <span class="text-xs text-red-600 font-medium">Hết sách</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($book['available'] > 0): ?>
                                <button onclick="borrowBook(<?= $book['book_id'] ?>)" class="px-3 py-1.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-xs font-semibold rounded-lg hover:shadow-lg transition">
                                    Mượn
                                </button>
                                <?php else: ?>
                                <button class="px-3 py-1.5 bg-gray-200 text-gray-500 text-xs font-semibold rounded-lg cursor-not-allowed" disabled>
                                    Hết
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-20 bg-gradient-to-br from-slate-50 to-indigo-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <h3 class="text-3xl font-bold text-gray-900 mb-4">Tại sao chọn BookLib?</h3>
                <p class="text-lg text-gray-600">Trải nghiệm quản lý thư viện hiện đại với công nghệ tiên tiến</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="relative group">
                    <div class="absolute inset-0 bg-gradient-to-r from-indigo-500 to-purple-600 rounded-2xl opacity-0 group-hover:opacity-10 transition"></div>
                    <div class="relative bg-white rounded-2xl p-8 smooth-shadow">
                        <div class="w-14 h-14 bg-gradient-to-br from-indigo-500 to-indigo-600 rounded-xl flex items-center justify-center mb-5">
                            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 mb-3">Tìm kiếm thông minh</h4>
                        <p class="text-gray-600 leading-relaxed">Tìm sách nhanh chóng theo tên, tác giả, thể loại hoặc ISBN với thuật toán tìm kiếm thông minh</p>
                    </div>
                </div>

                <div class="relative group">
                    <div class="absolute inset-0 bg-gradient-to-r from-emerald-500 to-teal-600 rounded-2xl opacity-0 group-hover:opacity-10 transition"></div>
                    <div class="relative bg-white rounded-2xl p-8 smooth-shadow">
                        <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-emerald-600 rounded-xl flex items-center justify-center mb-5">
                            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 mb-3">Quản lý dễ dàng</h4>
                        <p class="text-gray-600 leading-relaxed">Theo dõi lịch sử mượn trả, gia hạn trực tuyến và nhận thông báo tự động về thời hạn</p>
                    </div>
                </div>

                <div class="relative group">
                    <div class="absolute inset-0 bg-gradient-to-r from-violet-500 to-purple-600 rounded-2xl opacity-0 group-hover:opacity-10 transition"></div>
                    <div class="relative bg-white rounded-2xl p-8 smooth-shadow">
                        <div class="w-14 h-14 bg-gradient-to-br from-violet-500 to-violet-600 rounded-xl flex items-center justify-center mb-5">
                            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 mb-3">Thông báo thông minh</h4>
                        <p class="text-gray-600 leading-relaxed">Nhận thông báo về sách mới, nhắc trả sách và các sự kiện thư viện qua email</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 bg-gradient-to-r from-indigo-600 via-purple-600 to-indigo-600">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h3 class="text-3xl md:text-4xl font-bold text-white mb-6">Sẵn sàng khám phá tri thức?</h3>
            <p class="text-xl text-indigo-100 mb-8">Đăng ký ngay để truy cập hàng ngàn đầu sách chất lượng</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <?php if (isLoggedIn()): ?>
                <a href="books.php" class="px-8 py-4 bg-white text-indigo-600 font-bold rounded-xl hover:shadow-2xl transition transform hover:scale-105">
                    Khám phá sách ngay
                </a>
                <?php else: ?>
                <a href="login.php" class="px-8 py-4 bg-white text-indigo-600 font-bold rounded-xl hover:shadow-2xl transition transform hover:scale-105">
                    Bắt đầu ngay
                </a>
                <a href="register.php" class="px-8 py-4 bg-transparent border-2 border-white text-white font-bold rounded-xl hover:bg-white hover:text-indigo-600 transition">
                    Đăng ký tài khoản
                </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script>
        function borrowBook(bookId) {
            <?php if (!isLoggedIn()): ?>
            alert('Vui lòng đăng nhập để mượn sách');
            window.location.href = 'login.php';
            return;
            <?php else: ?>
            if (confirm('Bạn có muốn mượn sách này không?')) {
                window.location.href = 'user/borrow_book.php?book_id=' + bookId;
            }
            <?php endif; ?>
        }
    </script>
</body>
</html>
