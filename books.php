<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Lấy tham số tìm kiếm và lọc
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$availability = isset($_GET['availability']) ? $_GET['availability'] : 'all';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Xây dựng query
$where = [];
$whereWithAlias = [];
$params = [];

if ($search) {
    $where[] = "(title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $whereWithAlias[] = "(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)";
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($category > 0) {
    $where[] = "category_id = ?";
    $whereWithAlias[] = "b.category_id = ?";
    $params[] = $category;
}

if ($availability === 'available') {
    $where[] = "available > 0";
    $whereWithAlias[] = "b.available > 0";
} elseif ($availability === 'unavailable') {
    $where[] = "available = 0";
    $whereWithAlias[] = "b.available = 0";
}

$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';
$whereClauseWithAlias = count($whereWithAlias) > 0 ? 'WHERE ' . implode(' AND ', $whereWithAlias) : '';

// Đếm tổng số sách
$totalBooks = countRows('books', $whereClause, $params);

// Lấy danh sách sách
$sql = "SELECT b.*, c.category_name
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.category_id
        $whereClauseWithAlias
        ORDER BY b.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$conn = getConnection();
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $types = str_repeat('s', count($params) - 2) . 'ii';
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$books = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Lấy danh sách danh mục
$categories = fetchAll("SELECT * FROM categories ORDER BY category_name");

// Đếm số lượng sách theo danh mục
$categoryCounts = [];
foreach ($categories as $cat) {
    $count = countRows('books', 'WHERE category_id = ?', [$cat['category_id']]);
    $categoryCounts[$cat['category_id']] = $count;
}

// Tính toán phân trang
$totalPages = ceil($totalBooks / $perPage);

$pageTitle = "Danh Sách Sách";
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
        <!-- Page Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Danh sách sách</h1>
            <p class="text-gray-600">Khám phá kho sách phong phú của chúng tôi</p>
        </div>

        <div class="flex flex-col lg:flex-row gap-6">
            <!-- Sidebar Filters -->
            <aside class="lg:w-64 space-y-4">
                <form method="GET" action="books.php" id="filterForm">
                    <!-- Search -->
                    <div class="bg-white rounded-xl smooth-shadow p-4 mb-4">
                        <h3 class="font-semibold text-gray-900 mb-3">Tìm kiếm</h3>
                        <div class="relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Tên sách, tác giả..."
                                   class="w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            <svg class="w-5 h-5 text-gray-400 absolute right-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                    </div>

                    <!-- Categories -->
                    <div class="bg-white rounded-xl smooth-shadow p-4 mb-4">
                        <h3 class="font-semibold text-gray-900 mb-3">Danh mục</h3>
                        <div class="space-y-2">
                            <?php foreach ($categories as $cat): ?>
                                <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded-lg">
                                    <input type="checkbox" name="category[]" value="<?= $cat['category_id'] ?>"
                                           <?= $category == $cat['category_id'] ? 'checked' : '' ?>
                                           class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                                    <span class="text-sm text-gray-700"><?= htmlspecialchars($cat['category_name']) ?></span>
                                    <span class="ml-auto text-xs text-gray-500"><?= $categoryCounts[$cat['category_id']] ?? 0 ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="bg-white rounded-xl smooth-shadow p-4 mb-4">
                        <h3 class="font-semibold text-gray-900 mb-3">Tình trạng</h3>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded-lg">
                                <input type="radio" name="availability" value="all" <?= $availability === 'all' ? 'checked' : '' ?> class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500">
                                <span class="text-sm text-gray-700">Tất cả</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded-lg">
                                <input type="radio" name="availability" value="available" <?= $availability === 'available' ? 'checked' : '' ?> class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500">
                                <span class="text-sm text-gray-700">Còn sách</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 p-2 rounded-lg">
                                <input type="radio" name="availability" value="unavailable" <?= $availability === 'unavailable' ? 'checked' : '' ?> class="w-4 h-4 text-indigo-600 border-gray-300 focus:ring-indigo-500">
                                <span class="text-sm text-gray-700">Hết sách</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" class="w-full px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-semibold rounded-lg hover:shadow-lg transition">
                        Áp dụng bộ lọc
                    </button>
                </form>
            </aside>

            <!-- Books Grid -->
            <div class="flex-1">
                <!-- Toolbar -->
                <div class="bg-white rounded-xl smooth-shadow p-4 mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-gray-600">Hiển thị</span>
                        <span class="font-semibold text-gray-900"><?= $totalBooks ?> kết quả</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm text-gray-600">Sắp xếp:</span>
                        <select class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-sm">
                            <option>Mới nhất</option>
                            <option>Tên A-Z</option>
                            <option>Tên Z-A</option>
                            <option>Năm xuất bản</option>
                        </select>
                    </div>
                </div>

                <!-- Books Grid -->
                <?php if (count($books) > 0): ?>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-5 gap-4">
                        <?php foreach ($books as $book): ?>
                            <div class="book-card bg-white rounded-xl overflow-hidden smooth-shadow border border-gray-100 group cursor-pointer">
                                <a href="book_detail.php?id=<?= $book['book_id'] ?>">
                                    <div class="relative aspect-[2/3] overflow-hidden bg-gray-100">
                                        <?php if ($book['image']): ?>
                                            <?php
                                            // Kiểm tra xem image có phải URL hay đường dẫn local
                                            $imageSrc = (strpos($book['image'], 'http://') === 0 || strpos($book['image'], 'https://') === 0)
                                                ? $book['image']
                                                : 'uploads/' . $book['image'];
                                            ?>
                                            <img src="<?= htmlspecialchars($imageSrc) ?>"
                                                 alt="<?= htmlspecialchars($book['title']) ?>"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                                                 onerror="this.src='https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=400&h=600&fit=crop'">
                                        <?php else: ?>
                                            <div class="w-full h-full flex items-center justify-center text-6xl bg-gradient-to-br from-indigo-100 to-purple-100">
                                                📚
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($book['available'] > 0): ?>
                                            <div class="absolute top-2 right-2 px-2 py-1 bg-emerald-500 text-white text-xs font-bold rounded z-10">
                                                Còn <?= $book['available'] ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="absolute top-2 right-2 px-2 py-1 bg-red-500 text-white text-xs font-bold rounded z-10">
                                                HẾT
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="p-3">
                                        <h4 class="font-semibold text-sm mb-1 text-gray-900 line-clamp-2"><?= htmlspecialchars($book['title']) ?></h4>
                                        <p class="text-xs text-gray-600 mb-2"><?= htmlspecialchars($book['author'] ?? 'Không rõ tác giả') ?></p>
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs <?= $book['available'] > 0 ? 'text-emerald-600' : 'text-red-600' ?> font-medium">
                                                <?= $book['available'] > 0 ? 'Còn ' . $book['available'] : 'Hết sách' ?>
                                            </span>
                                            <?php if ($book['available'] > 0): ?>
                                            <button class="px-3 py-1.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white text-xs font-semibold rounded-lg hover:shadow-lg transition">
                                                Mượn
                                            </button>
                                            <?php else: ?>
                                            <button class="px-3 py-1.5 bg-gray-300 text-gray-500 text-xs font-semibold rounded-lg cursor-not-allowed" disabled>
                                                Hết
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="flex items-center justify-center gap-2 mt-8">
                            <?php
                            $queryParams = $_GET;

                            // Previous button
                            if ($page > 1):
                                $queryParams['page'] = $page - 1;
                            ?>
                                <a href="?<?= http_build_query($queryParams) ?>" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm font-medium text-gray-700">
                                    Trước
                                </a>
                            <?php else: ?>
                                <button disabled class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 opacity-50 cursor-not-allowed">
                                    Trước
                                </button>
                            <?php endif; ?>

                            <?php
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);

                            for ($i = $start; $i <= $end; $i++):
                                $queryParams['page'] = $i;
                            ?>
                                <a href="?<?= http_build_query($queryParams) ?>"
                                   class="px-4 py-2 rounded-lg text-sm font-semibold <?= $i === $page ? 'bg-gradient-to-r from-indigo-600 to-purple-600 text-white' : 'border border-gray-300 hover:bg-gray-50 text-gray-700' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <?php
                            // Next button
                            if ($page < $totalPages):
                                $queryParams['page'] = $page + 1;
                            ?>
                                <a href="?<?= http_build_query($queryParams) ?>" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 text-sm font-medium text-gray-700">
                                    Sau
                                </a>
                            <?php else: ?>
                                <button disabled class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 opacity-50 cursor-not-allowed">
                                    Sau
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="bg-white rounded-2xl smooth-shadow p-12 text-center">
                        <div class="text-6xl mb-4">📭</div>
                        <h3 class="text-2xl font-bold text-gray-800 mb-2">Không tìm thấy sách</h3>
                        <p class="text-gray-600 mb-4">Thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
                        <a href="books.php" class="inline-block px-6 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:shadow-lg transition">
                            Xem tất cả sách
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
