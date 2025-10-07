<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';

// Chỉ cho phép người dùng đã đăng nhập truy cập giỏ hàng
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Xử lý thêm vào giỏ hàng
if (isset($_POST['add_to_cart'])) {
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
    
    header("Location: cart.php");
    exit();
}

// Xử lý cập nhật giỏ hàng
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_id => $quantity) {
        if ($quantity <= 0) {
            // Xóa sản phẩm nếu số lượng <= 0
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
        } else {
            // Cập nhật số lượng
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$quantity, $cart_id, $user_id]);
        }
    }
    $success = "Đã cập nhật giỏ hàng!";
}

// Xử lý xóa sản phẩm
if (isset($_POST['remove_item'])) {
    $cart_id = $_POST['cart_id'];
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    $success = "Đã xóa sản phẩm khỏi giỏ hàng!";
}

// Xử lý xóa toàn bộ giỏ hàng
if (isset($_POST['clear_cart'])) {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $success = "Đã xóa toàn bộ giỏ hàng!";
}

// Lấy thông tin giỏ hàng
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.sale_price, p.image, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

// Tính tổng tiền
$total_amount = 0;
$total_items = 0;
foreach ($cart_items as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $total_amount += $price * $item['quantity'];
    $total_items += $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Giỏ Hàng - TShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .product-info img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .cart-table th,
        .cart-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        .cart-table th {
            background: #f8f9fa;
            font-weight: bold;
        }
        
        .quantity-input {
            width: 70px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-align: center;
        }
        
        .remove-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .remove-btn:hover {
            background: #c0392b;
        }
        
        .cart-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        
        .cart-summary {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-top: 30px;
        }
        
        .summary-title {
            margin-bottom: 20px;
            color: #2c3e50;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #ddd;
        }
        
        .summary-total {
            font-weight: bold;
            font-size: 18px;
            color: #e74c3c;
            border-bottom: none;
        }
        
        .btn-checkout {
            background: #27ae60;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            text-align: center;
            display: block;
            margin-top: 20px;
            text-decoration: none;
        }
        
        .btn-checkout:hover {
            background: #219a52;
        }
        
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .empty-cart i {
            font-size: 80px;
            color: #bdc3c7;
            margin-bottom: 20px;
        }
        
        .btn-shopping {
            background: #3498db;
            color: white;
            padding: 12px 25px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-top: 20px;
        }
.product-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.product-info img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.product-name {
    font-weight: 600;
    color: #333;
    margin-bottom: 5px;
}

.product-stock {
    color: #666;
    font-size: 12px;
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
                        <span><?php echo $total_items; ?> sản phẩm - <?php echo formatPrice($total_amount); ?></span>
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
            </ul>
        </div>
    </nav>

    <div class="container">
        <div class="breadcrumb">
            <a href="../index.php">Trang chủ</a> / Giỏ hàng
        </div>
        
        <h1 class="page-title">GIỎ HÀNG CỦA BẠN</h1>
        
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Giỏ hàng của bạn đang trống</h3>
                <p>Hãy mua sắm và thêm sản phẩm vào giỏ hàng!</p>
                <a href="../index.php" class="btn btn-shopping">TIẾP TỤC MUA SẮM</a>
            </div>
        <?php else: ?>
            <form method="POST" action="" class="cart-container">
                <div class="cart-items">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>SẢN PHẨM</th>
                                <th>GIÁ</th>
                                <th>SỐ LƯỢNG</th>
                                <th>TỔNG</th>
                                <th>THAO TÁC</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cart_items as $item): ?>
                                <?php 
                                $price = $item['sale_price'] ?: $item['price'];
                                $subtotal = $price * $item['quantity'];
                                ?>
                                <tr>
                                    <td>
                                        <?php if(!empty($item['image'])): ?>
                                                <img src="../assets/anh/products/<?php echo $item['image']; ?>" 
                                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                     class="product-image">
                                                  <?php else: ?>
                                                    <img src="https://via.placeholder.com/80" 
                                                     alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                                     class="product-image">
                                                        <?php endif; ?>
                                                         <div>
                                                      <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                                      <div class="product-stock">Còn lại: <?php echo $item['stock']; ?> sản phẩm</div>
                                              </div>
                                        </div>
                                    </td>
                                    <td class="product-price"><?php echo formatPrice($price); ?></td>
                                    <td>
                                        <input type="number" 
                                               name="quantity[<?php echo $item['id']; ?>]" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="1" 
                                               max="<?php echo $item['stock']; ?>"
                                               class="quantity-input">
                                    </td>
                                    <td class="product-price"><?php echo formatPrice($subtotal); ?></td>
                                    <td>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="cart_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" name="remove_item" class="remove-btn" onclick="return confirm('Bạn có chắc muốn xóa sản phẩm này?')">
                                                <i class="fas fa-trash"></i> Xóa
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="cart-actions">
                        <a href="../index.php" class="btn btn-continue">
                            <i class="fas fa-arrow-left"></i> TIẾP TỤC MUA SẮM
                        </a>
                        <div>
                            <button type="submit" name="update_cart" class="btn btn-update">
                                <i class="fas fa-sync"></i> CẬP NHẬT GIỎ HÀNG
                            </button>
                            <button type="submit" name="clear_cart" class="btn btn-clear" onclick="return confirm('Bạn có chắc muốn xóa toàn bộ giỏ hàng?')">
                                <i class="fas fa-trash"></i> XÓA GIỎ HÀNG
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="cart-summary">
                    <h3 class="summary-title">TÓM TẮT ĐƠN HÀNG</h3>
                    
                    <div class="summary-row">
                        <span>Tạm tính:</span>
                        <span><?php echo formatPrice($total_amount); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Phí vận chuyển:</span>
                        <span>Miễn phí</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Giảm giá:</span>
                        <span>0đ</span>
                    </div>
                    
                    <div class="summary-row summary-total">
                        <span>Tổng cộng:</span>
                        <span><?php echo formatPrice($total_amount); ?></span>
                    </div>
                    
                    <a href="checkout.php" class="btn btn-checkout">
                        <i class="fas fa-credit-card"></i> THANH TOÁN NGAY
                    </a>
                    
                    <div class="alert alert-info" style="margin-top: 20px;">
                        <i class="fas fa-info-circle"></i> 
                        Miễn phí vận chuyển cho đơn hàng từ 500.000đ
                    </div>
                </div>
            </form>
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
        // Cập nhật số lượng real-time
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                // Tự động submit form khi thay đổi số lượng
                this.form.submit();
            });
        });
        
        // Hiển thị thông báo khi cập nhật
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('updated')) {
            alert('Đã cập nhật giỏ hàng!');
        }
    </script>
</body>
</html>