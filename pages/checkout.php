<?php
// KHỞI TẠO SESSION TRƯỚC KHI SỬ DỤNG
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';

// Chỉ cho phép người dùng đã đăng nhập
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Lấy thông tin user
$user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();

// Lấy giỏ hàng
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
foreach ($cart_items as $item) {
    $price = $item['sale_price'] ?: $item['price'];
    $total_amount += $price * $item['quantity'];
}

// Xử lý thanh toán
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($cart_items)) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $shipping_address = trim($_POST['shipping_address']);
    $payment_method = $_POST['payment_method'];
    $notes = trim($_POST['notes']);
    
    // Validate dữ liệu
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Vui lòng nhập họ tên người nhận!";
    }
    
    if (empty($phone)) {
        $errors[] = "Vui lòng nhập số điện thoại!";
    }
    
    if (empty($email)) {
        $errors[] = "Vui lòng nhập email!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email không hợp lệ!";
    }
    
    if (empty($shipping_address)) {
        $errors[] = "Vui lòng nhập địa chỉ giao hàng!";
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // 1. Tạo đơn hàng
            $order_stmt = $pdo->prepare("
                INSERT INTO orders (user_id, customer_name, customer_phone, customer_email, total, shipping_address, payment_method, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $order_stmt->execute([
                $user_id, 
                $full_name, 
                $phone, 
                $email, 
                $total_amount, 
                $shipping_address, 
                $payment_method, 
                $notes
            ]);
            $order_id = $pdo->lastInsertId();
            
            // 2. Thêm chi tiết đơn hàng
            foreach ($cart_items as $item) {
                $price = $item['sale_price'] ?: $item['price'];
                $subtotal = $price * $item['quantity'];
                
                $order_item_stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, product_name, quantity, price, subtotal) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $order_item_stmt->execute([
                    $order_id,
                    $item['product_id'],
                    $item['name'],
                    $item['quantity'],
                    $price,
                    $subtotal
                ]);
            }
            
            // 3. Xóa giỏ hàng
            $clear_cart_stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $clear_cart_stmt->execute([$user_id]);
            
            $pdo->commit();
            
            // Redirect đến trang cảm ơn
            header("Location: order_success.php?order_id=" . $order_id);
            exit();
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Có lỗi xảy ra khi đặt hàng: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
// Nếu giỏ hàng trống, redirect về trang giỏ hàng
if (empty($cart_items)) {
    header("Location: cart.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thanh Toán - TShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* CSS cho trang thanh toán */
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .checkout-form {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .order-summary {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        
        .section-title {
            font-size: 20px;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e74c3c;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
        }
        
        .user-info-display {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .payment-method {
            border: 2px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .payment-method.selected {
            border-color: #27ae60;
            background: #f0f9f4;
        }
        
        .btn-checkout {
            width: 100%;
            padding: 16px;
            background: #27ae60;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .order-items {
            margin-bottom: 20px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }
        
        .order-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 0;
            border-top: 2px solid #e74c3c;
            font-size: 20px;
            font-weight: bold;
            color: #e74c3c;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
            max-width: 1200px;
            margin: 0 auto 20px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        .breadcrumb {
            background: white;
            padding: 15px 20px;
            margin: 20px auto;
            max-width: 1200px;
            border-radius: 8px;
        }
        
        .page-title {
            background: white;
            padding: 20px;
            margin: 0 auto 30px;
            max-width: 1200px;
            text-align: center;
            color: #e74c3c;
            font-size: 28px;
            border-radius: 8px;
        }
        
        @media (max-width: 768px) {
            .checkout-container {
                grid-template-columns: 1fr;
                padding: 0 15px;
            }
            
            .payment-methods {
                grid-template-columns: 1fr;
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
                <div class="user-info">
                    <span>Xin chào, <?php echo $_SESSION['full_name'] ?? $_SESSION['username']; ?></span>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                        <a href="../admin/dashboard.php"><i class="fas fa-cog"></i> Quản trị</a>
                    <?php endif; ?>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Header -->
    <header>
        <div class="header-container">
            <div class="logo">TShop Fashion</div>
            <div class="search-cart">
                <div class="search-box">
                    <input type="text" placeholder="Tìm kiếm...">
                    <button><i class="fas fa-search"></i></button>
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

    <!-- Main Content -->
    <div style="min-height: 60vh;">
        <div class="breadcrumb">
            Thanh toán
        </div>
        
        <h1 class="page-title">THANH TOÁN ĐƠN HÀNG</h1>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" class="checkout-container">
            <!-- Left Column - Checkout Form -->
            <div class="checkout-form">
    <div class="form-section">
        <h3 class="section-title">Thông tin người nhận</h3>
        
        <div class="form-row">
            <div class="form-group">
                <label for="full_name">Họ tên *</label>
                <input type="text" id="full_name" name="full_name" required 
                       value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="phone">Số điện thoại *</label>
                <input type="tel" id="phone" name="phone" required 
                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email" required 
                   value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
        </div>
        
        <div class="form-group">
            <label for="shipping_address">Địa chỉ giao hàng *</label>
            <textarea id="shipping_address" name="shipping_address" required rows="3"
                      placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group">
            <label for="notes">Ghi chú đơn hàng</label>
            <textarea id="notes" name="notes" rows="2" placeholder="Ghi chú về đơn hàng, hướng dẫn giao hàng..."></textarea>
        </div>
    </div>
                
                <div class="form-section">
                    <h3 class="section-title">Phương thức thanh toán</h3>
                    
                    <div class="payment-methods">
                        <div class="payment-method selected" onclick="selectPaymentMethod(this)">
                            <i class="fas fa-money-bill-wave"></i>
                            <div>Thanh toán khi nhận hàng</div>
                            <input type="radio" name="payment_method" value="cod" checked style="display: none;">
                        </div>
                        
                        <div class="payment-method" onclick="selectPaymentMethod(this)">
                            <i class="fas fa-university"></i>
                            <div>Chuyển khoản ngân hàng</div>
                            <input type="radio" name="payment_method" value="banking" style="display: none;">
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn-checkout">
                    <i class="fas fa-credit-card"></i> HOÀN TẤT ĐẶT HÀNG
                </button>
            </div>
            
            <!-- Right Column - Order Summary -->
            <div class="order-summary">
                <h3 class="section-title">ĐƠN HÀNG CỦA BẠN</h3>
                
                <div class="order-items">
                    <?php foreach($cart_items as $item): ?>
                        <?php $price = $item['sale_price'] ?: $item['price']; ?>
                        <div class="order-item">
                            <div>
                                <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                <div style="color: #666; font-size: 14px;">
                                    <?php echo formatPrice($price); ?> x <?php echo $item['quantity']; ?>
                                </div>
                            </div>
                            <div><?php echo formatPrice($price * $item['quantity']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-total">
                    <span>Tổng cộng:</span>
                    <span><?php echo formatPrice($total_amount); ?></span>
                </div>
                
                <div style="background: #e8f5e8; padding: 15px; border-radius: 6px; margin-top: 20px;">
                    <i class="fas fa-shipping-fast" style="color: #27ae60;"></i>
                    <strong>Miễn phí vận chuyển</strong>
                    <p style="margin: 5px 0 0 0; font-size: 14px; color: #666;">
                        Cho đơn hàng từ 500.000đ
                    </p>
                </div>
            </div>
        </form>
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
        function selectPaymentMethod(element) {
            // Bỏ chọn tất cả
            document.querySelectorAll('.payment-method').forEach(m => {
                m.classList.remove('selected');
                m.querySelector('input[type="radio"]').checked = false;
            });
            
            // Chọn phương thức hiện tại
            element.classList.add('selected');
            element.querySelector('input[type="radio"]').checked = true;
        }
        
        // Xác nhận trước khi đặt hàng
        document.querySelector('form').addEventListener('submit', function(e) {
            const address = document.getElementById('shipping_address').value.trim();
            if (!address) {
                e.preventDefault();
                alert('Vui lòng nhập địa chỉ giao hàng!');
                return;
            }
            
            if (!confirm('Bạn có chắc chắn muốn đặt hàng?')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>