<?php
include '../includes/config.php';

// Kiểm tra nếu đã đăng nhập và là admin
if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quản trị - TShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        
        .admin-welcome {
            background: white;
            padding: 50px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 500px;
            width: 90%;
        }
        
        .admin-logo {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 20px;
        }
        
        .admin-title {
            font-size: 32px;
            color: #333;
            margin-bottom: 15px;
        }
        
        .admin-subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 16px;
            line-height: 1.6;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a6fd8;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #333;
            border: 1px solid #ddd;
        }
        
        .btn-secondary:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }
        
        .admin-features {
            margin-top: 30px;
            text-align: left;
        }
        
        .feature-list {
            list-style: none;
            margin-top: 15px;
        }
        
        .feature-list li {
            padding: 8px 0;
            color: #555;
        }
        
        .feature-list i {
            color: #667eea;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="admin-welcome">
        <div class="admin-logo">
            <i class="fas fa-cog"></i>
        </div>
        
        <h1 class="admin-title">Trang Quản Trị TShop</h1>
        
        <p class="admin-subtitle">
            Hệ thống quản lý cửa hàng thời trang TShop. 
            Đăng nhập để quản lý sản phẩm, đơn hàng và người dùng.
        </p>
        
        <div class="btn-group">
            <a href="login.php" class="btn btn-primary">
                <i class="fas fa-sign-in-alt"></i> Đăng nhập Quản trị
            </a>
            <a href="../index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Về trang chủ
            </a>
        </div>
        
        <div class="admin-features">
            <h3 style="color: #333; margin-bottom: 15px; text-align: center;">Tính năng quản trị:</h3>
            <ul class="feature-list">
                <li><i class="fas fa-check"></i> Quản lý sản phẩm và danh mục</li>
                <li><i class="fas fa-check"></i> Theo dõi đơn hàng và vận chuyển</li>
                <li><i class="fas fa-check"></i> Quản lý người dùng và phân quyền</li>
                <li><i class="fas fa-check"></i> Thống kê doanh thu và báo cáo</li>
                <li><i class="fas fa-check"></i> Quản lý kho hàng và tồn kho</li>
            </ul>
        </div>
    </div>
</body>
</html>