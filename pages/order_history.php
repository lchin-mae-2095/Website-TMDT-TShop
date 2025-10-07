<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Xử lý hủy đơn hàng
if (isset($_POST['cancel_order'])) {
    $order_id = $_POST['order_id'];
    
    // Kiểm tra đơn hàng thuộc về user
    $check_stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND status = 'pending'");
    $check_stmt->execute([$order_id, $user_id]);
    $order = $check_stmt->fetch();
    
    if ($order) {
        $update_stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
        if ($update_stmt->execute([$order_id])) {
            $success = "Đã hủy đơn hàng #" . $order_id . " thành công!";
        } else {
            $error = "Có lỗi xảy ra khi hủy đơn hàng!";
        }
    } else {
        $error = "Không thể hủy đơn hàng này!";
    }
}

// Lấy tất cả đơn hàng của user
$stmt = $pdo->prepare("
    SELECT * FROM orders 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();

// Thống kê
$total_orders = count($orders);
$pending_orders = count(array_filter($orders, function($order) { 
    return $order['status'] == 'pending'; 
}));
$delivered_orders = count(array_filter($orders, function($order) { 
    return $order['status'] == 'delivered'; 
}));
$cancelled_orders = count(array_filter($orders, function($order) { 
    return $order['status'] == 'cancelled'; 
}));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lịch Sử Đơn Hàng - TShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .order-history-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }
        
        .page-title {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            color: #e74c3c;
            font-size: 28px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }
        
        .stat-card.pending { border-left-color: #f39c12; }
        .stat-card.delivered { border-left-color: #27ae60; }
        .stat-card.cancelled { border-left-color: #e74c3c; }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
            margin: 10px 0;
        }
        
        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .order-filters {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 10px 20px;
            border: 2px solid #ddd;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-btn.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .order-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .order-header {
            background: #f8f9fa;
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .order-info {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }
        
        .order-id {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .order-date {
            color: #666;
        }
        
        .order-total {
            font-size: 18px;
            font-weight: bold;
            color: #e74c3c;
        }
        
        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-shipped { background: #d4edda; color: #155724; }
        .status-delivered { background: #28a745; color: white; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .order-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            transition: all 0.3s;
        }
        
        .btn-view {
            background: #3498db;
            color: white;
        }
        
        .btn-cancel {
            background: #e74c3c;
            color: white;
        }
        
        .btn-view:hover, .btn-cancel:hover {
            transform: translateY(-2px);
        }
        
        .order-details {
            padding: 0;
            max-height: 0;
            overflow: hidden;
            transition: all 0.3s ease;
        }
        
        .order-details.expanded {
            padding: 20px;
            max-height: 1000px;
        }
        
        .detail-section {
            margin-bottom: 20px;
        }
        
        .detail-title {
            font-size: 16px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #eee;
        }
        
        .order-items {
            margin-bottom: 20px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f8f9fa;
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
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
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
        }
        
        .shipping-info, .payment-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
        }
        
        .empty-orders {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .empty-orders i {
            font-size: 64px;
            color: #bdc3c7;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .order-info {
                flex-direction: column;
                gap: 10px;
            }
            
            .order-actions {
                width: 100%;
                justify-content: flex-end;
            }
            
            .stats-grid {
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
                <li><a href="order_history.php" style="background: #c0392b;">LỊCH SỬ ĐƠN HÀNG</a></li>
            </ul>
        </div>
    </nav>

    <div class="order-history-container">
        <h1 class="page-title">LỊCH SỬ ĐƠN HÀNG</h1>
        
        <?php if(isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Thống kê -->
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-shopping-bag"></i>
                <div class="stat-number"><?php echo $total_orders; ?></div>
                <div class="stat-label">Tổng đơn hàng</div>
            </div>
            <div class="stat-card pending">
                <i class="fas fa-clock"></i>
                <div class="stat-number"><?php echo $pending_orders; ?></div>
                <div class="stat-label">Chờ xác nhận</div>
            </div>
             <div class="stat-card pending">
                <i class="fas fa-clock"></i>
                <div class="stat-number"><?php echo $pending_orders; ?></div>
                <div class="stat-label">Đã nhận đơn</div>
            </div>
            <div class="stat-card delivered">
                <i class="fas fa-check-circle"></i>
                <div class="stat-number"><?php echo $delivered_orders; ?></div>
                <div class="stat-label">Đã giao</div>
            </div>
            <div class="stat-card cancelled">
                <i class="fas fa-times-circle"></i>
                <div class="stat-number"><?php echo $cancelled_orders; ?></div>
                <div class="stat-label">Đã hủy</div>
            </div>
        </div>
        
        <!-- Bộ lọc -->
        <div class="order-filters">
            <div class="filter-buttons">
                <button class="filter-btn active" onclick="filterOrders('all')">Tất cả</button>
                <button class="filter-btn" onclick="filterOrders('pending')">Chờ xác nhận</button>
                <button class="filter-btn" onclick="filterOrders('confirmed')">Đã nhận đơn</button>
                <button class="filter-btn" onclick="filterOrders('shipped')">Đang giao</button>
                <button class="filter-btn" onclick="filterOrders('delivered')">Đã giao</button>
                <button class="filter-btn" onclick="filterOrders('cancelled')">Đã hủy</button>
            </div>
        </div>
        
        <!-- Danh sách đơn hàng -->
        <?php if(empty($orders)): ?>
            <div class="empty-orders">
                <i class="fas fa-shopping-bag"></i>
                <h3>Chưa có đơn hàng nào</h3>
                <p>Hãy mua sắm và tạo đơn hàng đầu tiên của bạn!</p>
                <a href="../index.php" class="btn btn-view" style="margin-top: 20px;">
                    <i class="fas fa-shopping-cart"></i> MUA SẮM NGAY
                </a>
            </div>
        <?php else: ?>
            <?php foreach($orders as $order): ?>
                <?php
                // Lấy chi tiết đơn hàng
                $items_stmt = $pdo->prepare("
                    SELECT oi.*, p.image 
                    FROM order_items oi 
                    LEFT JOIN products p ON oi.product_id = p.id 
                    WHERE oi.order_id = ?
                ");
                $items_stmt->execute([$order['id']]);
                $order_items = $items_stmt->fetchAll();
                ?>
                
                <div class="order-card" data-status="<?php echo $order['status']; ?>">
                    <div class="order-header">
                        <div class="order-info">
                            <div class="order-id">Đơn hàng #<?php echo $order['id']; ?></div>
                            <div class="order-date"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                            <div class="order-total"><?php echo formatPrice($order['total']); ?></div>
                        </div>
                        <div class="order-actions">
                            <span class="status-badge status-<?php echo $order['status']; ?>">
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
                            <button class="btn btn-view" onclick="toggleOrderDetails(<?php echo $order['id']; ?>)">
                                <i class="fas fa-eye"></i> Chi tiết
                            </button>
                            <?php if($order['status'] == 'pending'): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <button type="submit" name="cancel_order" class="btn btn-cancel" 
                                            onclick="return confirm('Bạn có chắc muốn hủy đơn hàng #<?php echo $order['id']; ?>?')">
                                        <i class="fas fa-times"></i> Hủy
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="order-details" id="details-<?php echo $order['id']; ?>">
                        <!-- Chi tiết sản phẩm -->
                        <div class="detail-section">
                            <div class="detail-title">Sản phẩm</div>
                            <div class="order-items">
                                <?php foreach($order_items as $item): ?>
                                <div class="order-item">
                                    <div class="item-info">
                                        <img src="https://via.placeholder.com/50" alt="<?php echo $item['product_name']; ?>" class="item-image">
                                        <div>
                                            <div class="item-name"><?php echo htmlspecialchars($item['product_name']); ?></div>
                                            <div class="item-price"><?php echo formatPrice($item['price']); ?> x <?php echo $item['quantity']; ?></div>
                                        </div>
                                    </div>
                                    <div class="item-total"><?php echo formatPrice($item['subtotal']); ?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Thông tin giao hàng -->
                        <div class="detail-section">
                            <div class="detail-title">Thông tin giao hàng</div>
                            <div class="shipping-info">
                                <strong>Địa chỉ:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?><br>
                                <strong>Phương thức thanh toán:</strong> 
                                <?php echo $order['payment_method'] == 'cod' ? 'Thanh toán khi nhận hàng' : 'Chuyển khoản ngân hàng'; ?>
                            </div>
                        </div>
                        
                        <!-- Tổng kết -->
                        <div class="detail-section">
                            <div style="border-top: 2px solid #e74c3c; padding-top: 15px;">
                                <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: bold;">
                                    <span>Tổng cộng:</span>
                                    <span style="color: #e74c3c;"><?php echo formatPrice($order['total']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Footer -->
    <footer>
        <!-- ... (giữ nguyên footer) ... -->
    </footer>

    <script>
        // Lọc đơn hàng
        function filterOrders(status) {
            const orders = document.querySelectorAll('.order-card');
            const filterBtns = document.querySelectorAll('.filter-btn');
            
            // Cập nhật nút active
            filterBtns.forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
            
            // Hiển/ẩn đơn hàng
            orders.forEach(order => {
                if (status === 'all' || order.getAttribute('data-status') === status) {
                    order.style.display = 'block';
                } else {
                    order.style.display = 'none';
                }
            });
        }
        
        // Mở/đóng chi tiết đơn hàng
        function toggleOrderDetails(orderId) {
            const details = document.getElementById('details-' + orderId);
            const isExpanded = details.classList.contains('expanded');
            
            // Đóng tất cả chi tiết khác
            document.querySelectorAll('.order-details').forEach(detail => {
                detail.classList.remove('expanded');
            });
            
            // Mở chi tiết hiện tại nếu chưa mở
            if (!isExpanded) {
                details.classList.add('expanded');
            }
        }
        
        // Tự động mở chi tiết nếu có hash trong URL
        window.addEventListener('load', function() {
            const hash = window.location.hash;
            if (hash) {
                const orderId = hash.replace('#order-', '');
                toggleOrderDetails(orderId);
            }
        });
    </script>
</body>
</html>