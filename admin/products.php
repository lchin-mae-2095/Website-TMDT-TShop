<?php
// CHỈ dùng config và auth của admin
include '../includes/config.php';
include '../includes/auth.php';

// Chỉ cho phép admin truy cập
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Hàm tạo slug đơn giản (copy từ functions.php nếu cần)
function createSimpleSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text;
}

// Hàm upload ảnh sản phẩm
function uploadProductImage($file, $name_prefix) {
    $upload_dir = "../assets/anh/products/";
    
    // Tạo thư mục nếu chưa tồn tại
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Kiểm tra loại file
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowed_types)) {
        throw new Exception("Chỉ chấp nhận file ảnh (JPEG, PNG, GIF, WebP)");
    }
    
    // Kiểm tra kích thước file (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception("Kích thước file không được vượt quá 5MB");
    }
    
    // Tạo tên file mới
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = uniqid() . '_' . createSimpleSlug($name_prefix) . '.' . $file_extension;
    $file_path = $upload_dir . $file_name;
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        return $file_name;
    } else {
        throw new Exception("Có lỗi xảy ra khi upload file");
    }
}

// Xử lý thêm sản phẩm
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $slug = createSimpleSlug($name);
    $description = $_POST['description'];
    $price = $_POST['price'];
    $sale_price = $_POST['sale_price'] ?: NULL;
    $category_id = $_POST['category_id'];
    $stock = $_POST['stock'];
    $featured = isset($_POST['featured']) ? 1 : 0;
    $status = isset($_POST['status']) ? 1 : 0;
    
    // Xử lý upload ảnh
    $image_name = '';
    $image2_name = '';
    
    try {
        // Upload ảnh chính
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $image_name = uploadProductImage($_FILES['image'], $name);
        }
        
        // Upload ảnh phụ
        if (isset($_FILES['image2']) && $_FILES['image2']['error'] === UPLOAD_ERR_OK) {
            $image2_name = uploadProductImage($_FILES['image2'], $name . '_2');
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO products (name, slug, description, price, sale_price, category_id, stock, featured, status, image, image2) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$name, $slug, $description, $price, $sale_price, $category_id, $stock, $featured, $status, $image_name, $image2_name])) {
            $success = "Thêm sản phẩm thành công!";
        } else {
            $error = "Có lỗi xảy ra khi thêm sản phẩm!";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Xử lý xóa sản phẩm
if (isset($_GET['delete'])) {
    $product_id = $_GET['delete'];
    
    // Lấy thông tin ảnh để xóa file
    $img_stmt = $pdo->prepare("SELECT image, image2 FROM products WHERE id = ?");
    $img_stmt->execute([$product_id]);
    $product_imgs = $img_stmt->fetch();
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$product_id])) {
        // Xóa file ảnh nếu tồn tại
        if ($product_imgs['image'] && file_exists("../assets/anh/products/" . $product_imgs['image'])) {
            unlink("../assets/anh/products/" . $product_imgs['image']);
        }
        if ($product_imgs['image2'] && file_exists("../assets/anh/products/" . $product_imgs['image2'])) {
            unlink("../assets/anh/products/" . $product_imgs['image2']);
        }
        
        $success = "Xóa sản phẩm thành công!";
    } else {
        $error = "Có lỗi xảy ra khi xóa sản phẩm!";
    }
}

// Xử lý hiển thị form sửa sản phẩm
if (isset($_GET['edit'])) {
    $product_id = $_GET['edit'];
    $edit_stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $edit_stmt->execute([$product_id]);
    $edit_product = $edit_stmt->fetch();
}

// Xử lý cập nhật sản phẩm
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_product'])) {
    $product_id = $_POST['product_id'];
    $name = $_POST['name'];
    $slug = createSimpleSlug($name);
    $description = $_POST['description'];
    $price = $_POST['price'];
    $sale_price = $_POST['sale_price'] ?: NULL;
    $category_id = $_POST['category_id'];
    $stock = $_POST['stock'];
    $featured = isset($_POST['featured']) ? 1 : 0;
    $status = isset($_POST['status']) ? 1 : 0;
    
    // Lấy thông tin sản phẩm hiện tại
    $current_product = $pdo->prepare("SELECT image, image2 FROM products WHERE id = ?");
    $current_product->execute([$product_id]);
    $current = $current_product->fetch();
    
    $image_name = $current['image'];
    $image2_name = $current['image2'];
    
    try {
        // Upload ảnh chính mới (nếu có)
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // Xóa ảnh cũ nếu tồn tại
            if ($image_name && file_exists("../assets/anh/products/" . $image_name)) {
                unlink("../assets/anh/products/" . $image_name);
            }
            $image_name = uploadProductImage($_FILES['image'], $name);
        }
        
        // Upload ảnh phụ mới (nếu có)
        if (isset($_FILES['image2']) && $_FILES['image2']['error'] === UPLOAD_ERR_OK) {
            // Xóa ảnh phụ cũ nếu tồn tại
            if ($image2_name && file_exists("../assets/anh/products/" . $image2_name)) {
                unlink("../assets/anh/products/" . $image2_name);
            }
            $image2_name = uploadProductImage($_FILES['image2'], $name . '_2');
        }
        
        $stmt = $pdo->prepare("
            UPDATE products 
            SET name=?, slug=?, description=?, price=?, sale_price=?, category_id=?, stock=?, featured=?, status=?, image=?, image2=? 
            WHERE id=?
        ");
        
        if ($stmt->execute([$name, $slug, $description, $price, $sale_price, $category_id, $stock, $featured, $status, $image_name, $image2_name, $product_id])) {
            $success = "Cập nhật sản phẩm thành công!";
            unset($edit_product);
        } else {
            $error = "Có lỗi xảy ra khi cập nhật sản phẩm!";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Lấy danh sách sản phẩm
$stmt = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC
");
$products = $stmt->fetchAll();

// Lấy danh mục cho form
$categories_stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $categories_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý Sản phẩm - TShop Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/admin.css">
    <style>
        /* TẮT TOÀN BỘ ANIMATION VÀ TRANSITION */
        * {
            animation: none !important;
            transition: none !important;
            transform: none !important;
        }
        
        /* Tắt loading spinner */
        .fa-spin, .loading, .spinner {
            animation: none !important;
        }
        
        /* Đảm bảo không có hiệu ứng hover */
        .sidebar-menu a:hover {
            background: #34495e !important;
            transform: none !important;
        }
        
        .btn:hover {
            transform: none !important;
            box-shadow: none !important;
        }
    </style>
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
                <li><a href="products.php" class="active"><i class="fas fa-tshirt"></i> Sản phẩm</a></li>
                <li><a href="categories.php"><i class="fas fa-list"></i> Danh mục</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Đơn hàng</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Người dùng</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> Về trang chủ</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </div>
        
        <!-- Main content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Quản lý Sản phẩm</h1>
                <?php if(!isset($edit_product)): ?>
                <button type="button" onclick="document.getElementById('addProductForm').style.display='block'" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Thêm sản phẩm
                </button>
                <?php endif; ?>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Form thêm/sửa sản phẩm -->
            <div class="card" id="addProductForm" style="<?php echo isset($edit_product) ? 'display:block;' : 'display:none;'; ?>">
                <div class="card-header">
                    <?php echo isset($edit_product) ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới'; ?>
                </div>
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <?php if(isset($edit_product)): ?>
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Tên sản phẩm *</label>
                                <input type="text" id="name" name="name" class="form-control" 
                                       value="<?php echo isset($edit_product) ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="category_id">Danh mục *</label>
                                <select id="category_id" name="category_id" class="form-control" required>
                                    <option value="">Chọn danh mục</option>
                                    <?php foreach($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                            <?php echo (isset($edit_product) && $edit_product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Mô tả</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?php echo isset($edit_product) ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="price">Giá gốc *</label>
                                <input type="number" id="price" name="price" class="form-control" step="0.01" 
                                       value="<?php echo isset($edit_product) ? $edit_product['price'] : ''; ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="sale_price">Giá khuyến mãi</label>
                                <input type="number" id="sale_price" name="sale_price" class="form-control" step="0.01"
                                       value="<?php echo isset($edit_product) ? $edit_product['sale_price'] : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label for="stock">Số lượng *</label>
                                <input type="number" id="stock" name="stock" class="form-control" 
                                       value="<?php echo isset($edit_product) ? $edit_product['stock'] : ''; ?>" required>
                            </div>
                        </div>

                        <!-- Upload ảnh -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="image">Ảnh chính</label>
                                <input type="file" id="image" name="image" class="form-control" accept="image/*">
                                <?php if(isset($edit_product) && $edit_product['image']): ?>
                                    <div style="margin-top: 10px;">
                                        <img src="../assets/anh/products/<?php echo $edit_product['image']; ?>" 
                                             alt="Ảnh hiện tại" 
                                             style="max-width: 100px; border: 1px solid #ddd; padding: 5px; border-radius: 4px;">
                                        <br>
                                        <small><?php echo $edit_product['image']; ?></small>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="form-group">
                                <label for="image2">Ảnh phụ</label>
                                <input type="file" id="image2" name="image2" class="form-control" accept="image/*">
                                <?php if(isset($edit_product) && $edit_product['image2']): ?>
                                    <div style="margin-top: 10px;">
                                        <img src="../assets/anh/products/<?php echo $edit_product['image2']; ?>" 
                                             alt="Ảnh phụ hiện tại" 
                                             style="max-width: 100px; border: 1px solid #ddd; padding: 5px; border-radius: 4px;">
                                        <br>
                                        <small><?php echo $edit_product['image2']; ?></small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" id="featured" name="featured" value="1" 
                                       <?php echo (isset($edit_product) && $edit_product['featured']) ? 'checked' : ''; ?>>
                                <label for="featured">Sản phẩm nổi bật</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="status" name="status" value="1" 
                                       <?php echo !isset($edit_product) || (isset($edit_product) && $edit_product['status']) ? 'checked' : ''; ?>>
                                <label for="status">Hiển thị</label>
                            </div>
                        </div>
                        
                        <div style="margin-top: 20px;">
                            <button type="submit" name="<?php echo isset($edit_product) ? 'update_product' : 'add_product'; ?>" class="btn btn-success">
                                <i class="fas fa-save"></i> <?php echo isset($edit_product) ? 'Cập nhật' : 'Thêm'; ?> Sản phẩm
                            </button>
                            <?php if(isset($edit_product)): ?>
                                <a href="products.php" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Hủy
                                </a>
                            <?php else: ?>
                                <button type="button" onclick="document.getElementById('addProductForm').style.display='none'" class="btn btn-danger">
                                    <i class="fas fa-times"></i> Hủy
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Danh sách sản phẩm -->
            <div class="card">
                <div class="card-header">Danh sách sản phẩm (<?php echo count($products); ?>)</div>
                <div class="card-body">
                    <?php if(empty($products)): ?>
                        <p style="text-align: center; color: #666; padding: 20px;">Chưa có sản phẩm nào</p>
                    <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Hình ảnh</th>
                                <th>Tên sản phẩm</th>
                                <th>Danh mục</th>
                                <th>Giá</th>
                                <th>Tồn kho</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($products as $product): ?>
                            <tr>
                                <td><?php echo $product['id']; ?></td>
                                <td>
                                    <?php if($product['image']): ?>
                                        <img src="../assets/anh/products/<?php echo $product['image']; ?>" 
                                             alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;"
                                             onerror="this.src='../assets/anh/products/default.jpg'">
                                    <?php else: ?>
                                        <div style="width: 50px; height: 50px; background: #f8f9fa; border: 1px solid #ddd; border-radius: 4px; display: flex; align-items: center; justify-content: center;">
                                            <i class="fas fa-image" style="color: #6c757d;"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                    <?php if($product['featured']): ?>
                                        <span class="badge badge-warning">Nổi bật</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                <td>
                                    <?php if($product['sale_price']): ?>
                                        <span style="text-decoration: line-through; color: #999;">
                                            <?php echo number_format($product['price'], 0, ',', '.'); ?>đ
                                        </span>
                                        <br>
                                        <span style="color: #e74c3c; font-weight: bold;">
                                            <?php echo number_format($product['sale_price'], 0, ',', '.'); ?>đ
                                        </span>
                                    <?php else: ?>
                                        <?php echo number_format($product['price'], 0, ',', '.'); ?>đ
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $product['stock']; ?></td>
                                <td>
                                    <span class="badge <?php echo $product['status'] ? 'badge-success' : 'badge-danger'; ?>">
                                        <?php echo $product['status'] ? 'Hiển thị' : 'Ẩn'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="products.php?edit=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="products.php?delete=<?php echo $product['id']; ?>" class="btn btn-danger btn-sm" 
                                       onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Tự động tạo slug từ tên sản phẩm
    document.addEventListener('DOMContentLoaded', function() {
        const nameInput = document.getElementById('name');
        if (nameInput) {
            nameInput.addEventListener('input', function() {
                // Chỉ xử lý khi có giá trị
                if (this.value.trim() === '') return;
                
                const slug = this.value
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/-+/g, '-')
                    .replace(/^-|-$/g, '');
                
                console.log('Generated slug:', slug); // Debug
            });
        }
    });
    </script>
</body>
</html>