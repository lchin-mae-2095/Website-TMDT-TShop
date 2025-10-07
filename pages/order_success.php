<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';

if (!isset($_GET['order_id'])) {
    header("Location: ../index.php");
    exit();
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Lấy thông tin đơn hàng
$stmt = $pdo->prepare("
    SELECT o.*, u.username, u.full_name as user_full_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch();

if (!$order) {
    header("Location: ../index.php");
    exit();
}

// Lấy chi tiết đơn hàng
$items_stmt = $pdo->prepare("
    SELECT oi.*, p.image 
    FROM order_items oi 
    LEFT JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$items_stmt->execute([$order_id]);
$order_items = $items_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đặt Hàng Thành Công - TShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .success-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .success-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .success-icon {
            font-size: 80px;
            color: #27ae60;
            margin-bottom: 20px;
        }
        
        .success-title {
            color: #27ae60;
            font-size: 32px;
            margin-bottom: 15px;
        }
        
        .success-message {
            color: #666;
            font-size: 18px;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .order-info {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin: 30px 0;
            text-align: left;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .info-label {
            font-weight: 600;
            color: #333;
        }
        
        .info-value {
            color: #666;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 30px 0;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #27ae60;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #219a52;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background: white;
            color: #333;
            border: 2px solid #ddd;
        }
        
        .btn-outline:hover {
            border-color: #3498db;
            color: #3498db;
        }
        
        .order-details {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-top: 30px;
            text-align: left;
        }
        
        .detail-title {
            color: #2c3e50;
            font-size: 20px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e74c3c;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        
        .item-name {
            font-weight: 600;
            color: #333;
        }
        
        .item-price {
            color: #666;
            font-size: 14px;
        }
        
        .item-total {
            font-weight: bold;
            color: #e74c3c;
            font-size: 16px;
        }
        
        .next-steps {
            background: #e8f5e8;
            padding: 25px;
            border-radius: 10px;
            margin-top: 30px;
            text-align: left;
        }
        
        .steps-title {
            color: #27ae60;
            font-size: 20px;
            margin-bottom: 15px;
        }
        
        .steps-list {
            list-style: none;
            padding: 0;
        }
        
        .steps-list li {
            padding: 8px 0;
            color: #555;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .steps-list i {
            color: #27ae60;
        }
        
        @media (max-width: 768px) {
            .success-card {
                padding: 25px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .btn {
                justify-content: center;
            }
            
            .info-row {
                flex-direction: column;
                gap: 5px;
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
                <a href="cart.php" class="cart-btn">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Giỏ hàng</span>
                </a>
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

    <div class="success-container">
        <div class="success-card">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h1 class="success-title">ĐẶT HÀNG THÀNH CÔNG!</h1>
            
            <p class="success-message">
                Cảm ơn bạn đã đặt hàng tại TShop. Đơn hàng của bạn đã được tiếp nhận và đang được xử lý.
            </p>
            
            <div class="order-info">
                <div class="info-row">
                    <span class="info-label">Mã đơn hàng:</span>
                    <span class="info-value" style="color: #e74c3c; font-weight: bold;">#<?php echo $order['id']; ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Ngày đặt hàng:</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tổng tiền:</span>
                    <span class="info-value" style="color: #e74c3c; font-weight: bold; font-size: 18px;"><?php echo formatPrice($order['total']); ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Phương thức thanh toán:</span>
                    <span class="info-value">
                        <?php 
                        if ($order['payment_method'] == 'cod') {
                            echo '💰 Thanh toán khi nhận hàng';
                        } else {
                            echo '🏦 Chuyển khoản ngân hàng';
                        }
                        ?>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Trạng thái:</span>
                    <span class="info-value" style="color: #e74c3c; font-weight: bold;">
                        <?php
                        $status_text = [
                            'pending' => '🟡 Chờ xác nhận',
                            'confirmed' => '🔵 Đã xác nhận',
                            'shipped' => '🚚 Đang giao hàng',
                            'delivered' => '✅ Đã giao hàng',
                            'cancelled' => '❌ Đã hủy'
                        ];
                        echo $status_text[$order['status']];
                        ?>
                    </span>
                </div>
            </div>
            
            <div class="btn-group">
                <a href="../index.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> TIẾP TỤC MUA SẮM
                </a>
                <a href="cart.php" class="btn btn-outline">
                    <i class="fas fa-shopping-cart"></i> QUAY LẠI GIỎ HÀNG
                </a>
            </div>
            
            <!-- Chi tiết đơn hàng -->
            <div class="order-details">
                <h3 class="detail-title">Chi tiết đơn hàng</h3>
                
                <?php foreach($order_items as $item): ?>
                <div class="order-item">
                    <div class="item-info">
                        <img src="https://via.placeholder.com/60"alt="<?php echo $item['product_name']; ?>" class="item-image">
                        <div>
                            <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                            <div class="item-price"><?php echo formatPrice($item['price']); ?> x <?php echo $item['quantity']; ?></div>
                        </div>
                    </div>
                    <div class="item-total"><?php echo formatPrice($item['subtotal']); ?></div>
                </div>
                <?php endforeach; ?>
                
                <div style="border-top: 2px solid #e74c3c; padding-top: 15px; margin-top: 15px;">
                    <div class="info-row">
                        <span class="info-label">Tổng cộng:</span>
                        <span class="info-value" style="color: #e74c3c; font-weight: bold; font-size: 20px;"><?php echo formatPrice($order['total']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Các bước tiếp theo -->
            <div class="next-steps">
                <h3 class="steps-title">Các bước tiếp theo:</h3>
                <ul class="steps-list">
                    <li><i class="fas fa-check"></i> Chúng tôi sẽ liên hệ xác nhận đơn hàng trong vòng 24h</li>
                    <li><i class="fas fa-check"></i> Đơn hàng sẽ được giao trong 2-3 ngày làm việc</li>
                    <li><i class="fas fa-check"></i> Bạn sẽ nhận được email/SMS cập nhật trạng thái đơn hàng</li>
                    <li><i class="fas fa-check"></i> Kiểm tra sản phẩm trước khi thanh toán</li>
                </ul>
            </div>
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
</body>
</html>