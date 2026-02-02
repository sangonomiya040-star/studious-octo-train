<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

// Xử lý form cập nhật settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $settingsData = [];

    // Lấy tất cả settings từ POST
    foreach ($_POST as $key => $value) {
        if ($key !== 'update_settings') {
            $settingsData[$key] = trim($value);
        }
    }

    if (updateSettings($settingsData)) {
        setFlashMessage('success', 'Cập nhật cài đặt thành công!');
    } else {
        setFlashMessage('error', 'Có lỗi xảy ra khi cập nhật cài đặt!');
    }

    redirect('settings.php');
}

// Lấy tất cả settings
$settings = getAllSettings();

$pageTitle = 'Cài đặt hệ thống';
$currentPage = 'settings';
include 'includes/admin_header.php';
?>

<div class="container mx-auto px-4 py-8">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Cài đặt hệ thống</h1>
        <p class="text-gray-600 mt-2">Quản lý các thông tin cấu hình của hệ thống</p>
    </div>

    <div class="bg-white rounded-lg shadow-md p-6">
        <form method="POST" action="settings.php">
            <!-- Thông tin website -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Thông tin Website</h2>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Tên Website
                    </label>
                    <input type="text"
                           name="site_name"
                           value="<?php echo clean($settings['site_name']['setting_value'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="Nhập tên website">
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['site_name']['description'] ?? ''); ?></p>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Mô tả Website
                    </label>
                    <textarea name="site_description"
                              rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                              placeholder="Nhập mô tả website"><?php echo clean($settings['site_description']['setting_value'] ?? ''); ?></textarea>
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['site_description']['description'] ?? ''); ?></p>
                </div>
            </div>

            <!-- Thông tin liên hệ -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Thông tin Liên hệ</h2>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Email Liên hệ
                    </label>
                    <input type="email"
                           name="contact_email"
                           value="<?php echo clean($settings['contact_email']['setting_value'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="example@library.com">
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['contact_email']['description'] ?? ''); ?></p>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Số Điện thoại
                    </label>
                    <input type="tel"
                           name="contact_phone"
                           value="<?php echo clean($settings['contact_phone']['setting_value'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="024-1234-5678">
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['contact_phone']['description'] ?? ''); ?></p>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Địa chỉ
                    </label>
                    <textarea name="contact_address"
                              rows="3"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                              placeholder="Nhập địa chỉ liên hệ"><?php echo clean($settings['contact_address']['setting_value'] ?? ''); ?></textarea>
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['contact_address']['description'] ?? ''); ?></p>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Giờ Mở cửa
                    </label>
                    <textarea name="opening_hours"
                              rows="2"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                              placeholder="Thứ 2 - Thứ 6: 8:00 - 17:00"><?php echo clean($settings['opening_hours']['setting_value'] ?? ''); ?></textarea>
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['opening_hours']['description'] ?? ''); ?></p>
                </div>
            </div>

            <!-- Cài đặt hệ thống -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Cài đặt Hệ thống</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="mb-4">
                        <label class="block text-gray-700 font-medium mb-2">
                            Số ngày mượn tối đa
                        </label>
                        <input type="number"
                               name="max_borrow_days"
                               value="<?php echo clean($settings['max_borrow_days']['setting_value'] ?? ''); ?>"
                               min="1"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="14">
                        <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['max_borrow_days']['description'] ?? ''); ?></p>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 font-medium mb-2">
                            Số sách tối đa mỗi người
                        </label>
                        <input type="number"
                               name="max_books_per_user"
                               value="<?php echo clean($settings['max_books_per_user']['setting_value'] ?? ''); ?>"
                               min="1"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="5">
                        <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['max_books_per_user']['description'] ?? ''); ?></p>
                    </div>
                </div>
            </div>

            <!-- Mạng xã hội -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Mạng Xã hội</h2>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Facebook URL
                    </label>
                    <input type="url"
                           name="facebook_url"
                           value="<?php echo clean($settings['facebook_url']['setting_value'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="https://facebook.com/your-page">
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['facebook_url']['description'] ?? ''); ?></p>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Twitter URL
                    </label>
                    <input type="url"
                           name="twitter_url"
                           value="<?php echo clean($settings['twitter_url']['setting_value'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="https://twitter.com/your-page">
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['twitter_url']['description'] ?? ''); ?></p>
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 font-medium mb-2">
                        Instagram URL
                    </label>
                    <input type="url"
                           name="instagram_url"
                           value="<?php echo clean($settings['instagram_url']['setting_value'] ?? ''); ?>"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           placeholder="https://instagram.com/your-page">
                    <p class="text-sm text-gray-500 mt-1"><?php echo clean($settings['instagram_url']['description'] ?? ''); ?></p>
                </div>
            </div>

            <!-- Buttons -->
            <div class="flex justify-end gap-4 pt-4 border-t">
                <a href="index.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-100 transition">
                    Hủy
                </a>
                <button type="submit"
                        name="update_settings"
                        class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                    Lưu cài đặt
                </button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/admin_footer.php'; ?>
