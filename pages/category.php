<?php
include '../includes/config.php';
include '../includes/functions.php';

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

// Lấy sản phẩm theo danh mục
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = ? AND p.status = 1 
    ORDER BY p.created_at DESC
");
$stmt->execute([$category_id]);
$products = $stmt->fetchAll();

// Lấy danh mục cho sidebar
$stmt = $pdo->prepare("SELECT * FROM categories WHERE parent_id IS NULL");
$stmt->execute();
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $category['name']; ?> - TShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
<style>
    /* ===== CSS CHO TRANG DANH MỤC ===== */

.main-container {
    display: flex;
    max-width: 1200px;
    margin: 20px auto;
    padding: 0 20px;
    gap: 30px;
}

.sidebar {
    width: 250px;
    flex-shrink: 0;
}

.products-section {
    flex: 1;
}

.sidebar-box {
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    overflow: hidden;
}

.sidebar-title {
    background: #e74c3c;
    color: white;
    padding: 15px;
    font-weight: bold;
    font-size: 16px;
}

.sidebar-content {
    padding: 15px;
}

.category-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.category-list li {
    margin-bottom: 8px;
}

.category-list a {
    color: #333;
    text-decoration: none;
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f0;
    transition: color 0.3s;
}

.category-list a:hover {
    color: #e74c3c;
}

.category-list span {
    background: #f8f9fa;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 12px;
    color: #666;
}

.breadcrumb {
    background: white;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.breadcrumb a {
    color: #e74c3c;
    text-decoration: none;
}

.category-header {
    background: white;
    padding: 30px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    text-align: center;
}

.category-title {
    color: #e74c3c;
    font-size: 28px;
    margin-bottom: 10px;
}

.category-description {
    color: #666;
    font-size: 16px;
    line-height: 1.6;
}

.section-title {
    color: #333;
    font-size: 22px;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 2px solid #e74c3c;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 25px;
    margin-bottom: 40px;
}

.product-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s, box-shadow 0.3s;
    text-align: center;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.product-image img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    border-radius: 8px;
    margin-bottom: 15px;
}

.product-name {
    font-weight: 600;
    color: #333;
    margin-bottom: 10px;
    font-size: 16px;
    height: 40px;
    overflow: hidden;
    display: block;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.product-price {
    color: #e74c3c;
    font-weight: bold;
    font-size: 18px;
    margin-bottom: 15px;
}

.add-to-cart {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 5px;
    cursor: pointer;
    width: 100%;
    font-size: 14px;
    transition: all 0.3s ease;
    border: 2px solid #e74c3c;
    font-weight: 600;
}

.add-to-cart:hover {
    background: #c0392b;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
}

.empty-products {
    text-align: center;
    padding: 60px 20px;
    color: #666;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.empty-products i {
    font-size: 64px;
    color: #bdc3c7;
    margin-bottom: 20px;
}

.view-detail-btn {
    display: block;
    background: #3498db;
    color: white;
    text-align: center;
    padding: 8px 15px;
    border-radius: 5px;
    text-decoration: none;
    margin-top: 10px;
    font-size: 14px;
    transition: all 0.3s ease;
    border: 2px solid #3498db;
}

.view-detail-btn:hover {
    background: #2980b9;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
}

/* Stock status */
.stock-status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
}

.stock-status.in-stock {
    background: #d4edda;
    color: #155724;
}

.stock-status.out-of-stock {
    background: #f8d7da;
    color: #721c24;
}

/* Price styling */
.original-price {
    text-decoration: line-through;
    color: #999;
    font-size: 14px;
}

.sale-price {
    color: #e74c3c;
    font-weight: bold;
    font-size: 18px;
}

.current-price {
    color: #e74c3c;
    font-weight: bold;
    font-size: 18px;
}

/* Quantity selector */
.quantity-selector {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 15px 0;
}

.quantity-btn {
    width: 35px;
    height: 35px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.3s;
}

.quantity-btn:hover {
    background: #f8f9fa;
    border-color: #3498db;
}

.quantity-input {
    width: 60px;
    text-align: center;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 16px;
}

/* Responsive */
@media (max-width: 768px) {
    .main-container {
        flex-direction: column;
        padding: 0 15px;
    }
    
    .sidebar {
        width: 100%;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 15px;
    }
}
</style>
</head>
<body>
    <!-- Top bar -->
    <div class="top-bar">
        <div class="top-bar-container">
            <div class="top-bar-left">
                <a href="#"><i class="fas fa-phone"></i> Hotline mua hàng: 0352086239 (8:30-21:30, Tất cả các ngày trong tuần)</a>
            </div>
            <div class="top-bar-right">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <div class="user-info">
                        <span>Xin chào, <?php echo $_SESSION['full_name'] ?? $_SESSION['username']; ?></span>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                            <a href="../admin/dashboard.php"><i class="fas fa-cog"></i> Quản trị</a>
                        <?php endif; ?>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                    </div>
                <?php else: ?>
                    <a href="login.php"><i class="fas fa-user"></i> Tài khoản</a>
                    <a href="#"><i class="fas fa-heart"></i> Yêu thích</a>
                    <a href="cart.php"><i class="fas fa-shopping-cart"></i> Giỏ hàng</a>
                    <a href="login.php"><i class="fas fa-sign-in-alt"></i> Đăng nhập</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Header -->
    <header>
        <div class="header-container">
            <div class="logo">TShop Fashion</div>
            <div class="search-cart">
                <form method="GET" action="pages/search.php" class="search-box">
                    <input type="text" name="q" placeholder="Tìm kiếm sản phẩm...">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
                <div class="cart-btn">
                    <a href="cart.php" style="color: inherit; text-decoration: none; display: flex; align-items: center; gap: 5px;">
                        <i class="fas fa-shopping-cart"></i>
                        <span>
                            <?php 
                            if(isset($_SESSION['user_id'])) {
                                $user_id = $_SESSION['user_id'];
                                $cart_stmt = $pdo->prepare("SELECT SUM(quantity) as total_items FROM cart WHERE user_id = ?");
                                $cart_stmt->execute([$user_id]);
                                $cart_data = $cart_stmt->fetch();
                                $total_items = $cart_data['total_items'] ?? 0;
                            } else {
                                $total_items = 0;
                            }
                            echo $total_items . ' sản phẩm';
                            ?>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Navigation -->
    <nav>
        <div class="nav-container">
            <ul class="main-menu">
                <li><a href="../index.php">TRANG CHỦ</a></li>
                <li><a href="order_history.php">LỊCH SỬ ĐƠN HÀNG</a></li>
                <?php foreach($categories as $cat): ?>
                <li><a href="category.php?id=<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $category_id ? 'style="background: #c0392b;"' : ''; ?>>
                    <?php echo strtoupper($cat['name']); ?>
                </a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>
    
    <!-- Main content -->
    <div class="main-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-box">
                <div class="sidebar-title">DANH MỤC</div>
                <div class="sidebar-content">
                    <ul class="category-list">
                        <?php foreach($categories as $cat): ?>
                        <li>
                            <a href="category.php?id=<?php echo $cat['id']; ?>">
                                <?php echo $cat['name']; ?> 
                                <span>(<?php 
                                    $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ? AND status = 1");
                                    $count_stmt->execute([$cat['id']]);
                                    $count = $count_stmt->fetch()['count'];
                                    echo $count;
                                ?>)</span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Products section -->
        <div class="products-section">
            <div class="breadcrumb">
                <a href="../index.php">Trang chủ</a> / <?php echo $category['name']; ?>
            </div>
            
            <div class="category-header">
                <h1 class="category-title"><?php echo $category['name']; ?></h1>
                <p class="category-description">
                    <?php echo $category['description'] ?: 'Khám phá các sản phẩm ' . $category['name'] . ' chất lượng cao tại TShop'; ?>
                </p>
            </div>
            
            <h3 class="section-title">SẢN PHẨM (<?php echo count($products); ?>)</h3>
            
            <?php if(empty($products)): ?>
                <div class="empty-products">
                    <i class="fas fa-box-open"></i>
                    <h3>Không có sản phẩm nào trong danh mục này</h3>
                    <p>Hãy quay lại sau để xem các sản phẩm mới!</p>
                </div>
            <?php else: ?>
                <div class="products-grid">
                    <?php foreach($products as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if(!empty($product['image'])): ?>
                                <img src="../assets/anh/products/<?php echo $product['image']; ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <img src="https://via.placeholder.com/200" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php endif; ?>
                        </div>
                        <div class="product-name"><?php echo $product['name']; ?></div>
                        <div class="product-price">
                            <?php if($product['sale_price']): ?>
                                <span class="original-price"><?php echo formatPrice($product['price']); ?></span>
                                <span class="sale-price"><?php echo formatPrice($product['sale_price']); ?></span>
                            <?php else: ?>
                                <span class="current-price"><?php echo formatPrice($product['price']); ?></span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="quantity-selector">
                            <button class="quantity-btn minus">-</button>
                            <input type="number" class="quantity-input" value="1" min="1" max="<?php echo $product['stock']; ?>">
                            <button class="quantity-btn plus">+</button>
                        </div>
                        
                        <button class="add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                            <i class="fas fa-shopping-cart"></i> Thêm vào giỏ hàng
                        </button>
                        <a href="product.php?id=<?php echo $product['id']; ?>" class="view-detail-btn">
                            <i class="fas fa-eye"></i> Xem chi tiết
                        </a>
                        
                        <div style="margin-top: 10px; text-align: center;">
                            <span class="stock-status <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                <?php echo $product['stock'] > 0 ? '✓ Còn hàng' : '✗ Hết hàng'; ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Footer -->
    <footer>
        <div class="footer-container">
            <div class="footer-column">
                <h4>THÔNG TIN</h4>
                <ul class="footer-links">
                    <li><a href="#">Về chúng tôi</a></li>
                    <li><a href="#">Thông tin giao hàng</a></li>
                    <li><a href="#">Chính sách bảo mật</a></li>
                    <li><a href="#">Điều khoản sử dụng</a></li>
                </ul>
            </div>
            
            <div class="footer-column">
                <h4>CHĂM SÓC KHÁCH HÀNG</h4>
                <ul class="footer-links">
                    <li><a href="#">Liên hệ</a></li>
                    <li><a href="#">Trả hàng</a></li>
                    <li><a href="#">Sơ đồ trang</a></li>
                </ul>
            </div>
            
            <div class="footer-column">
                <h4>CHỨC NĂNG KHÁC</h4>
                <ul class="footer-links">
                    <li><a href="#">Thương hiệu</a></li>
                    <li><a href="#">Phiếu quà tặng</a></li>
                    <li><a href="#">Đại lý</a></li>
                    <li><a href="#">Khuyến mãi</a></li>
                </ul>
            </div>
            
            <div class="footer-column">
                <h4>TÀI KHOẢN CỦA TÔI</h4>
                <ul class="footer-links">
                    <li><a href="login.php">Tài khoản của tôi</a></li>
                    <li><a href="#">Lịch sử đơn hàng</a></li>
                    <li><a href="#">Danh sách yêu thích</a></li>
                    <li><a href="#">Thư thông báo</a></li>
                </ul>
            </div>
        </div>
        
        <div class="copyright">
            Lê Bá Chiến © 2025 AKA C Khôngg Sủiii
        </div>
    </footer>

    <!-- DEBUG SECTION -->
    <div style="background: #f8f9fa; padding: 15px; margin: 20px; border-radius: 5px; font-size: 12px; border-left: 4px solid #e74c3c;">
        <strong>DEBUG INFO:</strong><br>
        <?php
        if(!empty($products)) {
            $sample_product = $products[0];
            echo "Sample Product: " . $sample_product['name'] . "<br>";
            echo "Image: " . $sample_product['image'] . "<br>";
            $image_path = "../assets/anh/products/" . $sample_product['image'];
            echo "Path: " . $image_path . "<br>";
            echo "Exists: " . (file_exists($image_path) ? '✅ YES' : '❌ NO') . "<br>";
            
            // Test direct URL
            echo "Direct URL: http://" . $_SERVER['HTTP_HOST'] . "/tshop/assets/anh/products/" . $sample_product['image'];
        } else {
            echo "No products found in this category";
        }
        ?>
    </div>

<script>
// Xử lý thêm vào giỏ hàng
document.querySelectorAll('.add-to-cart').forEach(button => {
    button.addEventListener('click', function() {
        const productId = this.getAttribute('data-product-id');
        const productCard = this.closest('.product-card');
        const quantityInput = productCard.querySelector('.quantity-input');
        const quantity = quantityInput ? parseInt(quantityInput.value) : 1;
        
        // Tạo form ẩn để submit
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = ''; // Submit đến cùng trang
        
        const productIdInput = document.createElement('input');
        productIdInput.type = 'hidden';
        productIdInput.name = 'product_id';
        productIdInput.value = productId;
        
        const quantityInputHidden = document.createElement('input');
        quantityInputHidden.type = 'hidden';
        quantityInputHidden.name = 'quantity';
        quantityInputHidden.value = quantity;
        
        const addToCartInput = document.createElement('input');
        addToCartInput.type = 'hidden';
        addToCartInput.name = 'add_to_cart';
        addToCartInput.value = '1';
        
        form.appendChild(productIdInput);
        form.appendChild(quantityInputHidden);
        form.appendChild(addToCartInput);
        document.body.appendChild(form);
        
        // Hiệu ứng visual
        const originalText = this.innerHTML;
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang thêm...';
        this.disabled = true;
        
        // Submit form
        form.submit();
    });
});

// Xử lý số lượng
document.querySelectorAll('.quantity-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const input = this.closest('.quantity-selector').querySelector('.quantity-input');
        let value = parseInt(input.value);
        
        if (this.classList.contains('plus')) {
            value = Math.min(value + 1, parseInt(input.max));
        } else if (this.classList.contains('minus')) {
            value = Math.max(value - 1, parseInt(input.min));
        }
        
        input.value = value;
    });
});
</script>
</body>
</html>