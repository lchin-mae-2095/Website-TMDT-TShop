<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';

// Chỉ cho phép admin truy cập
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}
if (!isset($_GET['id'])) {
    header("Location: ../index.php");
    exit();
}

$category_id = $_GET['id'];
$category = getCategoryById($category_id);

if (!$category) {
    header("Location: ../index.php");
    exit();
}

// Lấy sản phẩm theo danh mục (KHÔNG BAO GỒM sản phẩm nổi bật)
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.status = 1 AND p.featured = 0
    ORDER BY p.created_at DESC
");
$stmt->execute([$category_id]);
$products = $stmt->fetchAll();

// Lấy danh mục cho sidebar
$stmt = $pdo->prepare("SELECT * FROM categories WHERE parent_id IS NULL");
$stmt->execute();
$categories = $stmt->fetchAll();
// Hàm tạo slug đơn giản
function createSimpleSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text;
}

// Xử lý thêm danh mục
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = $_POST['name'];
    $slug = createSimpleSlug($name);
    $description = $_POST['description'];
    $parent_id = $_POST['parent_id'] ?: NULL;
    
    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description, parent_id) VALUES (?, ?, ?, ?)");
    
    if ($stmt->execute([$name, $slug, $description, $parent_id])) {
        $success = "Thêm danh mục thành công!";
    } else {
        $error = "Có lỗi xảy ra khi thêm danh mục!";
    }
}

// Xử lý hiển thị form sửa danh mục
if (isset($_GET['edit'])) {
    $category_id = $_GET['edit'];
    $edit_stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $edit_stmt->execute([$category_id]);
    $edit_category = $edit_stmt->fetch();
}

// Xử lý cập nhật danh mục
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_category'])) {
    $category_id = $_POST['category_id'];
    $name = $_POST['name'];
    $slug = createSimpleSlug($name);
    $description = $_POST['description'];
    $parent_id = $_POST['parent_id'] ?: NULL;
    
    $stmt = $pdo->prepare("UPDATE categories SET name=?, slug=?, description=?, parent_id=? WHERE id=?");
    
    if ($stmt->execute([$name, $slug, $description, $parent_id, $category_id])) {
        $success = "Cập nhật danh mục thành công!";
        unset($edit_category);
    } else {
        $error = "Có lỗi xảy ra khi cập nhật danh mục!";
    }
}

// Xử lý xóa danh mục
if (isset($_GET['delete'])) {
    $category_id = $_GET['delete'];
    
    // Kiểm tra xem danh mục có sản phẩm không
    $check_stmt = $pdo->prepare("SELECT COUNT(*) as product_count FROM products WHERE category_id = ?");
    $check_stmt->execute([$category_id]);
    $product_count = $check_stmt->fetch()['product_count'];
    
    if ($product_count > 0) {
        $error = "Không thể xóa danh mục vì có $product_count sản phẩm thuộc danh mục này!";
    } else {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt->execute([$category_id])) {
            $success = "Xóa danh mục thành công!";
        } else {
            $error = "Có lỗi xảy ra khi xóa danh mục!";
        }
    }
}

// Lấy danh sách danh mục
$stmt = $pdo->query("
    SELECT c1.*, c2.name as parent_name, 
           (SELECT COUNT(*) FROM products WHERE category_id = c1.id) as product_count
    FROM categories c1 
    LEFT JOIN categories c2 ON c1.parent_id = c2.id 
    ORDER BY c1.parent_id, c1.name
");
$categories = $stmt->fetchAll();

// Lấy danh mục cha cho form
$parent_categories = $pdo->query("SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý Danh mục - TShop Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>TShop Admin</h2>
                <p>Xin chào, <?php echo $_SESSION['full_name']; ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="products.php"><i class="fas fa-tshirt"></i> Sản phẩm</a></li>
                <li><a href="categories.php" class="active"><i class="fas fa-list"></i> Danh mục</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Đơn hàng</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Người dùng</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> Về trang chủ</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </div>
        
        <!-- Main content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Quản lý Danh mục</h1>
                <?php if(!isset($edit_category)): ?>
                <button type="button" onclick="document.getElementById('addCategoryForm').style.display='block'" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Thêm danh mục
                </button>
                <?php endif; ?>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Form thêm/sửa danh mục -->
            <div class="card" id="addCategoryForm" style="<?php echo isset($edit_category) ? 'display:block;' : 'display:none;'; ?>">
                <div class="card-header">
                    <?php echo isset($edit_category) ? 'Sửa danh mục' : 'Thêm danh mục mới'; ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <?php if(isset($edit_category)): ?>
                            <input type="hidden" name="category_id" value="<?php echo $edit_category['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Tên danh mục *</label>
                                <input type="text" id="name" name="name" class="form-control" 
                                       value="<?php echo isset($edit_category) ? htmlspecialchars($edit_category['name']) : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="parent_id">Danh mục cha</label>
                                <select id="parent_id" name="parent_id" class="form-control">
                                    <option value="">-- Không có --</option>
                                    <?php foreach($parent_categories as $category): ?>
                                        <?php if(!isset($edit_category) || $edit_category['id'] != $category['id']): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                            <?php echo (isset($edit_category) && $edit_category['parent_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Mô tả</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo isset($edit_category) ? htmlspecialchars($edit_category['description']) : ''; ?></textarea>
                        </div>
                        
                        <div style="margin-top: 20px;">
                            <button type="submit" name="<?php echo isset($edit_category) ? 'update_category' : 'add_category'; ?>" class="btn btn-success">
                                <i class="fas fa-save"></i> <?php echo isset($edit_category) ? 'Cập nhật' : 'Thêm'; ?> Danh mục
                            </button>
                            <?php if(isset($edit_category)): ?>
                                <a href="categories.php" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Hủy
                                </a>
                            <?php else: ?>
                                <button type="button" onclick="document.getElementById('addCategoryForm').style.display='none'" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Hủy
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Danh sách danh mục -->
            <div class="card">
                <div class="card-header">Danh sách danh mục (<?php echo count($categories); ?>)</div>
                <div class="card-body">
                    <?php if(empty($categories)): ?>
                        <p style="text-align: center; color: #666; padding: 20px;">Chưa có danh mục nào</p>
                    <?php else: ?>
                        <ul class="category-tree">
                            <?php
                            function displayCategories($categories, $parent_id = null, $level = 0) {
                                $has_children = false;
                                foreach ($categories as $category) {
                                    if ($category['parent_id'] == $parent_id) {
                                        if (!$has_children) $has_children = true;
                                        echo '<li class="category-item">';
                                        echo '<div class="category-header">';
                                        echo '<div class="category-info">';
                                        echo '<strong>' . str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $level) . htmlspecialchars($category['name']) . '</strong>';
                                        if ($category['parent_name']) {
                                            echo '<div class="parent-category">Danh mục con của: ' . htmlspecialchars($category['parent_name']) . '</div>';
                                        }
                                        echo '</div>';
                                        echo '<div class="category-actions">';
                                        echo '<span class="product-count">' . $category['product_count'] . ' SP</span>';
                                        echo '<a href="categories.php?edit=' . $category['id'] . '" class="btn btn-primary btn-sm">';
                                        echo '<i class="fas fa-edit"></i>';
                                        echo '</a>';
                                        echo '<a href="categories.php?delete=' . $category['id'] . '" class="btn btn-danger btn-sm" ';
                                        echo 'onclick="return confirm(\'Bạn có chắc chắn muốn xóa danh mục này?\')">';
                                        echo '<i class="fas fa-trash"></i>';
                                        echo '</a>';
                                        echo '</div>';
                                        echo '</div>';
                                        
                                        // Hiển thị danh mục con
                                        echo '<ul class="sub-categories">';
                                        displayCategories($categories, $category['id'], $level + 1);
                                        echo '</ul>';
                                        
                                        echo '</li>';
                                    }
                                }
                            }
                            
                            displayCategories($categories);
                            ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tự động tạo slug từ tên danh mục
        document.getElementById('name')?.addEventListener('input', function() {
            const slug = this.value
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '');
        });
    </script>
</body>
</html>