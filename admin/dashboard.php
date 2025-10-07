<?php
include '../includes/config.php';
include '../includes/auth.php';

// Chỉ cho phép admin truy cập
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Thống kê
$stmt = $pdo->query("SELECT COUNT(*) as total_products FROM products");
$total_products = $stmt->fetch()['total_products'];

$stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
$total_users = $stmt->fetch()['total_users'];

$stmt = $pdo->query("SELECT COUNT(*) as total_orders FROM orders");
$total_orders = $stmt->fetch()['total_orders'];

$stmt = $pdo->query("SELECT SUM(total) as total_revenue FROM orders WHERE status = 'delivered'");
$total_revenue = $stmt->fetch()['total_revenue'] ?? 0;

// Đơn hàng mới nhất
$recent_orders = $pdo->query("
    SELECT o.*, u.username 
    FROM orders o 
    LEFT JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản trị - TShop</title>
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
                <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="products.php"><i class="fas fa-tshirt"></i> Sản phẩm</a></li>
                <li><a href="categories.php"><i class="fas fa-list"></i> Danh mục</a></li>
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Đơn hàng</a></li>
                <li><a href="users.php"><i class="fas fa-users"></i> Người dùng</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> Về trang chủ</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </div>
        
        <!-- Main content -->
        <div class="main-content">
            <h1>Dashboard</h1>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-tshirt fa-2x"></i>
                    <div class="stat-number"><?php echo $total_products; ?></div>
                    <div>Sản phẩm</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-users fa-2x"></i>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div>Người dùng</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-shopping-cart fa-2x"></i>
                    <div class="stat-number"><?php echo $total_orders; ?></div>
                    <div>Đơn hàng</div>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-chart-line fa-2x"></i>
                    <div class="stat-number"><?php echo number_format($total_revenue, 0, ',', '.'); ?>đ</div>
                    <div>Doanh thu</div>
                </div>
            </div>

            <!-- Đơn hàng mới nhất -->
            <div class="card">
                <div class="card-header">Đơn hàng mới nhất</div>
                <div class="card-body">
                    <?php if(empty($recent_orders)): ?>
                        <p style="text-align: center; color: #666; padding: 20px;">Chưa có đơn hàng nào</p>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Mã ĐH</th>
                                    <th>Khách hàng</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày đặt</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td><?php echo number_format($order['total'], 0, ',', '.'); ?>đ</td>
                                    <td>
                                        <span class="status-badge status-<?php echo $order['status']; ?>">
                                            <?php echo $order['status'] == 'pending' ? 'Chờ xác nhận' : ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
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
// Modal functions
function openStatusModal(orderId, currentStatus) {
    document.getElementById('modal_order_id').value = orderId;
    document.getElementById('status').value = currentStatus;
    document.getElementById('statusModal').classList.add('show');
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.remove('show');
}

function openRoleModal(userId, currentRole) {
    document.getElementById('modal_user_id').value = userId;
    document.getElementById('role').value = currentRole;
    document.getElementById('roleModal').classList.add('show');
}

function closeRoleModal() {
    document.getElementById('roleModal').classList.remove('show');
}

// Đóng modal khi click bên ngoài
window.onclick = function(event) {
    const statusModal = document.getElementById('statusModal');
    const roleModal = document.getElementById('roleModal');
    
    if (event.target == statusModal) {
        closeStatusModal();
    }
    if (event.target == roleModal) {
        closeRoleModal();
    }
}

// Toggle order details
function toggleDetails(orderId) {
    const details = document.getElementById('details-' + orderId);
    details.classList.toggle('show');
}

// Auto slug generation
function createSlug(text) {
    return text.toLowerCase()
        .replace(/[^a-z0-9 -]/g, '')
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-');
}

document.addEventListener('DOMContentLoaded', function() {
    // Auto slug for category and product forms
    const nameInputs = document.querySelectorAll('input[name="name"]');
    nameInputs.forEach(input => {
        input.addEventListener('input', function() {
            const slug = createSlug(this.value);
        });
    });
});
</script>
</body>
</html>