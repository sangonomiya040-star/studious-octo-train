<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php
    $siteName = getSetting('site_name', 'Hệ thống Quản lý Thư viện');
    $siteDescription = getSetting('site_description', 'Hệ thống quản lý thư viện trực tuyến hiện đại');
    ?>
    <title><?= isset($pageTitle) ? clean($pageTitle) . ' - ' . clean($siteName) : clean($siteName) . ' - ' . clean($siteDescription) ?></title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>

    <!-- Toast Notification System -->
    <script>
        // Detect base path
        const basePath = window.location.pathname.includes('/admin/') ? '../' : '';
    </script>
    <script src="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../' : '' ?>assets/js/toast.js"></script>
</head>
<body class="bg-gray-50">
<?php
$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<header class="sticky top-0 z-50 glass-effect shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center shadow-lg flex-shrink-0">
                    <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0 max-w-xs">
                    <a href="<?= strpos($_SERVER['REQUEST_URI'], '/admin/') !== false ? '../index.php' : 'index.php' ?>">
                        <h1 class="text-lg sm:text-xl font-bold bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent truncate" title="<?= clean($siteName) ?>"><?= clean($siteName) ?></h1>
                        <p class="text-xs text-gray-500 line-clamp-2 leading-tight mt-0.5" title="<?= clean($siteDescription) ?>"><?= clean($siteDescription) ?></p>
                    </a>
                </div>
            </div>

            <nav class="hidden md:flex items-center gap-1">
                <?php
                $isAdmin = strpos($_SERVER['REQUEST_URI'], '/admin/') !== false;
                $prefix = $isAdmin ? '../' : '';
                ?>
                <a href="<?= $prefix ?>index.php" class="px-4 py-2 text-sm font-medium <?= $currentPage == 'index.php' && !$isAdmin ? 'text-indigo-600 bg-indigo-50' : 'text-gray-600 hover:text-indigo-600 hover:bg-indigo-50' ?> rounded-lg transition">Trang chủ</a>
                <a href="<?= $prefix ?>books.php" class="px-4 py-2 text-sm font-medium <?= $currentPage == 'books.php' && !$isAdmin ? 'text-indigo-600 bg-indigo-50' : 'text-gray-600 hover:text-indigo-600 hover:bg-indigo-50' ?> rounded-lg transition">Khám phá</a>
                <?php if (isLoggedIn()): ?>
                <a href="<?= $prefix ?>my_books.php" class="px-4 py-2 text-sm font-medium <?= $currentPage == 'my_books.php' ? 'text-indigo-600 bg-indigo-50' : 'text-gray-600 hover:text-indigo-600 hover:bg-indigo-50' ?> rounded-lg transition">Sách của tôi</a>
                <?php if (isAdmin()): ?>
                <a href="<?= $isAdmin ? 'index.php' : 'admin/index.php' ?>" class="px-4 py-2 text-sm font-medium <?= $isAdmin ? 'text-indigo-600 bg-indigo-50' : 'text-gray-600 hover:text-indigo-600 hover:bg-indigo-50' ?> rounded-lg transition">Quản trị</a>
                <?php endif; ?>
                <?php endif; ?>
            </nav>

            <div class="flex items-center gap-3">
                <?php if (isLoggedIn()): ?>
                <div class="hidden md:block relative">
                    <button id="user-menu-btn" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <span><?= clean($currentUser['full_name']) ?></span>
                        <?php if (isAdmin()): ?>
                        <span class="px-2 py-0.5 text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded">ADMIN</span>
                        <?php endif; ?>
                        <svg id="user-menu-arrow" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="user-menu-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 border border-gray-100">
                        <?php if (isAdmin()): ?>
                        <div class="px-4 py-2 bg-gradient-to-r from-amber-50 to-orange-50 border-l-4 border-amber-500">
                            <p class="text-xs font-bold text-amber-700">🔑 Quản trị viên</p>
                        </div>
                        <hr class="my-2">
                        <a href="<?= $isAdmin ? 'index.php' : 'admin/index.php' ?>" class="block px-4 py-2 text-sm text-amber-700 hover:bg-amber-50 font-semibold">⚙️ Trang quản trị</a>
                        <hr class="my-2">
                        <?php endif; ?>
                        <a href="<?= $prefix ?>profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50">Thông tin cá nhân</a>
                        <a href="<?= $prefix ?>my_books.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50">Sách đã mượn</a>
                        <hr class="my-2">
                        <a href="<?= $prefix ?>auth/logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">Đăng xuất</a>
                    </div>
                </div>
                <?php else: ?>
                <a href="<?= $prefix ?>login.php" class="hidden md:block px-4 py-2 text-sm font-medium text-gray-600 hover:text-indigo-600 transition">Đăng ký</a>
                <a href="<?= $prefix ?>login.php" class="px-5 py-2.5 text-sm font-semibold text-white bg-gradient-to-r from-indigo-600 to-purple-600 rounded-xl hover:shadow-lg transition">Đăng nhập</a>
                <?php endif; ?>

                <button id="mobile-menu-btn" class="md:hidden p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-gray-200 mt-2 pt-4 pb-4">
            <nav class="flex flex-col gap-2">
                <?php if (isLoggedIn()): ?>
                <div class="px-4 py-2 bg-indigo-50 rounded-lg">
                    <p class="text-xs text-gray-500">Đăng nhập với</p>
                    <p class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                        <?= clean($currentUser['full_name']) ?>
                        <?php if (isAdmin()): ?>
                        <span class="px-2 py-0.5 text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded">ADMIN</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="border-t border-gray-200 my-2"></div>
                <?php endif; ?>

                <a href="index.php" class="px-4 py-2 text-sm font-medium <?= $currentPage == 'index.php' ? 'text-indigo-600 bg-indigo-50' : 'text-gray-600 hover:text-indigo-600 hover:bg-indigo-50' ?> rounded-lg transition">Trang chủ</a>
                <a href="books.php" class="px-4 py-2 text-sm font-medium <?= $currentPage == 'books.php' ? 'text-indigo-600 bg-indigo-50' : 'text-gray-600 hover:text-indigo-600 hover:bg-indigo-50' ?> rounded-lg transition">Khám phá</a>
                <?php if (isLoggedIn()): ?>
                <a href="my_books.php" class="px-4 py-2 text-sm font-medium <?= $currentPage == 'my_books.php' ? 'text-indigo-600 bg-indigo-50' : 'text-gray-600 hover:text-indigo-600 hover:bg-indigo-50' ?> rounded-lg transition">Sách của tôi</a>
                <?php if (isAdmin()): ?>
                <div class="border-t border-gray-200 my-2"></div>
                <a href="admin/index.php" class="px-4 py-2 text-sm font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-lg transition flex items-center gap-2">
                    ⚙️ Trang quản trị
                </a>
                <?php endif; ?>
                <div class="border-t border-gray-200 my-2"></div>
                <a href="profile.php" class="px-4 py-2 text-sm font-medium text-gray-600 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition">Thông tin cá nhân</a>
                <a href="auth/logout.php" class="px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg transition">Đăng xuất</a>
                <?php else: ?>
                <div class="border-t border-gray-200 my-2"></div>
                <a href="register.php" class="px-4 py-2 text-sm font-medium text-gray-600 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition text-left">Đăng ký</a>
                <a href="login.php" class="px-4 py-2 text-sm font-medium text-white bg-gradient-to-r from-indigo-600 to-purple-600 hover:shadow-lg rounded-lg transition text-center">Đăng nhập</a>
                <?php endif; ?>
            </nav>
        </div>
    </div>

    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');

        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });

            // Close mobile menu when clicking outside
            document.addEventListener('click', (e) => {
                if (!mobileMenuBtn.contains(e.target) && !mobileMenu.contains(e.target)) {
                    mobileMenu.classList.add('hidden');
                }
            });
        }

        // User Menu Dropdown Toggle
        const userMenuBtn = document.getElementById('user-menu-btn');
        const userMenuDropdown = document.getElementById('user-menu-dropdown');
        const userMenuArrow = document.getElementById('user-menu-arrow');

        if (userMenuBtn && userMenuDropdown) {
            userMenuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userMenuDropdown.classList.toggle('hidden');
                if (userMenuArrow) {
                    userMenuArrow.style.transform = userMenuDropdown.classList.contains('hidden') ? 'rotate(0deg)' : 'rotate(180deg)';
                }
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', (e) => {
                if (!userMenuBtn.contains(e.target) && !userMenuDropdown.contains(e.target)) {
                    userMenuDropdown.classList.add('hidden');
                    if (userMenuArrow) {
                        userMenuArrow.style.transform = 'rotate(0deg)';
                    }
                }
            });

            // Prevent dropdown from closing when clicking inside
            userMenuDropdown.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        }
    </script>
</header>
