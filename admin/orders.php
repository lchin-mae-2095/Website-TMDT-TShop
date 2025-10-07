<?php
include '../includes/config.php';
include '../includes/auth.php';

// Chỉ cho phép admin truy cập
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Xử lý cập nhật trạng thái đơn hàng
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
    if ($stmt->execute([$status, $order_id])) {
        $success = "Cập nhật trạng thái đơn hàng thành công!";
    } else {
        $error = "Có lỗi xảy ra khi cập nhật trạng thái!";
    }
}

// Lấy danh sách đơn hàng với thông tin đầy đủ
$stmt = $pdo->query("
    SELECT o.*, u.username, u.full_name as user_full_name 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll();

// Lấy tổng số đơn hàng theo trạng thái
$status_counts = [];
$statuses = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];
foreach ($statuses as $status) {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE status = ?");
    $count_stmt->execute([$status]);
    $status_counts[$status] = $count_stmt->fetch()['count'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý Đơn hàng - TShop Admin</title>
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
                <li><a href="categories.php"><i class="fas fa-list"></i> Danh mục</a></li>
                <li><a href="orders.php" class="active"><i class="fas fa-shopping-cart"></i> Đơn hàng</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Người dùng</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> Về trang chủ</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </div>
        
        <!-- Main content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Quản lý Đơn hàng</h1>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Thống kê nhanh -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-shopping-cart"></i>
                    <div class="stat-number"><?php echo count($orders); ?></div>
                    <div class="stat-label">Tổng đơn hàng</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-clock" style="color: #f39c12;"></i>
                    <div class="stat-number"><?php echo $status_counts['pending']; ?></div>
                    <div class="stat-label">Chờ xác nhận</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-truck" style="color: #3498db;"></i>
                    <div class="stat-number"><?php echo $status_counts['shipped']; ?></div>
                    <div class="stat-label">Đang giao</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-check-circle" style="color: #27ae60;"></i>
                    <div class="stat-number"><?php echo $status_counts['delivered']; ?></div>
                    <div class="stat-label">Đã giao</div>
                </div>
            </div>
            
            <!-- Danh sách đơn hàng -->
            <div class="card">
                <div class="card-header">Danh sách đơn hàng (<?php echo count($orders); ?>)</div>
                <div class="card-body">
                    <?php if(empty($orders)): ?>
                        <p style="text-align: center; color: #666; padding: 20px;">Chưa có đơn hàng nào</p>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Mã ĐH</th>
                                    <th>Khách hàng</th>
                                    <th>Thông tin liên hệ</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày đặt</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                        <?php if($order['user_id']): ?>
                                            <br><small>TK: <?php echo htmlspecialchars($order['username']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small>📞 <?php echo htmlspecialchars($order['customer_phone']); ?></small>
                                        <br>
                                        <small>📧 <?php echo htmlspecialchars($order['customer_email']); ?></small>
                                    </td>
                                    <td><?php echo number_format($order['total'], 0, ',', '.'); ?>đ</td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php
                                            $status_text = [
                                                'pending' => '🟡 Chờ xác nhận',
                                                'confirmed' => '🔵 Đã xác nhận',
                                                'shipped' => '🚚 Đang giao',
                                                'delivered' => '✅ Đã giao',
                                                'cancelled' => '❌ Đã hủy'
                                            ];
                                            echo $status_text[$order['status']];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <button type="button" onclick="toggleDetails(<?php echo $order['id']; ?>)" class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" onclick="openStatusModal(<?php echo $order['id']; ?>, '<?php echo $order['status']; ?>')" class="btn btn-success btn-sm">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="7">
                                        <div class="order-details" id="details-<?php echo $order['id']; ?>">
                                            <div class="detail-row">
                                                <div class="detail-label">Địa chỉ giao hàng:</div>
                                                <div class="detail-value"><?php echo htmlspecialchars($order['shipping_address']); ?></div>
                                            </div>
                                            <div class="detail-row">
                                                <div class="detail-label">Phương thức thanh toán:</div>
                                                <div class="detail-value">
                                                    <?php 
                                                    if ($order['payment_method'] == 'cod') {
                                                        echo '💰 Thanh toán khi nhận hàng';
                                                    } else {
                                                        echo '🏦 Chuyển khoản ngân hàng';
                                                    }
                                                    ?>
                                                </div>
                                            </div>
                                            <?php if($order['notes']): ?>
                                            <div class="detail-row">
                                                <div class="detail-label">Ghi chú:</div>
                                                <div class="detail-value"><?php echo htmlspecialchars($order['notes']); ?></div>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <!-- Chi tiết sản phẩm trong đơn hàng -->
                                            <?php
                                            $items_stmt = $pdo->prepare("
                                                SELECT oi.*, p.image 
                                                FROM order_items oi 
                                                LEFT JOIN products p ON oi.product_id = p.id 
                                                WHERE oi.order_id = ?
                                            ");
                                            $items_stmt->execute([$order['id']]);
                                            $order_items = $items_stmt->fetchAll();
                                            ?>
                                            <div class="detail-row">
                                                <div class="detail-label">Sản phẩm:</div>
                                                <div class="detail-value">
                                                    <?php foreach($order_items as $item): ?>
                                                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px; padding: 8px; background: #f8f9fa; border-radius: 4px;">
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($item['product_name']); ?></strong>
                                                                <div style="color: #666; font-size: 12px;">
                                                                    <?php echo number_format($item['price'], 0, ',', '.'); ?>đ x <?php echo $item['quantity']; ?>
                                                                </div>
                                                            </div>
                                                            <div style="font-weight: bold;">
                                                                <?php echo number_format($item['subtotal'], 0, ',', '.'); ?>đ
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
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

    <!-- Modal cập nhật trạng thái -->
    <div class="modal" id="statusModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Cập nhật trạng thái đơn hàng</h3>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="modal_order_id" name="order_id">
                <div class="form-group">
                    <label for="status">Trạng thái:</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="pending">🟡 Chờ xác nhận</option>
                        <option value="confirmed">🔵 Đã xác nhận</option>
                        <option value="shipped">🚚 Đang giao hàng</option>
                        <option value="delivered">✅ Đã giao hàng</option>
                        <option value="cancelled">❌ Đã hủy</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="update_status" class="btn btn-success">
                        <i class="fas fa-save"></i> Cập nhật
                    </button>
                    <button type="button" onclick="closeStatusModal()" class="btn btn-danger">
                        <i class="fas fa-times"></i> Hủy
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Modal functions
        function openStatusModal(orderId, currentStatus) {
            document.getElementById('modal_order_id').value = orderId;
            document.getElementById('status').value = currentStatus;
            document.getElementById('statusModal').classList.add('show');
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.remove('show');
        }

        // Toggle order details
        function toggleDetails(orderId) {
            const details = document.getElementById('details-' + orderId);
            details.classList.toggle('show');
        }

        // Đóng modal khi click bên ngoài
        window.onclick = function(event) {
            const modal = document.getElementById('statusModal');
            if (event.target == modal) {
                closeStatusModal();
            }
        }
    </script>
</body>
</html>