<?php
include 'includes/config.php';
// Xử lý thêm vào giỏ hàng
if (isset($_POST['add_to_cart'])) {
    // Kiểm tra đăng nhập
    if (!isset($_SESSION['user_id'])) {
        header("Location: pages/login.php");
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
    header("Location: index.php?added_to_cart=true");
    exit();
}
// Lấy sản phẩm từ database
$stmt = $pdo->prepare("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.featured = 1 AND p.status = 1 
    ORDER BY p.created_at DESC 
    LIMIT 8
");
$stmt->execute();
$products = $stmt->fetchAll();
// Lấy danh mục
$stmt = $pdo->prepare("SELECT * FROM categories WHERE parent_id IS NULL");
$stmt->execute();
$categories = $stmt->fetchAll();
$featured_products = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.featured = 1 AND p.status = 1 
    ORDER BY p.created_at DESC 
    LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cửa Hàng Thời Trang TShop - OpenCart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background-color: #f8f8f8;
            color: #333;
            line-height: 1.6;
        }
        /* Top bar */
        .top-bar {
            background-color: #f5f5f5;
            padding: 8px 0;
            border-bottom: 1px solid #e5e5e5;
            font-size: 13px;
        }
        .top-bar-container {
            display: flex;
            justify-content: space-between;
            width: 95%;
            max-width: 1200px;
            margin: 0 auto;
        }
        .top-bar-left, .top-bar-right {
            display: flex;
            align-items: center;
        }
        .top-bar a {
            color: #555;
            text-decoration: none;
            margin-right: 15px;
        }
        .top-bar a:hover {
            color: #e74c3c;
        }
        /* Header */
        header {
            background-color: #fff;
            padding: 15px 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }       
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 95%;
            max-width: 1200px;
            margin: 0 auto;
        }       
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #e74c3c;
        }        
        .search-cart {
            display: flex;
            align-items: center;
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
        }
        
        .search-box button {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 0 4px 4px 0;
            cursor: pointer;
        }
        
        .cart-btn {
            background: #f8f8f8;
            border: 1px solid #ddd;
            padding: 10px 15px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .cart-btn i {
            margin-right: 5px;
            color: #e74c3c;
        }
        
        /* Navigation */
        nav {
            background: #e74c3c;
        }
        
        .nav-container {
            width: 95%;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .main-menu {
            display: flex;
            list-style: none;
        }
        
        .main-menu li {
            position: relative;
        }
        
        .main-menu a {
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            display: block;
            font-weight: 500;
            transition: background 0.3s;
        }
        
        .main-menu a:hover {
            background: #c0392b;
        }
        
        /* Main content */
        .main-container {
            display: flex;
            width: 95%;
            max-width: 1200px;
            margin: 20px auto;
            gap: 20px;
        }
        
        /* Sidebar */
        .sidebar {
            width: 25%;
        }
        
        .sidebar-box {
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .sidebar-title {
            background: #f5f5f5;
            padding: 12px 15px;
            font-weight: bold;
            border-bottom: 1px solid #ddd;
            color: #333;
        }
        
        .sidebar-content {
            padding: 15px;
        }
        
        .category-list {
            list-style: none;
        }
        
        .category-list li {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .category-list li:last-child {
            border-bottom: none;
        }
        
        .category-list a {
            color: #555;
            text-decoration: none;
            display: flex;
            justify-content: space-between;
        }
        
        .category-list a:hover {
            color: #e74c3c;
        }
        
        /* Products */
        .products-section {
            width: 75%;
        }
        
        .section-title {
            background: #f5f5f5;
            padding: 12px 15px;
            font-weight: bold;
            border: 1px solid #ddd;
            border-radius: 5px 5px 0 0;
            margin-bottom: 0;
            color: #333;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            padding: 20px;
            border-radius: 0 0 5px 5px;
        }
        
        .product-card {
            text-align: center;
            border: 1px solid #eee;
            padding: 15px;
            border-radius: 5px;
            transition: transform 0.3s;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .product-image {
            height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }
        
        .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
            border-radius: 5px;
        }
        
        .product-name {
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }
        
        .product-price {
            color: #e74c3c;
            font-weight: bold;
            font-size: 18px;
            margin-bottom: 10px;
        }
        
        .add-to-cart {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .add-to-cart:hover {
            background: #c0392b;
        }
        
        /* Services */
        .services {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin: 30px 0;
        }
        
        .service-box {
            text-align: center;
            padding: 20px;
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .service-box i {
            font-size: 32px;
            color: #e74c3c;
            margin-bottom: 15px;
        }
        
        .service-title {
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        /* Footer */
        footer {
            background: #f5f5f5;
            border-top: 1px solid #ddd;
            padding: 40px 0 20px;
        }
        
        .footer-container {
            width: 95%;
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 30px;
        }
        
        .footer-column h4 {
            font-size: 16px;
            margin-bottom: 20px;
            color: #333;
            position: relative;
            padding-bottom: 10px;
        }
        
        .footer-column h4:after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 40px;
            height: 2px;
            background: #e74c3c;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 10px;
        }
        
        .footer-links a {
            color: #666;
            text-decoration: none;
        }
        
        .footer-links a:hover {
            color: #e74c3c;
        }
        
        .copyright {
            text-align: center;
            padding: 20px 0;
            margin-top: 30px;
            border-top: 1px solid #ddd;
            color: #666;
            font-size: 14px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-info a {
            color: #555;
            text-decoration: none;
        }
        
        .user-info a:hover {
            color: #e74c3c;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .products-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .services {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .footer-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
            }
            
            .sidebar, .products-section {
                width: 100%;
            }
            
            .header-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .search-box input {
                width: 200px;
            }
            
            .footer-container {
                grid-template-columns: 1fr;
            }
        }
        .modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 0;
    border-radius: 8px;
    width: 90%;
    max-width: 600px;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.modal-header {
    background: #e74c3c;
    color: white;
    padding: 15px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-radius: 8px 8px 0 0;
}

.modal-header h3 {
    margin: 0;
}

.close {
    color: white;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.close:hover {
    color: #f1f1f1;
}

.modal-body {
    padding: 20px;
    max-height: 400px;
    overflow-y: auto;
}

.modal-footer {
    padding: 15px 20px;
    background: #f8f9fa;
    border-top: 1px solid #ddd;
    border-radius: 0 0 8px 8px;
}

.cart-total {
    text-align: right;
    margin-bottom: 15px;
    font-size: 18px;
}

.cart-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}

.btn-view-cart {
    background: #3498db;
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 4px;
}

.btn-checkout {
    background: #27ae60;
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 4px;
}

/* Cart item styles */
.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.cart-item:last-child {
    border-bottom: none;
}

.cart-item-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.cart-item-image {
    width: 50px;
    height: 50px;
    object-fit: cover;
    border-radius: 4px;
}

.cart-item-details {
    flex: 1;
}

.cart-item-name {
    font-weight: 600;
    margin-bottom: 5px;
}

.cart-item-price {
    color: #e74c3c;
    font-weight: bold;
}

.cart-item-quantity {
    display: flex;
    align-items: center;
    gap: 10px;
}

.quantity-btn {
    background: #f8f9fa;
    border: 1px solid #ddd;
    width: 30px;
    height: 30px;
    border-radius: 4px;
    cursor: pointer;
}

.quantity-input {
    width: 50px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 5px;
}

.remove-btn {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 5px 10px;
    border-radius: 4px;
    cursor: pointer;
    margin-left: 10px;
}

.empty-cart {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.empty-cart i {
    font-size: 48px;
    color: #bdc3c7;
    margin-bottom: 15px;
}
.close {
    color: white;
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: red;
}

.close:hover {
    background: darkred;
    transform: rotate(90deg);
}
@keyframes slideOut {
    from { 
        transform: translateX(0); 
        opacity: 1; 
        max-height: 100px;
    }
    to { 
        transform: translateX(-100%); 
        opacity: 0; 
        max-height: 0;
        padding: 0;
        margin: 0;
    }
}

.cart-item {
    transition: all 0.3s ease;
    overflow: hidden;
}

.quantity-btn {
    background: #f8f9fa;
    border: 1px solid #ddd;
    width: 30px;
    height: 30px;
    border-radius: 4px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.quantity-btn:hover {
    background: #e9ecef;
    border-color: #adb5bd;
}

.quantity-btn:active {
    transform: scale(0.9);
}

.quantity-input {
    width: 50px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 5px;
    margin: 0 5px;
}

.remove-btn {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 4px;
    cursor: pointer;
    margin-left: 10px;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 5px;
}

.remove-btn:hover {
    background: #c0392b;
    transform: scale(1.05);
}

.remove-btn:active {
    transform: scale(0.95);
}
/* ========== SIDEBAR DANH MỤC DROPDOWN ========== */
.sidebar-box {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 20px;
    overflow: hidden;
}

.sidebar-title {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    padding: 15px 20px;
    font-weight: bold;
    border-bottom: 1px solid #ddd;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: all 0.3s ease;
}

.sidebar-title:hover {
    background: linear-gradient(135deg, #c0392b, #a93226);
}

.sidebar-title i {
    transition: transform 0.3s ease;
}

.sidebar-title.expanded i {
    transform: rotate(180deg);
}

.sidebar-content {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.4s ease;
}

.sidebar-content.expanded {
    max-height: 400px;
}

.category-list {
    list-style: none;
    padding: 0;
    margin: 0;
    max-height: 350px;
    overflow-y: auto;
}

.category-list::-webkit-scrollbar {
    width: 6px;
}

.category-list::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.category-list::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

.category-list::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

.category-list li {
    border-bottom: 1px solid #f0f0f0;
    transition: all 0.2s ease;
}

.category-list li:last-child {
    border-bottom: none;
}

.category-list li:hover {
    background: #f8f9fa;
}

.category-list a {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 20px;
    color: #333;
    text-decoration: none;
    transition: all 0.2s ease;
}

.category-list a:hover {
    color: #e74c3c;
    padding-left: 25px;
}

.category-list span {
    background: #e74c3c;
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
}

/* Hiệu ứng active cho danh mục */
.category-list li.active {
    background: #e8f4ff;
    border-left: 3px solid #3498db;
}

.category-list li.active a {
    color: #3498db;
    font-weight: 600;
}

/* Animation cho dropdown */
@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.sidebar-content.expanded {
    animation: slideDown 0.3s ease;
}
/* Hiệu ứng cho từng category item */
.category-list li {
    position: relative;
    overflow: hidden;
}

.category-list li:before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 3px;
    background: #e74c3c;
    transform: scaleY(0);
    transition: transform 0.2s ease;
}

.category-list li:hover:before {
    transform: scaleY(1);
}

/* Hiệu ứng ripple khi click */
.category-list a {
    position: relative;
    overflow: hidden;
}

.category-list a:after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    background: rgba(231, 76, 60, 0.1);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    transition: width 0.3s, height 0.3s;
}

.category-list a:active:after {
    width: 100px;
    height: 100px;
}
.services-list {
    padding: 10px 0;
}

.service-item {
    display: flex;
    align-items: center;
    padding: 12px 15px;
    border-bottom: 1px solid #f0f0f0;
    transition: all 0.3s ease;
    cursor: pointer;
}

.service-item:hover {
    background: #f8f9fa;
    transform: translateX(5px);
}

.service-item:last-child {
    border-bottom: none;
}

.service-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 15px;
    flex-shrink: 0;
}

.service-icon i {
    color: white;
    font-size: 16px;
}

.service-info {
    flex: 1;
}

.service-title {
    font-weight: 600;
    color: #2c3e50;
    font-size: 14px;
    margin-bottom: 3px;
}

.service-desc {
    color: #666;
    font-size: 12px;
}

/* Màu sắc đa dạng cho các service icon */
.service-item:nth-child(2) .service-icon {
    background: linear-gradient(135deg, #3498db, #2980b9);
}

.service-item:nth-child(3) .service-icon {
    background: linear-gradient(135deg, #27ae60, #219a52);
}

.service-item:nth-child(4) .service-icon {
    background: linear-gradient(135deg, #f39c12, #d35400);
}

.service-item:nth-child(5) .service-icon {
    background: linear-gradient(135deg, #9b59b6, #8e44ad);
}

.service-item:nth-child(6) .service-icon {
    background: linear-gradient(135deg, #e67e22, #d35400);
}

/* Hiệu ứng click */
.service-item:active {
    transform: scale(0.98);
}

/* Responsive */
@media (max-width: 768px) {
    .service-item {
        padding: 10px 12px;
    }
    
    .service-icon {
        width: 35px;
        height: 35px;
        margin-right: 12px;
    }
    
    .service-icon i {
        font-size: 14px;
    }
    
    .service-title {
        font-size: 13px;
    }
    
    .service-desc {
        font-size: 11px;
    }
}   
/* ========== FEATURED PRODUCTS SLIDER ========== */
.featured-slider-container {
    position: relative;
    background: white;
    border: 1px solid #ddd;
    border-top: none;
    padding: 20px;
    border-radius: 0 0 5px 5px;
    overflow: hidden;
}

.featured-slider {
    position: relative;
    height: 280px;
}

.slider-row {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    transform: translateX(100%);
    transition: all 0.8s ease-in-out;
}

.slider-row.active {
    opacity: 1;
    transform: translateX(0);
}

.slider-row.row-2 {
    transform: translateX(-100%);
}

.slider-row.row-2.active {
    transform: translateX(0);
}

.products-grid-horizontal {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    height: 100%;
}

.product-card-horizontal {
    display: flex;
    flex-direction: column;
    text-align: center;
    border: 1px solid #eee;
    padding: 15px;
    border-radius: 8px;
    transition: all 0.3s ease;
    background: white;
    height: 100%;
    position: relative;
}

.product-card-horizontal:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.product-card-horizontal .product-image {
    height: 120px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 10px;
}

.product-card-horizontal .product-image img {
    max-width: 100%;
    max-height: 100%;
    object-fit: cover;
    border-radius: 5px;
}

.product-info-horizontal {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.product-card-horizontal .product-name {
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
    font-size: 14px;
    line-height: 1.3;
    /* Sửa lỗi -webkit-line-clamp */
    height: 36px;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    /* Fallback cho trình duyệt không hỗ trợ */
    display: -moz-box;
    -moz-line-clamp: 2;
    -moz-box-orient: vertical;
    display: box;
    line-clamp: 2;
    box-orient: vertical;
}

/* Fallback cho trình duyệt không hỗ trợ line-clamp */
.product-card-horizontal .product-name.fallback {
    height: 36px;
    overflow: hidden;
    position: relative;
}

.product-card-horizontal .product-name.fallback::after {
    content: '...';
    position: absolute;
    bottom: 0;
    right: 0;
    background: white;
    padding: 0 5px;
}

.product-card-horizontal .product-price {
    color: #e74c3c;
    font-weight: bold;
    margin-bottom: 10px;
    font-size: 15px;
    margin-top: auto; /* Đẩy giá xuống dưới cùng */
}

.product-card-horizontal .original-price {
    text-decoration: line-through;
    color: #999;
    font-size: 13px;
    margin-right: 5px;
}

.product-card-horizontal .add-to-cart {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 8px 12px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 13px;
    transition: background 0.3s;
    margin-top: 5px;
}

.product-card-horizontal .add-to-cart:hover {
    background: #c0392b;
}

.slider-dots {
    display: flex;
    justify-content: center;
    margin-top: 20px;
    gap: 10px;
}

.dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #ddd;
    cursor: pointer;
    transition: all 0.3s ease;
}

.dot.active {
    background: #e74c3c;
    transform: scale(1.2);
}

.dot:hover {
    background: #c0392b;
}

/* Hiệu ứng chuyển slide nâng cao */
@keyframes slideInFromRight {
    from {
        opacity: 0;
        transform: translateX(100px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes slideInFromLeft {
    from {
        opacity: 0;
        transform: translateX(-100px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.slider-row.row-1.active .product-card-horizontal {
    animation: slideInFromRight 0.6s ease forwards;
}

.slider-row.row-1.active .product-card-horizontal:nth-child(1) { animation-delay: 0.1s; }
.slider-row.row-1.active .product-card-horizontal:nth-child(2) { animation-delay: 0.2s; }
.slider-row.row-1.active .product-card-horizontal:nth-child(3) { animation-delay: 0.3s; }
.slider-row.row-1.active .product-card-horizontal:nth-child(4) { animation-delay: 0.4s; }

.slider-row.row-2.active .product-card-horizontal {
    animation: slideInFromLeft 0.6s ease forwards;
}

.slider-row.row-2.active .product-card-horizontal:nth-child(1) { animation-delay: 0.1s; }
.slider-row.row-2.active .product-card-horizontal:nth-child(2) { animation-delay: 0.2s; }
.slider-row.row-2.active .product-card-horizontal:nth-child(3) { animation-delay: 0.3s; }
.slider-row.row-2.active .product-card-horizontal:nth-child(4) { animation-delay: 0.4s; }

/* Responsive */
@media (max-width: 1200px) {
    .products-grid-horizontal {
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }
    
    .featured-slider {
        height: 500px;
    }
}

@media (max-width: 768px) {
    .products-grid-horizontal {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    
    .featured-slider {
        height: 800px;
    }
    
    .product-card-horizontal {
        padding: 10px;
        flex-direction: row;
        text-align: left;
        gap: 15px;
    }
    
    .product-card-horizontal .product-image {
        height: 80px;
        width: 80px;
        margin-bottom: 0;
        flex-shrink: 0;
    }
    
    .product-info-horizontal {
        flex: 1;
    }
}

@media (max-width: 480px) {
    .featured-slider-container {
        padding: 10px;
    }
    
    .product-card-horizontal {
        padding: 8px;
    }
    
    .product-card-horizontal .product-name {
        font-size: 13px;
        height: 32px;
    }
}
/* ========== LAYOUT FIXES ========== */
.main-content-area {
    width: 75%;
    display: flex;
    flex-direction: column;
    gap: 30px; /* Tạo khoảng cách giữa các section */
}

.products-section {
    width: 100%;
}

.services-section {
    width: 100%;
    margin-top: 20px;
}

/* Services grid fix */
.services-section .services {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin: 0; /* Reset margin */
}

.services-section .service-box {
    text-align: center;
    padding: 20px;
    background: white;
    border: 1px solid #ddd;
    border-radius: 5px;
    margin: 0; /* Reset margin */
}

.services-section .service-box i {
    font-size: 32px;
    color: #e74c3c;
    margin-bottom: 15px;
}

.services-section .service-title {
    font-weight: bold;
    margin-bottom: 10px;
}

/* Footer fix */
footer {
    background: #f5f5f5;
    border-top: 1px solid #ddd;
    padding: 40px 0 20px;
    margin-top: 50px; /* Tạo khoảng cách với content trên */
    width: 100%;
    clear: both; /* Đảm bảo footer nằm dưới cùng */
}

/* Đảm bảo main-container không ảnh hưởng đến footer */
.main-container {
    display: flex;
    width: 95%;
    max-width: 1200px;
    margin: 20px auto;
    gap: 20px;
    min-height: auto; /* Reset min-height */
}

/* Slider container fix */
.featured-slider-container {
    position: relative;
    background: white;
    border: 1px solid #ddd;
    border-top: none;
    padding: 20px;
    border-radius: 0 0 5px 5px;
    overflow: hidden;
    margin-bottom: 0; /* Reset margin */
}

/* Responsive fixes */
@media (max-width: 992px) {
    .main-container {
        flex-direction: column;
    }
    
    .sidebar, 
    .main-content-area {
        width: 100%;
    }
    
    .services-section .services {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .services-section .services {
        grid-template-columns: 1fr;
    }
    
    .main-content-area {
        gap: 20px;
    }
}

/* Clear floats để tránh ảnh hưởng layout */
.clearfix::after {
    content: "";
    clear: both;
    display: table;
}
/* Search suggestions */
.search-box {
    position: relative;
    display: flex;
    margin-right: 20px;
}

.search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ddd;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    z-index: 1000;
    max-height: 400px;
    overflow-y: auto;
}

.suggestions-header {
    padding: 10px 15px;
    background: #f8f9fa;
    font-weight: bold;
    color: #333;
    border-bottom: 1px solid #eee;
}

.suggestion-item {
    display: flex;
    align-items: center;
    padding: 10px 15px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background 0.2s;
}

.suggestion-item:hover {
    background: #f8f9fa;
}

.suggestion-item:last-child {
    border-bottom: none;
}

.suggestion-image {
    width: 40px;
    height: 40px;
    margin-right: 10px;
    flex-shrink: 0;
}

.suggestion-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 4px;
}

.suggestion-info {
    flex: 1;
}

.suggestion-name {
    font-size: 14px;
    color: #333;
    margin-bottom: 3px;
}

.suggestion-name mark {
    background: #ffeb3b;
    color: #333;
    padding: 0 2px;
    border-radius: 2px;
}

.suggestion-price {
    font-size: 12px;
}

.suggestion-price .original-price {
    text-decoration: line-through;
    color: #999;
    margin-right: 5px;
}

.suggestion-price .sale-price {
    color: #e74c3c;
    font-weight: bold;
}

.suggestion-footer {
    padding: 10px 15px;
    text-align: center;
    background: #f8f9fa;
    border-top: 1px solid #eee;
}

.suggestion-footer a {
    color: #3498db;
    text-decoration: none;
    font-weight: bold;
}

.suggestion-footer a:hover {
    text-decoration: underline;
}

/* Responsive search */
@media (max-width: 768px) {
    .search-box input {
        width: 200px;
    }
    
    .search-suggestions {
        width: 300px;
        left: -50px;
    }
}
    </style>
</head>
<body>
    <!-- Top bar -->
    <div class="top-bar">
        <div class="top-bar-container">
            <div class="top-bar-left">
                <a></i>Niềm vui của bạn là thành công của chúng tôi🎉</a>
            </div>
            <div class="top-bar-right">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <div class="user-info">
                        <span>Xin chào, <?php echo $_SESSION['full_name'] ?? $_SESSION['username']; ?></span>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                            <a href="admin/dashboard.php"><i class="fas fa-cog"></i> Quản trị</a>
                        <?php endif; ?>
                        <a href="pages/logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                    </div>
                <?php else: ?>
                    <a href="pages/login.php"><i class="fas fa-user"></i> Tài khoản</a>
                    <a href="#"><i class="fas fa-heart"></i> Yêu thích</a>
                   
                    <a href="pages/login.php"><i class="fas fa-sign-in-alt"></i> Đăng nhập</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Header -->
    <header>
        <div class="header-container">
            <div class="logo">TShop Fashion</div>
            <div class="search-cart">
                <form method="GET" action="pages/search.php" class="search-box" id="searchForm">
                   <input type="text" name="q" placeholder="Tìm kiếm sản phẩm..." id="searchInput" autocomplete="off">
                   <button type="submit"><i class="fas fa-search"></i></button>
                       <div class="search-suggestions" id="searchSuggestions" style="display: none;"></div>
                </form>
                <div class="cart-btn">
                    <a href="pages/cart.php" style="color: inherit; text-decoration: none; display: flex; align-items: center; gap: 5px;">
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
            <li><a href="index.php">TRANG CHỦ</a></li>
            <?php foreach($categories as $category): ?>
            <li><a href="pages/category.php?id=<?php echo $category['id']; ?>"><?php echo strtoupper($category['name']); ?></a></li>
            <?php endforeach; ?>
            <li><a href="pages/order_history.php">LỊCH SỬ ĐƠN HÀNG</a></li>
        </ul>
    </div>
    </nav>
    
    <!-- Main content -->
    <!-- Main content -->
<div class="main-container">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-box">
            <div class="sidebar-title" onclick="toggleSidebarCategories()">
                <span>DANH MỤC SẢN PHẨM</span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="sidebar-content" id="sidebar-categories">
                <ul class="category-list">
                    <?php foreach($categories as $category): ?>
                    <li>
                        <a href="pages/category.php?id=<?php echo $category['id']; ?>">
                            <?php echo $category['name']; ?> 
                            <span><?php 
                                $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
                                $count_stmt->execute([$category['id']]);
                                $count = $count_stmt->fetch()['count'];
                                echo $count;
                            ?></span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        
        <div class="sidebar-box">
            <div class="sidebar-title" onclick="toggleServices()">
                <span>DỊCH VỤ & HỖ TRỢ</span>
                <i class="fas fa-chevron-down"></i>
            </div>
            <div class="sidebar-content" id="services-content">
                <div class="services-list">
                    <div class="service-item">
                        <div class="service-icon">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <div class="service-info">
                            <div class="service-title">MIỄN PHÍ VẬN CHUYỂN</div>
                            <div class="service-desc">Cho đơn từ 149K</div>
                        </div>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="service-info">
                            <div class="service-title">BẢO HÀNH CHÍNH HÃNG</div>
                            <div class="service-desc">12 tháng toàn quốc</div>
                        </div>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <div class="service-info">
                            <div class="service-title">THANH TOÁN LINH HOẠT</div>
                            <div class="service-desc">COD, Chuyển khoản</div>
                        </div>
                    </div>
                    
                    <div class="service-item">
                        <div class="service-icon">
                            <i class="fas fa-undo-alt"></i>
                        </div>
                        <div class="service-info">
                            <div class="service-title">ĐỔI TRẢ DỄ DÀNG</div>
                            <div class="service-desc">Trong 5 ngày</div>
                        </div>
                    </div>
                       
                    <div class="service-item">
                        <div class="service-icon">
                            <i class="fas fa-gift"></i>
                        </div>
                        <div class="service-info">
                            <div class="service-title">QUÀ TẶNG HẤP DẪN</div>
                            <div class="service-desc">Voucher giảm giá</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content Area -->
    <div class="main-content-area">
        <!-- Products section -->
        <div class="products-section">
            <h3 class="section-title">SẢN PHẨM NỔI BẬT</h3>
            
            <?php if(count($featured_products) >= 4): ?>
            <!-- Slider Container -->
            <div class="featured-slider-container">
                <div class="featured-slider">
                    <!-- Hàng 1 -->
                    <div class="slider-row row-1 active">
                        <div class="products-grid-horizontal">
                            <?php 
                            $first_row = array_slice($featured_products, 0, 4);
                            foreach($first_row as $index => $product): 
                            ?>
                            <div class="product-card-horizontal" data-index="<?php echo $index; ?>">
                                <div class="product-image">
                                    <?php if(!empty($product['image'])): ?>
                                      <img src="assets/anh/products/<?php echo $product['image']; ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php else: ?>
                                      <img src="https://via.placeholder.com/200" 
                                        alt="<?php echo htmlspecialchars($product['name']); ?>">
                                     <?php endif; ?>
                                </div>
                                <div class="product-info-horizontal">
                                    <div class="product-name" title="<?php echo htmlspecialchars($product['name']); ?>">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </div>
                                    <div class="product-price">
                                        <?php if($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                                            <span class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                                            <span class="sale-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>đ</span>
                                        <?php else: ?>
                                            <?php echo number_format($product['price'], 0, ',', '.'); ?>đ
                                        <?php endif; ?>
                                    </div>
                                    <button class="add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-cart-plus"></i> Thêm vào giỏ
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Hàng 2 -->
                    <div class="slider-row row-2">
                        <div class="products-grid-horizontal">
                            <?php 
                            $second_row = array_slice($featured_products, 4, 4);
                            foreach($second_row as $index => $product): 
                            ?>
                            <div class="product-card-horizontal" data-index="<?php echo $index + 4; ?>">
                                <div class="product-image">
                                    <?php if(!empty($product['image'])): ?>
                                      <img src="assets/anh/products/<?php echo $product['image']; ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                                    <?php else: ?>
                                      <img src="https://via.placeholder.com/200" 
                                        alt="<?php echo htmlspecialchars($product['name']); ?>">
                                     <?php endif; ?>
                                </div>
                                <div class="product-info-horizontal">
                                    <div class="product-name" title="<?php echo htmlspecialchars($product['name']); ?>">
                                        <?php echo htmlspecialchars($product['name']); ?>
                                    </div>
                                    <div class="product-price">
                                        <?php if($product['sale_price'] && $product['sale_price'] < $product['price']): ?>
                                            <span class="original-price"><?php echo number_format($product['price'], 0, ',', '.'); ?>đ</span>
                                            <span class="sale-price"><?php echo number_format($product['sale_price'], 0, ',', '.'); ?>đ</span>
                                        <?php else: ?>
                                            <?php echo number_format($product['price'], 0, ',', '.'); ?>đ
                                        <?php endif; ?>
                                    </div>
                                    <button class="add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-cart-plus"></i> Thêm vào giỏ
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Navigation dots -->
                <div class="slider-dots">
                    <span class="dot active" data-slide="0"></span>
                    <span class="dot" data-slide="1"></span>
                </div>
            </div>
            <?php else: ?>
            <div style="background: white; padding: 40px; text-align: center; border: 1px solid #ddd; border-top: none;">
                <i class="fas fa-box-open" style="font-size: 48px; color: #bdc3c7; margin-bottom: 15px;"></i>
                <h4 style="color: #666; margin-bottom: 10px;">Chưa có đủ sản phẩm nổi bật</h4>
                <p style="color: #999;">Cần ít nhất 4 sản phẩm được đánh dấu nổi bật để hiển thị slider</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Services Section - ĐẶT RIÊNG RA NGOÀI -->
        <div class="services-section">
            <div class="services">
                <div class="service-box">
                    <i class="fas fa-headset"></i>
                    <div class="service-title">TƯ VẤN MIỄN PHÍ</div>
                    <p>Đội ngũ tư vấn 24/7</p>
                </div>
                
                <div class="service-box">
                    <i class="fas fa-money-bill-wave"></i>
                    <div class="service-title">THANH TOÁN KHI NHẬN HÀNG</div>
                    <p>Kiểm tra hàng trước khi thanh toán</p>
                </div>
                
                <div class="service-box">
                    <i class="fas fa-truck"></i>
                    <div class="service-title">GIAO MIỄN PHÍ TRONG 10KM</div>
                    <p>Miễn phí vận chuyển trong nội thành</p>
                </div>
                
                <div class="service-box">
                    <i class="fas fa-shield-alt"></i>
                    <div class="service-title">ĐẢM BẢO CHẤT LƯỢNG</div>
                    <p>Cam kết hàng chính hãng</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer - ĐẶT NGOÀI CÙNG -->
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
                <li><a href="pages/login.php">Tài khoản của tôi</a></li>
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
// Đảm bảo DOM đã load xong
document.addEventListener('DOMContentLoaded', function() {
    initializeCartSystem();
});
// ========== XỬ LÝ SIDEBAR DANH MỤC ==========
function toggleSidebarCategories() {
    const sidebarContent = document.getElementById('sidebar-categories');
    const sidebarTitle = document.querySelector('.sidebar-title');
    
    sidebarContent.classList.toggle('expanded');
    sidebarTitle.classList.toggle('expanded');
}

// Tự động mở sidebar categories trên desktop
document.addEventListener('DOMContentLoaded', function() {
    if (window.innerWidth > 768) {
        // Tự động mở sidebar categories trên desktop
        setTimeout(() => {
            const sidebarContent = document.getElementById('sidebar-categories');
            const sidebarTitle = document.querySelector('.sidebar-title');
            
            if (sidebarContent && sidebarTitle) {
                sidebarContent.classList.add('expanded');
                sidebarTitle.classList.add('expanded');
            }
        }, 500);
    }
    
    // Đóng sidebar categories khi click ra ngoài (mobile)
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            const sidebarBox = document.querySelector('.sidebar-box');
            const sidebarTitle = document.querySelector('.sidebar-title');
            
            if (sidebarBox && !sidebarBox.contains(e.target) && !sidebarTitle.contains(e.target)) {
                const sidebarContent = document.getElementById('sidebar-categories');
                if (sidebarContent && sidebarContent.classList.contains('expanded')) {
                    sidebarContent.classList.remove('expanded');
                    sidebarTitle.classList.remove('expanded');
                }
            }
        }
    });
});

// Xử lý responsive
window.addEventListener('resize', function() {
    const sidebarContent = document.getElementById('sidebar-categories');
    const sidebarTitle = document.querySelector('.sidebar-title');
    
    if (window.innerWidth > 768) {
        // Trên desktop - luôn mở
        if (sidebarContent && sidebarTitle) {
            sidebarContent.classList.add('expanded');
            sidebarTitle.classList.add('expanded');
        }
    } else {
        // Trên mobile - đóng
        if (sidebarContent && sidebarTitle) {
            sidebarContent.classList.remove('expanded');
            sidebarTitle.classList.remove('expanded');
        }
    }
});
function toggleServices() {
    const servicesContent = document.getElementById('services-content');
    const servicesTitle = document.querySelectorAll('.sidebar-title')[1]; // Title thứ 2
    
    servicesContent.classList.toggle('expanded');
    servicesTitle.classList.toggle('expanded');
}

// Thêm sự kiện click cho từng service item
document.addEventListener('DOMContentLoaded', function() {
    const serviceItems = document.querySelectorAll('.service-item');
    
    serviceItems.forEach(item => {
        item.addEventListener('click', function() {
            // Hiệu ứng feedback khi click
            this.style.background = '#e8f4ff';
            setTimeout(() => {
                this.style.background = '';
            }, 300);
            
            // Có thể thêm hành động cụ thể ở đây
            const serviceTitle = this.querySelector('.service-title').textContent;
            console.log('Service clicked:', serviceTitle);
            
            // Ví dụ: Mở modal hoặc chuyển trang
            if (serviceTitle.includes('HỖ TRỢ 24/7')) {
                alert('📞 Gọi ngay: 0352086239\nChúng tôi sẵn sàng hỗ trợ bạn!');
            }
        });
    });
    
    // Tự động mở services trên desktop
    if (window.innerWidth > 768) {
        setTimeout(() => {
            const servicesContent = document.getElementById('services-content');
            const servicesTitle = document.querySelectorAll('.sidebar-title')[1];
            
            if (servicesContent && servicesTitle) {
                servicesContent.classList.add('expanded');
                servicesTitle.classList.add('expanded');
            }
        }, 800); // Mở sau danh mục một chút
    }
});
function initializeCartSystem() {
    // 1. Khởi tạo modal giỏ hàng
    initializeCartModal();
    
    // 2. Khởi tạo nút thêm vào giỏ hàng
    initializeAddToCartButtons();
}

// ========== PHẦN MODAL GIỎ HÀNG ==========
function initializeCartModal() {
    // Xử lý nút X đóng modal
    const closeBtn = document.querySelector('.close');
    if (closeBtn) {
        closeBtn.addEventListener('click', function() {
            closeCartModal();
        });
    }
    // Xử lý click icon giỏ hàng để mở modal
    const cartBtn = document.querySelector('.cart-btn');
    if (cartBtn) {
        cartBtn.addEventListener('click', function(e) {
            e.preventDefault();
            openCartModal();
        });
    }
    // Đóng modal bằng phím ESC
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeCartModal();
        }
    });
    // Đóng modal khi click bên ngoài
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('cartModal');
        if (event.target === modal) {
            closeCartModal();
        }
    });
}
// Hàm mở modal giỏ hàng
function openCartModal() {
    const modal = document.getElementById('cartModal');
    if (modal) {
        modal.style.display = 'block';
        loadCartContent();
    }
}
// Hàm đóng modal giỏ hàng
function closeCartModal() {
    const modal = document.getElementById('cartModal');
    if (modal) {
        modal.style.display = 'none';
    }
}
// Load nội dung giỏ hàng bằng AJAX
function loadCartContent() {
    const cartContent = document.getElementById('cartContent');
    if (!cartContent) return;
    
    cartContent.innerHTML = '<div class="loading">Đang tải giỏ hàng...</div>';
    
    fetch('pages/ajax_cart.php')
        .then(response => response.text())
        .then(data => {
            cartContent.innerHTML = data;
            updateCartTotal();
            
            // Gọi hàm khởi tạo từ ajax_cart.php
            if (typeof initializeCartActions === 'function') {
                initializeCartActions();
            } else {
                // Fallback: tự khởi tạo
                initializeCartItemActions();
            }
        })
        .catch(error => {
            cartContent.innerHTML = '<div class="empty-cart">Lỗi tải giỏ hàng</div>';
        });
}
// Cập nhật tổng tiền trong modal
function updateCartTotal() {
    let total = 0;
    document.querySelectorAll('.cart-item').forEach(item => {
        const priceElement = item.querySelector('.cart-item-price');
        const quantityInput = item.querySelector('.quantity-input');
        if (priceElement && quantityInput) {
            const price = parseFloat(priceElement.textContent.replace(/[^\d]/g, ''));
            const quantity = parseInt(quantityInput.value);
            total += price * quantity;
        }
    });
    const cartTotalElement = document.getElementById('cartTotal');
    if (cartTotalElement) {
        cartTotalElement.textContent = new Intl.NumberFormat('vi-VN').format(total) + 'đ';
    }
}
function initializeCartItemActions() {
    console.log('Đang khởi tạo cart actions...');
    
    // Gắn sự kiện cho nút + -
    document.addEventListener('click', function(e) {
        console.log('Click detected:', e.target);
        
        // Xử lý nút + và -
        if (e.target.classList.contains('quantity-btn')) {
            const btn = e.target;
            const quantityContainer = btn.closest('.cart-item-quantity');
            
            if (quantityContainer) {
                const cartId = quantityContainer.getAttribute('data-cart-id');
                const isIncrease = btn.textContent === '+';
                
                console.log('Quantity button clicked:', { cartId, isIncrease });
                
                if (cartId) {
                    updateCartQuantity(cartId, isIncrease ? 1 : -1);
                }
            }
        }
        
        // Xử lý nút xóa
        if (e.target.classList.contains('remove-btn') || 
            (e.target.parentElement && e.target.parentElement.classList.contains('remove-btn'))) {
            
            const btn = e.target.classList.contains('remove-btn') ? e.target : e.target.parentElement;
            const cartId = btn.getAttribute('data-cart-id');
            
            console.log('Remove button clicked:', cartId);
            
            if (cartId && confirm('Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?')) {
                removeFromCart(cartId);
            }
        }
    });
    
    // Xử lý thay đổi số lượng từ input
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('quantity-input')) {
            const input = e.target;
            const quantityContainer = input.closest('.cart-item-quantity');
            
            if (quantityContainer) {
                const cartId = quantityContainer.getAttribute('data-cart-id');
                const newQuantity = parseInt(input.value);
                
                console.log('Quantity input changed:', { cartId, newQuantity });
                
                if (cartId && newQuantity > 0) {
                    updateCartQuantity(cartId, 0, newQuantity);
                } else if (newQuantity < 1) {
                    input.value = 1;
                }
            }
        }
    });
}

// Cập nhật số lượng sản phẩm
function updateCartQuantity(cartId, change, newQuantity = null) {
    console.log('Updating cart quantity:', { cartId, change, newQuantity });
    
    const quantityContainer = document.querySelector(`.cart-item-quantity[data-cart-id="${cartId}"]`);
    if (!quantityContainer) {
        console.error('Không tìm thấy quantity container cho cartId:', cartId);
        return;
    }
    
    const quantityInput = quantityContainer.querySelector('.quantity-input');
    let currentQuantity = parseInt(quantityInput.value);
    
    if (newQuantity !== null) {
        currentQuantity = newQuantity;
    } else {
        currentQuantity += change;
    }
    
    // Đảm bảo số lượng >= 1
    if (currentQuantity < 1) currentQuantity = 1;
    
    // Cập nhật UI tạm thời
    quantityInput.value = currentQuantity;
    
    // Gửi AJAX request
    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('quantity', currentQuantity);
    formData.append('update_cart', '1');
    
    fetch('pages/ajax_cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.text();
    })
    .then(data => {
        console.log('Update response:', data);
        if (data === 'success') {
            // Cập nhật tổng tiền
            updateCartTotal();
            // Cập nhật số lượng giỏ hàng
            updateCartCount();
        } else {
            alert('Lỗi: ' + data);
            // Reload lại giỏ hàng để đồng bộ
            loadCartContent();
        }
    })
    .catch(error => {
        console.error('Lỗi cập nhật số lượng:', error);
        alert('Có lỗi xảy ra khi cập nhật số lượng!');
    });
}

// Xóa sản phẩm khỏi giỏ hàng
function removeFromCart(cartId) {
    console.log('Removing from cart:', cartId);
    
    const formData = new FormData();
    formData.append('cart_id', cartId);
    formData.append('remove_item', '1');
    
    fetch('pages/ajax_cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.text();
    })
    .then(data => {
        console.log('Remove response:', data);
        if (data === 'success') {
            // Xóa item khỏi UI
            const cartItem = document.querySelector(`.cart-item-quantity[data-cart-id="${cartId}"]`).closest('.cart-item');
            if (cartItem) {
                cartItem.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    cartItem.remove();
                    updateCartTotal();
                    updateCartCount();
                    
                    // Nếu giỏ hàng trống, reload lại nội dung
                    if (document.querySelectorAll('.cart-item').length === 0) {
                        loadCartContent();
                    }
                }, 300);
            }
        } else {
            alert('Lỗi: ' + data);
            // Reload lại giỏ hàng để đồng bộ
            loadCartContent();
        }
    })
    .catch(error => {
        console.error('Lỗi xóa sản phẩm:', error);
        alert('Có lỗi xảy ra khi xóa sản phẩm!');
    });
}

// Cập nhật số lượng giỏ hàng (hiển thị trên header)
function updateCartCount() {
    fetch('pages/ajax_cart.php?action=get_count')
        .then(response => response.json())
        .then(data => {
            const cartCountElement = document.querySelector('.cart-btn span');
            if (cartCountElement) {
                cartCountElement.textContent = `${data.total_items} sản phẩm - ${new Intl.NumberFormat('vi-VN').format(data.total_amount)}đ`;
            }
        })
        .catch(error => console.error('Lỗi cập nhật giỏ hàng:', error));
}
// ========== PHẦN THÊM VÀO GIỎ HÀNG ==========
function initializeAddToCartButtons() {
    document.querySelectorAll('.add-to-cart').forEach(button => {
        // Xóa event listener cũ (nếu có)
        button.replaceWith(button.cloneNode(true));
    });
    
    // Gắn event listener mới
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.getAttribute('data-product-id');
            addToCart(productId);
        });
    });
}

// Hàm thêm sản phẩm vào giỏ hàng
function addToCart(productId, quantity = 1) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    
    const productIdInput = document.createElement('input');
    productIdInput.name = 'product_id';
    productIdInput.value = productId;
    
    const quantityInput = document.createElement('input');
    quantityInput.name = 'quantity';
    quantityInput.value = quantity;
    
    const addToCartInput = document.createElement('input');
    addToCartInput.name = 'add_to_cart';
    addToCartInput.value = '1';
    
    form.appendChild(productIdInput);
    form.appendChild(quantityInput);
    form.appendChild(addToCartInput);
    document.body.appendChild(form);
    
    // Submit form
    form.submit();
}

// ========== KIỂM TRA ĐĂNG NHẬP (Dự phòng) ==========
function isUserLoggedIn() {
    return <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
}

// ========== THÊM CSS ANIMATION ==========
const cartStyle = document.createElement('style');
cartStyle.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
    
    .add-to-cart {
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .add-to-cart:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
    }
    
    .add-to-cart:active {
        transform: scale(0.95);
    }
    
    .close {
        color: white;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }
    
    .close:hover {
        color: #f1f1f1;
        background-color: rgba(255, 255, 255, 0.2);
        transform: rotate(90deg);
    }
`;
document.head.appendChild(cartStyle);
// ========== FEATURED PRODUCTS SLIDER ==========
function initializeFeaturedSlider() {
    let currentSlide = 0;
    const slides = document.querySelectorAll('.slider-row');
    const dots = document.querySelectorAll('.dot');
    const totalSlides = slides.length;
    
    // Kiểm tra hỗ trợ line-clamp
    function checkLineClampSupport() {
        const testElement = document.createElement('div');
        testElement.style.webkitLineClamp = '2';
        return testElement.style.webkitLineClamp === '2';
    }
    
    // Áp dụng fallback nếu không hỗ trợ line-clamp
    if (!checkLineClampSupport()) {
        document.querySelectorAll('.product-name').forEach(name => {
            name.classList.add('fallback');
        });
    }
    
    function showSlide(index) {
        // Ẩn tất cả slides
        slides.forEach(slide => {
            slide.classList.remove('active');
            // Reset animation
            slide.querySelectorAll('.product-card-horizontal').forEach(card => {
                card.style.animation = 'none';
            });
        });
        dots.forEach(dot => dot.classList.remove('active'));
        
        // Hiển thị slide hiện tại
        setTimeout(() => {
            slides[index].classList.add('active');
            dots[index].classList.add('active');
            
            // Kích hoạt lại animation
            setTimeout(() => {
                slides[index].querySelectorAll('.product-card-horizontal').forEach(card => {
                    card.style.animation = '';
                });
            }, 50);
        }, 50);
        
        currentSlide = index;
    }
    
    // Tự động chuyển slide mỗi 4 giây
    let slideInterval = setInterval(() => {
        let nextSlide = (currentSlide + 1) % totalSlides;
        showSlide(nextSlide);
    }, 4000);
    
    // Click dot navigation
    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            clearInterval(slideInterval); // Dừng auto slide khi click manual
            showSlide(index);
            
            // Restart auto slide
            slideInterval = setInterval(() => {
                let nextSlide = (currentSlide + 1) % totalSlides;
                showSlide(nextSlide);
            }, 4000);
        });
    });
    
    // Pause on hover
    const sliderContainer = document.querySelector('.featured-slider-container');
    if (sliderContainer) {
        sliderContainer.addEventListener('mouseenter', () => {
            clearInterval(slideInterval);
        });
        
        sliderContainer.addEventListener('mouseleave', () => {
            slideInterval = setInterval(() => {
                let nextSlide = (currentSlide + 1) % totalSlides;
                showSlide(nextSlide);
            }, 4000);
        });
    }
    
    // Touch swipe support for mobile
    let touchStartX = 0;
    let touchEndX = 0;
    
    if (sliderContainer) {
        sliderContainer.addEventListener('touchstart', e => {
            touchStartX = e.changedTouches[0].screenX;
        });
        
        sliderContainer.addEventListener('touchend', e => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });
    }
    
    function handleSwipe() {
        const swipeThreshold = 50;
        
        if (touchEndX < touchStartX - swipeThreshold) {
            // Swipe left - next slide
            let nextSlide = (currentSlide + 1) % totalSlides;
            showSlide(nextSlide);
        }
        
        if (touchEndX > touchStartX + swipeThreshold) {
            // Swipe right - previous slide
            let prevSlide = (currentSlide - 1 + totalSlides) % totalSlides;
            showSlide(prevSlide);
        }
    }
}

// Khởi tạo slider khi DOM ready
document.addEventListener('DOMContentLoaded', function() {
    // Đảm bảo có đủ sản phẩm featured
    const featuredProducts = <?php echo json_encode($featured_products); ?>;
    
    if (featuredProducts && featuredProducts.length >= 4) {
        initializeFeaturedSlider();
    } else {
        // Fallback: ẩn slider nếu không đủ sản phẩm
        document.querySelector('.featured-slider-container').style.display = 'none';
        document.querySelector('.section-title').textContent = 'Không có sản phẩm nổi bật';
    }
});
// Tìm kiếm real-time với gợi ý
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    const searchSuggestions = document.getElementById('searchSuggestions');
    
    if (searchInput) {
        let timeoutId;
        
        // Xử lý khi người dùng nhập
        searchInput.addEventListener('input', function() {
            clearTimeout(timeoutId);
            const query = this.value.trim();
            
            if (query.length < 2) {
                searchSuggestions.style.display = 'none';
                return;
            }
            
            timeoutId = setTimeout(() => {
                searchProducts(query);
            }, 300);
        });
        
        // Xử lý phím Enter
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchForm.submit();
            }
        });
        
        // Ẩn gợi ý khi click ra ngoài
        document.addEventListener('click', function(e) {
            if (!searchForm.contains(e.target)) {
                searchSuggestions.style.display = 'none';
            }
        });
    }
    
    // Hàm tìm kiếm sản phẩm
    function searchProducts(query) {
        fetch(`pages/ajax_search.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                displaySuggestions(data, query);
            })
            .catch(error => {
                console.error('Lỗi tìm kiếm:', error);
            });
    }
    
    // Hiển thị gợi ý
    function displaySuggestions(products, query) {
        if (products.length === 0) {
            searchSuggestions.style.display = 'none';
            return;
        }
        
        let html = '<div class="suggestions-header">Gợi ý sản phẩm:</div>';
        
        products.forEach(product => {
            // Làm nổi bật từ khóa tìm kiếm
            const productName = highlightText(product.name, query);
            const productPrice = formatPrice(product.price);
            const salePrice = product.sale_price ? formatPrice(product.sale_price) : null;
            
            html += `
                <div class="suggestion-item" data-product-id="${product.id}">
                    <div class="suggestion-image">
                        <img src="assets/anh/products/${product.image}" alt="${product.name}" onerror="this.src='https://via.placeholder.com/50'">
                    </div>
                    <div class="suggestion-info">
                        <div class="suggestion-name">${productName}</div>
                        <div class="suggestion-price">
                            ${salePrice ? 
                                `<span class="original-price">${productPrice}</span>
                                 <span class="sale-price">${salePrice}</span>` : 
                                productPrice
                            }
                        </div>
                    </div>
                </div>
            `;
        });
        
        html += `<div class="suggestion-footer">
                    <a href="pages/search.php?q=${encodeURIComponent(query)}">Xem tất cả kết quả</a>
                 </div>`;
        
        searchSuggestions.innerHTML = html;
        searchSuggestions.style.display = 'block';
    }
    
    // Làm nổi bật từ khóa
    function highlightText(text, query) {
        const regex = new RegExp(`(${query})`, 'gi');
        return text.replace(regex, '<mark>$1</mark>');
    }
    
    // Định dạng giá
    function formatPrice(price) {
        return new Intl.NumberFormat('vi-VN').format(price) + 'đ';
    }
    
    // Xử lý click vào gợi ý
    searchSuggestions.addEventListener('click', function(e) {
        const suggestionItem = e.target.closest('.suggestion-item');
        if (suggestionItem) {
            const productId = suggestionItem.getAttribute('data-product-id');
            window.location.href = `pages/product.php?id=${productId}`;
        }
    });
}); 
</script>

<!-- Modal Giỏ Hàng -->
<div id="cartModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>🛒 GIỎ HÀNG CỦA BẠN</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body">
            <div id="cartContent">
                <!-- Nội dung giỏ hàng sẽ được load bằng AJAX -->
                <div class="loading">Đang tải giỏ hàng...</div>
            </div>
        </div>
        <div class="modal-footer">
            <div class="cart-total">
                <strong>Tổng cộng: <span id="cartTotal">0đ</span></strong>
            </div>
            <div class="cart-actions">
                <a href="pages/checkout.php" class="btn btn-checkout">Thanh toán</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>