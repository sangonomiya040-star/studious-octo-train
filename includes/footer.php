<?php
// Lấy thông tin settings từ database
$footerSiteName = getSetting('site_name', 'Hệ thống Quản lý Thư viện');
$footerSiteDescription = getSetting('site_description', 'Hệ thống quản lý thư viện trực tuyến hiện đại');
$contactEmail = getSetting('contact_email', 'library@example.com');
$contactPhone = getSetting('contact_phone', '024-1234-5678');
$contactAddress = getSetting('contact_address', 'Hà Nội, Việt Nam');
$openingHours = getSetting('opening_hours', 'Thứ 2 - Thứ 6: 8:00 - 17:00');
$facebookUrl = getSetting('facebook_url', '');
$twitterUrl = getSetting('twitter_url', '');
$instagramUrl = getSetting('instagram_url', '');
?>
<footer class="bg-gray-900 text-gray-300 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-10 mb-10">
            <div>
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                        </svg>
                    </div>
                    <span class="text-xl font-bold text-white"><?= clean($footerSiteName) ?></span>
                </div>
                <p class="text-sm leading-relaxed"><?= clean($footerSiteDescription) ?></p>
            </div>

            <div>
                <h5 class="text-white font-semibold mb-4">Khám phá</h5>
                <ul class="space-y-2 text-sm">
                    <li><a href="index.php" class="hover:text-white transition">Trang chủ</a></li>
                    <li><a href="books.php" class="hover:text-white transition">Danh mục sách</a></li>
                    <li><a href="books.php?filter=new" class="hover:text-white transition">Sách mới</a></li>
                    <li><a href="books.php?filter=popular" class="hover:text-white transition">Sách phổ biến</a></li>
                </ul>
            </div>

            <div>
                <h5 class="text-white font-semibold mb-4">Hỗ trợ</h5>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-white transition">Trung tâm trợ giúp</a></li>
                    <li><a href="#" class="hover:text-white transition">Câu hỏi thường gặp</a></li>
                    <li><a href="#" class="hover:text-white transition">Quy định</a></li>
                    <li><a href="#" class="hover:text-white transition">Liên hệ</a></li>
                </ul>
            </div>

            <div>
                <h5 class="text-white font-semibold mb-4">Liên hệ</h5>
                <ul class="space-y-3 text-sm">
                    <li class="flex items-start gap-2">
                        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span class="break-all"><?= clean($contactEmail) ?></span>
                    </li>
                    <li class="flex items-start gap-2">
                        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        <span><?= clean($contactPhone) ?></span>
                    </li>
                    <li class="flex items-start gap-2">
                        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span><?= clean($contactAddress) ?></span>
                    </li>
                    <?php if (!empty($openingHours)): ?>
                    <li class="flex items-start gap-2">
                        <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span><?= clean($openingHours) ?></span>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="border-t border-gray-800 pt-8 flex flex-col md:flex-row items-center justify-between gap-4">
            <p class="text-sm">&copy; <?= date('Y') ?> <?= clean($footerSiteName) ?>. </p>
            <div class="flex gap-4">
                <?php if (!empty($facebookUrl)): ?>
                <a href="<?= clean($facebookUrl) ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-indigo-600 transition">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($twitterUrl)): ?>
                <a href="<?= clean($twitterUrl) ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-indigo-600 transition">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
                    </svg>
                </a>
                <?php endif; ?>
                <?php if (!empty($instagramUrl)): ?>
                <a href="<?= clean($instagramUrl) ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-indigo-600 transition">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm4.441 16.892c-2.102.144-6.784.144-8.883 0C5.282 16.736 5.017 15.622 5 12c.017-3.629.285-4.736 2.558-4.892 2.099-.144 6.782-.144 8.883 0C18.718 7.264 18.982 8.378 19 12c-.018 3.629-.285 4.736-2.559 4.892zM10 9.658l4.917 2.338L10 14.342V9.658z"/>
                    </svg>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>

<!-- Toast Notification Display Script -->
<script>
    // Display flash messages as toast notifications
    <?php
    $flash = getFlashMessage();
    if ($flash):
        $message = addslashes($flash['message']);
        $type = $flash['type'];
    ?>
        // Wait for toast to be initialized
        if (typeof toast !== 'undefined' && toast) {
            toast.<?= $type ?>('<?= $message ?>');
        } else {
            // If toast is not ready, wait for DOMContentLoaded
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof toast !== 'undefined' && toast) {
                    toast.<?= $type ?>('<?= $message ?>');
                } else {
                    console.error('Toast notification system not loaded');
                }
            });
        }
    <?php endif; ?>
</script>
