<?php
include '../includes/config.php';
include '../includes/auth.php';

// Chỉ cho phép admin truy cập
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Xử lý cập nhật role user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $role = $_POST['role'];
    
    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    if ($stmt->execute([$role, $user_id])) {
        $success = "Cập nhật quyền user thành công!";
    } else {
        $error = "Có lỗi xảy ra khi cập nhật quyền!";
    }
}

// Xử lý xóa user
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    
    // Không cho xóa chính mình
    if ($user_id == $_SESSION['user_id']) {
        $error = "Bạn không thể xóa tài khoản của chính mình!";
    } else {
        // Kiểm tra xem user có đơn hàng không
        $check_stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
        $check_stmt->execute([$user_id]);
        $order_count = $check_stmt->fetch()['order_count'];
        
        if ($order_count > 0) {
            $error = "Không thể xóa user vì có $order_count đơn hàng liên quan!";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                $success = "Xóa user thành công!";
            } else {
                $error = "Có lỗi xảy ra khi xóa user!";
            }
        }
    }
}

// Xử lý thêm user mới
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_user'])) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $role = $_POST['role'];
    
    // Kiểm tra username/email đã tồn tại
    $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check_stmt->execute([$username, $email]);
    
    if ($check_stmt->fetch()) {
        $error = "Tên đăng nhập hoặc email đã tồn tại!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, address, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$username, $email, $password, $full_name, $phone, $address, $role])) {
            $success = "Thêm user thành công!";
        } else {
            $error = "Có lỗi xảy ra khi thêm user!";
        }
    }
}

// Lấy danh sách users
$stmt = $pdo->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as order_count
    FROM users u 
    ORDER BY u.created_at DESC
");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản lý Người dùng - TShop Admin</title>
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
                <li><a href="orders.php"><i class="fas fa-shopping-cart"></i> Đơn hàng</a></li>
                <li><a href="users.php" class="active"><i class="fas fa-users"></i> Người dùng</a></li>
                <li><a href="../index.php"><i class="fas fa-home"></i> Về trang chủ</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
            </ul>
        </div>
        
        <!-- Main content -->
        <div class="main-content">
            <div class="page-header">
                <h1 class="page-title">Quản lý Người dùng</h1>
                <button type="button" onclick="document.getElementById('addUserForm').style.display='block'" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Thêm người dùng
                </button>
            </div>
            
            <?php if(isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Form thêm user -->
            <div class="card" id="addUserForm" style="display: none;">
                <div class="card-header">Thêm người dùng mới</div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="username">Tên đăng nhập *</label>
                                <input type="text" id="username" name="username" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="password">Mật khẩu *</label>
                                <input type="password" id="password" name="password" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label for="full_name">Họ và tên</label>
                                <input type="text" id="full_name" name="full_name" class="form-control">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Số điện thoại</label>
                                <input type="tel" id="phone" name="phone" class="form-control">
                            </div>
                            <div class="form-group">
                                <label for="role">Vai trò *</label>
                                <select id="role" name="role" class="form-control" required>
                                    <option value="user">👤 Người dùng</option>
                                    <option value="admin">👑 Quản trị viên</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="address">Địa chỉ</label>
                            <textarea id="address" name="address" class="form-control" rows="2"></textarea>
                        </div>
                        
                        <div style="margin-top: 20px;">
                            <button type="submit" name="add_user" class="btn btn-success">
                                <i class="fas fa-save"></i> Thêm người dùng
                            </button>
                            <button type="button" onclick="document.getElementById('addUserForm').style.display='none'" class="btn btn-danger">
                                <i class="fas fa-times"></i> Hủy
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Thống kê nhanh -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <div class="stat-number"><?php echo count($users); ?></div>
                    <div class="stat-label">Tổng người dùng</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-crown"></i>
                    <div class="stat-number"><?php echo count(array_filter($users, function($user) { return $user['role'] == 'admin'; })); ?></div>
                    <div class="stat-label">Quản trị viên</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-user"></i>
                    <div class="stat-number"><?php echo count(array_filter($users, function($user) { return $user['role'] == 'user'; })); ?></div>
                    <div class="stat-label">Người dùng</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-calendar"></i>
                    <div class="stat-number"><?php echo date('d/m/Y'); ?></div>
                    <div class="stat-label">Hôm nay</div>
                </div>
            </div>
            
            <!-- Danh sách users -->
            <div class="card">
                <div class="card-header">Danh sách người dùng (<?php echo count($users); ?>)</div>
                <div class="card-body">
                    <?php if(empty($users)): ?>
                        <p style="text-align: center; color: #666; padding: 20px;">Chưa có người dùng nào</p>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Thông tin</th>
                                    <th>Liên hệ</th>
                                    <th>Đơn hàng</th>
                                    <th>Vai trò</th>
                                    <th>Ngày đăng ký</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                        <?php if($user['id'] == $_SESSION['user_id']): ?>
                                            <span class="badge badge-primary" style="margin-left: 5px;">Bạn</span>
                                        <?php endif; ?>
                                        <br>
                                        <?php if($user['full_name']): ?>
                                            <small><?php echo htmlspecialchars($user['full_name']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small>📧 <?php echo htmlspecialchars($user['email']); ?></small>
                                        <?php if($user['phone']): ?>
                                            <br>
                                            <small>📞 <?php echo htmlspecialchars($user['phone']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="product-count"><?php echo $user['order_count']; ?> đơn</span>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo $user['role'] == 'admin' ? '👑 Quản trị' : '👤 Người dùng'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if($user['id'] != $_SESSION['user_id']): ?>
                                            <button type="button" onclick="openRoleModal(<?php echo $user['id']; ?>, '<?php echo $user['role']; ?>')" class="btn btn-success btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="users.php?delete=<?php echo $user['id']; ?>" class="btn btn-danger btn-sm" 
                                               onclick="return confirm('Bạn có chắc chắn muốn xóa người dùng này?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #999; font-size: 12px;">-</span>
                                        <?php endif; ?>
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

    <!-- Modal cập nhật role -->
    <div class="modal" id="roleModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-cog"></i> Cập nhật quyền người dùng</h3>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="modal_user_id" name="user_id">
                <div class="form-group">
                    <label for="role">Vai trò:</label>
                    <select id="role" name="role" class="form-control" required>
                        <option value="user">👤 Người dùng</option>
                        <option value="admin">👑 Quản trị viên</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="update_role" class="btn btn-success">
                        <i class="fas fa-save"></i> Cập nhật
                    </button>
                    <button type="button" onclick="closeRoleModal()" class="btn btn-danger">
                        <i class="fas fa-times"></i> Hủy
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functions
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
            const modal = document.getElementById('roleModal');
            if (event.target == modal) {
                closeRoleModal();
            }
        }

        // Toggle add user form
        function toggleAddUserForm() {
            const form = document.getElementById('addUserForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }
    </script>
</body>
</html>