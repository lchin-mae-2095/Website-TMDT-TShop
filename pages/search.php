<?php
include '../includes/config.php';
include '../includes/functions.php';

$search_query = '';
$products = [];
$results_count = 0;

// Xử lý tìm kiếm
if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $search_query = trim($_GET['q']);
    
    // Tìm kiếm sản phẩm
    $stmt = $pdo->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE (p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)
        AND p.status = 1 
        ORDER BY p.created_at DESC
    ");
    
    $search_term = "%$search_query%";
    $stmt->execute([$search_term, $search_term, $search_term]);
    $products = $stmt->fetchAll();
    $results_count = count($products);
}

// Lấy danh mục cho navigation
$stmt = $pdo->prepare("SELECT * FROM categories WHERE parent_id IS NULL");
$stmt->execute();
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tìm kiếm: <?php echo htmlspecialchars($search_query); ?> - TShop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .search-results-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }

        .search-header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }

        .search-title {
            color: #e74c3c;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .search-query {
            color: #333;
            font-weight: bold;
            font-size: 20px;
        }

        .results-count {
            color: #666;
            font-size: 16px;
            margin-top: 10px;
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .no-results i {
            font-size: 64px;
            color: #bdc3c7;
            margin-bottom: 20px;
        }

        .search-suggestions {
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .search-suggestions h4 {
            color: #333;
            margin-bottom: 15px;
        }

        .suggestion-list {
            list-style: none;
            padding: 0;
        }

        .suggestion-list li {
            margin-bottom: 8px;
        }

        .suggestion-list a {
            color: #3498db;
            text-decoration: none;
        }

        .suggestion-list a:hover {
            text-decoration: underline;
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
        }

        .product-price {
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
        }

        .view-detail-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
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
        .search-box {
    display: flex;
    margin-right: 20px;
}

.search-box input {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px 0 0 4px;
    width: 300px;
    font-size: 14px;
}

.search-box button {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 0 4px 4px 0;
    cursor: pointer;
    transition: background 0.3s;
}

.search-box button:hover {
    background: #c0392b;
}

.results-count {
    opacity: 0;
    transform: translateY(-10px);
    transition: all 0.5s ease;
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
                <form method="GET" action="search.php" class="search-box" id="searchForm">
                    <input type="text" name="q" placeholder="Tìm kiếm sản phẩm..." value="<?php echo htmlspecialchars($search_query); ?>" id="searchInput" autocomplete="off">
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
                <?php foreach($categories as $category): ?>
                <li><a href="category.php?id=<?php echo $category['id']; ?>"><?php echo strtoupper($category['name']); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>

    <div class="search-results-container">
        <div class="breadcrumb">
            <a href="../index.php">Trang chủ</a> / Tìm kiếm
        </div>
        
        <div class="search-header">
            <h1 class="search-title">KẾT QUẢ TÌM KIẾM</h1>
            <div class="search-query">Từ khóa: "<?php echo htmlspecialchars($search_query); ?>"</div>
            <div class="results-count">Tìm thấy <?php echo $results_count; ?> sản phẩm</div>
        </div>

        <?php if($results_count > 0): ?>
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
                    <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                    <div class="product-price">
                        <?php if($product['sale_price']): ?>
                            <span style="text-decoration: line-through; color: #999; font-size: 14px;">
                                <?php echo formatPrice($product['price']); ?>
                            </span>
                            <span style="color: #e74c3c; font-weight: bold;">
                                <?php echo formatPrice($product['sale_price']); ?>
                            </span>
                        <?php else: ?>
                            <?php echo formatPrice($product['price']); ?>
                        <?php endif; ?>
                    </div>
                    <a href="product.php?id=<?php echo $product['id']; ?>" class="view-detail-btn">
                        <i class="fas fa-eye"></i> Xem chi tiết
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        <?php elseif(!empty($search_query)): ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>Không tìm thấy sản phẩm phù hợp</h3>
                <p>Không có sản phẩm nào phù hợp với từ khóa "<?php echo htmlspecialchars($search_query); ?>"</p>
                
                <div class="search-suggestions">
                    <h4>Gợi ý tìm kiếm:</h4>
                    <ul class="suggestion-list">
                        <li>✓ Kiểm tra lại chính tả của từ khóa</li>
                        <li>✓ Thử sử dụng từ khóa ngắn hơn hoặc khác</li>
                        <li>✓ Tìm kiếm với từ khóa tổng quát hơn</li>
                        <li>✓ <a href="../index.php">Quay lại trang chủ</a> để xem các sản phẩm nổi bật</li>
                    </ul>
                </div>
            </div>
        <?php else: ?>
            <div class="no-results">
                <i class="fas fa-search"></i>
                <h3>Nhập từ khóa tìm kiếm</h3>
                <p>Vui lòng nhập từ khóa vào ô tìm kiếm để tìm sản phẩm bạn muốn</p>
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
// Tìm kiếm real-time với gợi ý
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.querySelector('input[name="q"]');
    const searchForm = document.querySelector('.search-box');
    
    if (searchInput) {
        // Tự động focus vào ô tìm kiếm
        searchInput.focus();
        
        // Xử lý phím Enter để submit
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchForm.submit();
            }
        });
    }
    
    // Hiển thị số kết quả tìm kiếm với hiệu ứng
    const resultsCount = document.querySelector('.results-count');
    if (resultsCount) {
        setTimeout(() => {
            resultsCount.style.opacity = '1';
            resultsCount.style.transform = 'translateY(0)';
        }, 500);
    }
});
</script>
</body>
</html>