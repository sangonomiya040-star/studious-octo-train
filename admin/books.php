<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Lấy danh sách danh mục
$categories = fetchAll("SELECT * FROM categories ORDER BY category_name");

// Xử lý form thêm/sửa sách
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_book'])) {
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $publisher = trim($_POST['publisher']);
    $publishYear = !empty($_POST['publish_year']) ? (int)$_POST['publish_year'] : null;
    $isbn = trim($_POST['isbn']);
    $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $quantity = (int)$_POST['quantity'];
    $available = (int)$_POST['available'];
    $description = trim($_POST['description']);

    // Xử lý upload hình ảnh
    $imageName = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $imageName = uploadImage($_FILES['image'], '../uploads/');
    }

    if ($bookId > 0) {
        // Cập nhật sách
        $sql = "UPDATE books SET title = ?, author = ?, publisher = ?, publish_year = ?,
                isbn = ?, category_id = ?, quantity = ?, available = ?, description = ?";
        $params = [$title, $author, $publisher, $publishYear, $isbn, $categoryId, $quantity, $available, $description];

        if ($imageName) {
            $sql .= ", image = ?";
            $params[] = $imageName;
        }

        $sql .= " WHERE book_id = ?";
        $params[] = $bookId;

        if (query($sql, $params)) {
            setFlashMessage('success', 'Cập nhật sách thành công!');
            redirect('books.php');
        } else {
            setFlashMessage('error', 'Lỗi khi cập nhật sách!');
        }
    } else {
        // Thêm sách mới
        $sql = "INSERT INTO books (title, author, publisher, publish_year, isbn, category_id, quantity, available, description, image)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [$title, $author, $publisher, $publishYear, $isbn, $categoryId, $quantity, $available, $description, $imageName];

        if (query($sql, $params)) {
            setFlashMessage('success', 'Thêm sách mới thành công!');
            redirect('books.php');
        } else {
            setFlashMessage('error', 'Lỗi khi thêm sách!');
        }
    }
}

// Lấy thông tin sách nếu đang sửa
$book = null;
if ($action === 'edit' && $bookId > 0) {
    $book = fetchOne("SELECT * FROM books WHERE book_id = ?", [$bookId]);
    if (!$book) {
        redirect('books.php');
    }
}

// Lấy danh sách sách
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($search) {
    $where[] = "(title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $searchParam = '%' . $search . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($category > 0) {
    $where[] = "b.category_id = ?";
    $params[] = $category;
}

$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Đếm tổng số sách
$countSql = "SELECT COUNT(*) as total FROM books b $whereClause";
$conn = getConnection();
$stmt = $conn->prepare($countSql);
if (!empty($params)) {
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$totalBooks = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Lấy danh sách sách
$sql = "SELECT b.*, c.category_name
        FROM books b
        LEFT JOIN categories c ON b.category_id = c.category_id
        $whereClause
        ORDER BY b.created_at DESC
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
$books = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalPages = ceil($totalBooks / $perPage);

$pageTitle = $action === 'add' ? 'Thêm Sách Mới' : ($action === 'edit' ? 'Sửa Thông Tin Sách' : 'Quản Lý Sách');
$currentPage = "books";
include 'includes/admin_header.php';
?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
            <!-- Form thêm/sửa sách -->
            <div class="mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">
                            <?= $action === 'add' ? 'Thêm Sách Mới' : 'Sửa Thông Tin Sách' ?>
                        </h2>
                        <p class="text-gray-600 mt-1">
                            <?= $action === 'add' ? 'Nhập thông tin sách cần thêm vào hệ thống' : 'Cập nhật thông tin sách' ?>
                        </p>
                    </div>
                    <a href="books.php" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition text-sm font-medium">
                        ← Quay lại
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <form method="POST" enctype="multipart/form-data" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Tên sách -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Tên sách <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="title" required
                                   value="<?= $book ? htmlspecialchars($book['title']) : '' ?>"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="Nhập tên sách">
                        </div>

                        <!-- Tác giả -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Tác giả</label>
                            <input type="text" name="author"
                                   value="<?= $book ? htmlspecialchars($book['author']) : '' ?>"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="Nhập tên tác giả">
                        </div>

                        <!-- Nhà xuất bản -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Nhà xuất bản</label>
                            <input type="text" name="publisher"
                                   value="<?= $book ? htmlspecialchars($book['publisher']) : '' ?>"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="Nhập nhà xuất bản">
                        </div>

                        <!-- Năm xuất bản -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Năm xuất bản</label>
                            <input type="number" name="publish_year" min="1900" max="2100"
                                   value="<?= $book ? $book['publish_year'] : '' ?>"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="Năm">
                        </div>

                        <!-- ISBN -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">ISBN</label>
                            <input type="text" name="isbn"
                                   value="<?= $book ? htmlspecialchars($book['isbn']) : '' ?>"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="Mã ISBN">
                        </div>

                        <!-- Danh mục -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Danh mục</label>
                            <select name="category_id" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                                <option value="">-- Chọn danh mục --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>"
                                            <?= $book && $book['category_id'] == $cat['category_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Số lượng -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Số lượng <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="quantity" required min="0"
                                   value="<?= $book ? $book['quantity'] : '0' ?>"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="0">
                        </div>

                        <!-- Còn lại -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                Còn lại <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="available" required min="0"
                                   value="<?= $book ? $book['available'] : '0' ?>"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                   placeholder="0">
                        </div>

                        <!-- Hình ảnh -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Hình ảnh</label>
                            <?php if ($book && $book['image']): ?>
                                <div class="mb-3">
                                    <img src="../uploads/<?= htmlspecialchars($book['image']) ?>" alt="Current" class="h-32 object-cover rounded-lg border border-gray-200">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="image" accept="image/*"
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            <p class="text-sm text-gray-500 mt-2">Chấp nhận JPG, PNG, GIF (Tối đa 5MB)</p>
                        </div>

                        <!-- Mô tả -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Mô tả</label>
                            <textarea name="description" rows="4"
                                      class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition"
                                      placeholder="Nhập mô tả về sách..."><?= $book ? htmlspecialchars($book['description']) : '' ?></textarea>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4 border-t border-gray-200">
                        <button type="submit" name="save_book"
                                class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:from-indigo-700 hover:to-purple-700 transition font-medium">
                            <span class="flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                Lưu
                            </span>
                        </button>
                        <a href="books.php" class="px-6 py-2.5 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition font-medium">
                            Hủy
                        </a>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Danh sách sách -->
            <div class="mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Quản Lý Sách</h2>
                        <p class="text-gray-600 mt-1">Danh sách tất cả sách trong hệ thống</p>
                    </div>
                    <a href="books.php?action=add" class="px-4 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:from-indigo-700 hover:to-purple-700 transition font-medium text-sm">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Thêm Sách Mới
                        </span>
                    </a>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100">
                <!-- Bộ lọc và tìm kiếm -->
                <div class="p-6 border-b border-gray-100">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="md:col-span-2">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Tìm kiếm theo tên, tác giả, ISBN..."
                                   class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                        </div>
                        <div>
                            <select name="category" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition">
                                <option value="0">Tất cả danh mục</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['category_id'] ?>" <?= $category == $cat['category_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="w-full px-4 py-2.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition font-medium">
                                <span class="flex items-center justify-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                    Tìm kiếm
                                </span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bảng sách -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-100">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ID</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tên sách</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tác giả</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Danh mục</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Số lượng</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Còn lại</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (count($books) > 0): ?>
                                <?php foreach ($books as $b): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 text-sm text-gray-600">#<?= $b['book_id'] ?></td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-gray-900"><?= htmlspecialchars($b['title']) ?></div>
                                            <?php if ($b['isbn']): ?>
                                                <div class="text-xs text-gray-500 mt-0.5">ISBN: <?= htmlspecialchars($b['isbn']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($b['author'] ?? 'N/A') ?></td>
                                        <td class="px-6 py-4">
                                            <span class="px-2.5 py-1 bg-indigo-100 text-indigo-700 text-xs font-medium rounded-full">
                                                <?= htmlspecialchars($b['category_name'] ?? 'N/A') ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600"><?= $b['quantity'] ?></td>
                                        <td class="px-6 py-4">
                                            <span class="text-sm font-semibold <?= $b['available'] > 0 ? 'text-emerald-600' : 'text-red-600' ?>">
                                                <?= $b['available'] ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <a href="books.php?action=edit&id=<?= $b['book_id'] ?>"
                                                   class="text-indigo-600 hover:text-indigo-700 font-medium text-sm">
                                                    Sửa
                                                </a>
                                                <span class="text-gray-300">|</span>
                                                <a href="books/delete_book.php?id=<?= $b['book_id'] ?>"
                                                   onclick="return confirm('Bạn có chắc chắn muốn xóa sách này?')"
                                                   class="text-red-600 hover:text-red-700 font-medium text-sm">
                                                    Xóa
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <div class="text-gray-400 text-lg">Không tìm thấy sách nào</div>
                                        <p class="text-gray-500 text-sm mt-2">Thử thay đổi bộ lọc hoặc thêm sách mới</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Phân trang -->
                <?php if ($totalPages > 1): ?>
                    <div class="px-6 py-4 border-t border-gray-100">
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-600">
                                Trang <span class="font-medium"><?= $page ?></span> / <span class="font-medium"><?= $totalPages ?></span>
                                (Tổng <span class="font-medium"><?= number_format($totalBooks) ?></span> sách)
                            </div>
                            <div class="flex gap-2">
                                <?php
                                $queryParams = $_GET;
                                for ($i = 1; $i <= $totalPages; $i++):
                                    $queryParams['page'] = $i;
                                ?>
                                    <a href="?<?= http_build_query($queryParams) ?>"
                                       class="px-3.5 py-2 rounded-lg text-sm font-medium transition <?= $i === $page ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                                        <?= $i ?>
                                    </a>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

<?php include 'includes/admin_footer.php'; ?>
