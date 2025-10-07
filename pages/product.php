<?php
include '../includes/config.php';
include '../includes/functions.php';

// Xử lý thêm vào giỏ hàng
if (isset($_POST['add_to_cart'])) {
    // Kiểm tra đăng nhập
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
    $user_id = $_SESSION['user_id'];
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    // Kiểm tra sản phẩm đã có trong giỏ hàng chưa
    $check_stmt = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $check_stmt->execute([$user_id, $product_id]);
    $existing_item = $check_stmt->fetch();
    
    if ($existing_item) {
        // Cập nhật số lượng
        $new_quantity = $existing_item['quantity'] + $quantity;
        $update_stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $update_stmt->execute([$new_quantity, $existing_item['id']]);
    } else {
        // Thêm mới vào giỏ hàng
        $insert_stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $insert_stmt->execute([$user_id, $product_id, $quantity]);
    }
    
    header("Location: product.php?id=" . $product_id . "&added_to_cart=true");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: ../index.php");
    exit();
}

$product_id = $_GET['id'];
$product = getProductById($product_id);

if (!$product) {
    header("Location: ../index.php");
    exit();
}

// Lấy danh mục cho navigation
$stmt = $pdo->prepare("SELECT * FROM categories WHERE parent_id IS NULL");
$stmt->execute();
$categories = $stmt->fetchAll();

// Lấy sản phẩm liên quan
$stmt = $pdo->prepare("
    SELECT * FROM products 
    WHERE category_id = ? AND id != ? AND status = 1 
    ORDER BY RAND() 
    LIMIT 4
");
$stmt->execute([$product['category_id'], $product_id]);
$related_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $product['name']; ?> - TShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* CSS CHO TRANG CHI TIẾT SẢN PHẨM */
        .product-detail-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }

        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
        }

        .product-image {
            text-align: center;
        }

        .product-image img {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .product-info {
            padding: 20px 0;
        }

        .product-title {
            font-size: 28px;
            color: #2c3e50;
            margin-bottom: 15px;
            font-weight: bold;
        }

        .product-price {
            font-size: 24px;
            margin-bottom: 20px;
        }

        .product-price .original-price {
            text-decoration: line-through;
            color: #999;
            font-size: 18px;
            margin-right: 10px;
        }

        .product-price .sale-price {
            color: #e74c3c;
            font-weight: bold;
        }

        .product-description {
            color: #555;
            line-height: 1.6;
            margin-bottom: 25px;
            font-size: 16px;
        }

        .add-to-cart-form {
            margin: 30px 0;
        }

        .add-to-cart-form label {
            font-weight: bold;
            color: #333;
            display: block;
            margin-bottom: 10px;
        }

        .quantity-input {
            width: 80px;
            text-align: center;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 15px;
            display: block;
        }

        .add-to-cart-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 18px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .add-to-cart-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }

        .product-meta {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .meta-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .meta-item:last-child {
            border-bottom: none;
        }

        .meta-label {
            font-weight: bold;
            color: #333;
        }

        .meta-value {
            color: #666;
        }

        .stock-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }

        .in-stock {
            background: #d4edda;
            color: #155724;
        }

        .out-of-stock {
            background: #f8d7da;
            color: #721c24;
        }

        /* Related products */
        .related-products {
            margin-top: 50px;
        }

        .related-title {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 3px solid #e74c3c;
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

        .product-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .product-card .product-name {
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

        .product-card .product-price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 15px;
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

        /* Breadcrumb */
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

        /* Responsive */
        @media (max-width: 768px) {
            .product-detail {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
            }
            
            .product-image img {
                height: 300px;
            }
            
            .product-title {
                font-size: 24px;
            }
            
            .add-to-cart-btn {
                padding: 12px 20px;
                font-size: 16px;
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
                // Hiển thị số lượng sản phẩm trong giỏ hàng
                if(isset($_SESSION['user_id'])) {
                   $user_id = $_SESSION['user_id'];
                   $cart_stmt = $pdo->prepare("SELECT SUM(quantity) as total_items, SUM(quantity * (CASE WHEN p.sale_price IS NOT NULL THEN p.sale_price ELSE p.price END)) as total_amount FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
                   $cart_stmt->execute([$user_id]);
                   $cart_data = $cart_stmt->fetch();
                   $total_items = $cart_data['total_items'] ?? 0;
                   $total_amount = $cart_data['total_amount'] ?? 0;
                } else {
                   $total_items = 0;
                   $total_amount = 0;
                }
                echo $total_items . ' sản phẩm - ' . number_format($total_amount, 0, ',', '.') . 'đ';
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
                <?php foreach($categories as $category): ?>
                <li><a href="category.php?id=<?php echo $category['id']; ?>"><?php echo strtoupper($category['name']); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>

    <div class="product-detail-container">
        <div class="breadcrumb">
            <a href="../index.php">Trang chủ</a> / 
            <a href="category.php?id=<?php echo $product['category_id']; ?>"><?php echo $product['category_name']; ?></a> / 
            <?php echo $product['name']; ?>
        </div>
        
        <div class="product-detail">
            <div class="product-image">
                <?php 
                // DEBUG CHI TIẾT
                $image_filename = $product['image'];
                $image_path = "../assets/anh/products/" . $image_filename;
                $image_exists = file_exists($image_path);
                
                echo "<!-- ======= DEBUG INFO ======= -->";
                echo "<!-- Product ID: " . $product['id'] . " -->";
                echo "<!-- Image filename: " . $image_filename . " -->"; 
                echo "<!-- Full path: " . $image_path . " -->";
                echo "<!-- File exists: " . ($image_exists ? 'YES' : 'NO') . " -->";
                echo "<!-- ========================== -->";
                
                if(!empty($image_filename) && $image_exists): ?>
                    <img src="../assets/anh/products/<?php echo $image_filename; ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                <?php else: ?>
                    <img src="https://via.placeholder.com/400?text=No+Image" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <div style="background: #ffebee; color: #c62828; padding: 10px; border-radius: 5px; margin-top: 10px;">
                        <strong>Lỗi hiển thị ảnh:</strong><br>
                        File: <?php echo $image_filename ?: 'Không có tên file'; ?><br>
                        Tồn tại: <?php echo $image_exists ? 'CÓ' : 'KHÔNG'; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="product-info">
                <h1 class="product-title"><?php echo $product['name']; ?></h1>
                
                <div class="product-price">
                    <?php if($product['sale_price']): ?>
                        <span class="original-price"><?php echo formatPrice($product['price']); ?></span>
                        <span class="sale-price"><?php echo formatPrice($product['sale_price']); ?></span>
                    <?php else: ?>
                        <span class="sale-price"><?php echo formatPrice($product['price']); ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="product-description">
                    <?php echo $product['description'] ?: 'Sản phẩm chất lượng cao từ TShop. Thiết kế thời trang, chất liệu tốt, phù hợp với nhiều dịp.'; ?>
                </div>
                
                <div class="add-to-cart-form">
                    <label for="quantity">Số lượng:</label>
                    <input type="number" class="quantity-input" id="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                    <button type="button" class="add-to-cart-btn" data-product-id="<?php echo $product['id']; ?>">
                        <i class="fas fa-shopping-cart"></i> Thêm vào giỏ hàng
                    </button>
                </div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <span class="meta-label">Mã sản phẩm:</span>
                        <span class="meta-value">#<?php echo $product['id']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Tình trạng:</span>
                        <span class="meta-value">
                            <span class="stock-status <?php echo $product['stock'] > 0 ? 'in-stock' : 'out-of-stock'; ?>">
                                <?php echo $product['stock'] > 0 ? 'Còn hàng (' . $product['stock'] . ')' : 'Hết hàng'; ?>
                            </span>
                        </span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Danh mục:</span>
                        <span class="meta-value"><?php echo $product['category_name']; ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Ngày thêm:</span>
                        <span class="meta-value"><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if($related_products): ?>
        <div class="related-products">
            <h3 class="related-title">SẢN PHẨM LIÊN QUAN</h3>
            <div class="products-grid">
                <?php foreach($related_products as $related): ?>
                <div class="product-card">
                    <?php if(!empty($related['image'])): ?>
                        <img src="../assets/anh/products/<?php echo $related['image']; ?>" 
                             alt="<?php echo htmlspecialchars($related['name']); ?>">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/200" 
                             alt="<?php echo htmlspecialchars($related['name']); ?>">
                    <?php endif; ?>
                    <div class="product-name"><?php echo htmlspecialchars($related['name']); ?></div>
                    <div class="product-price">
                        <?php echo formatPrice($related['sale_price'] ?: $related['price']); ?>
                    </div>
                    <a href="product.php?id=<?php echo $related['id']; ?>" class="view-detail-btn">
                        <i class="fas fa-eye"></i> Xem chi tiết
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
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

    <script>
        // Xử lý thêm vào giỏ hàng
        document.querySelector('.add-to-cart-btn').addEventListener('click', function() {
            const productId = this.getAttribute('data-product-id');
            const quantityInput = document.querySelector('.quantity-input');
            const quantity = quantityInput ? quantityInput.value : 1;
            
            console.log('Thêm vào giỏ hàng:', productId, 'Số lượng:', quantity);
            
            // Kiểm tra số lượng hợp lệ
            if (quantity < 1) {
                alert('Số lượng phải lớn hơn 0');
                return;
            }
            
            // Tạo form ẩn để submit
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = ''; // Submit đến cùng trang
            
            // Thêm các input ẩn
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
            
            // Thêm các input vào form
            form.appendChild(productIdInput);
            form.appendChild(quantityInputHidden);
            form.appendChild(addToCartInput);
            
            // Thêm form vào body và submit
            document.body.appendChild(form);
            console.log('Submitting form...');
            form.submit();
        });

        // Hiển thị thông báo khi thêm vào giỏ hàng thành công
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('added_to_cart')) {
            alert('✅ Đã thêm sản phẩm vào giỏ hàng thành công!');
            // Xóa param để không hiển thị lại khi refresh
            const newUrl = window.location.pathname + '?id=' + <?php echo $product_id; ?>;
            window.history.replaceState({}, document.title, newUrl);
        }
        
        // Xử lý số lượng (tùy chọn - thêm nút + -)
        const quantityInput = document.querySelector('.quantity-input');
        if (quantityInput) {
            // Tạo container cho nút + -
            const quantityContainer = document.createElement('div');
            quantityContainer.className = 'quantity-controls';
            quantityContainer.style.display = 'flex';
            quantityContainer.style.alignItems = 'center';
            quantityContainer.style.gap = '10px';
            quantityContainer.style.marginBottom = '15px';
            
            // Tạo nút -
            const minusBtn = document.createElement('button');
            minusBtn.type = 'button';
            minusBtn.className = 'quantity-btn';
            minusBtn.innerHTML = '<i class="fas fa-minus"></i>';
            minusBtn.style.width = '35px';
            minusBtn.style.height = '35px';
            minusBtn.style.border = '2px solid #ddd';
            minusBtn.style.background = 'white';
            minusBtn.style.borderRadius = '50%';
            minusBtn.style.cursor = 'pointer';
            
            // Tạo nút +
            const plusBtn = document.createElement('button');
            plusBtn.type = 'button';
            plusBtn.className = 'quantity-btn';
            plusBtn.innerHTML = '<i class="fas fa-plus"></i>';
            plusBtn.style.width = '35px';
            plusBtn.style.height = '35px';
            plusBtn.style.border = '2px solid #ddd';
            plusBtn.style.background = 'white';
            plusBtn.style.borderRadius = '50%';
            plusBtn.style.cursor = 'pointer';
            
            // Đặt style cho input
            quantityInput.style.width = '60px';
            quantityInput.style.textAlign = 'center';
            
            // Wrap input với các nút
            quantityInput.parentNode.insertBefore(quantityContainer, quantityInput);
            quantityContainer.appendChild(minusBtn);
            quantityContainer.appendChild(quantityInput);
            quantityContainer.appendChild(plusBtn);
            
            // Xử lý sự kiện nút +
            plusBtn.addEventListener('click', function() {
                const max = parseInt(quantityInput.max) || 999;
                let value = parseInt(quantityInput.value) || 1;
                if (value < max) {
                    quantityInput.value = value + 1;
                }
            });
            
            // Xử lý sự kiện nút -
            minusBtn.addEventListener('click', function() {
                const min = parseInt(quantityInput.min) || 1;
                let value = parseInt(quantityInput.value) || 1;
                if (value > min) {
                    quantityInput.value = value - 1;
                }
            });
        }
    </script>
</body>
</html>