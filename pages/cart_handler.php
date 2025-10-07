<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['HTTP_REFERER'] ?? '../index.php';
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_to_cart'])) {
    $user_id = $_SESSION['user_id'];
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'] ?? 1;
    
    try {
        // Kiểm tra sản phẩm tồn tại
        $check_product = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 1");
        $check_product->execute([$product_id]);
        $product = $check_product->fetch();
        
        if (!$product) {
            throw new Exception("Sản phẩm không tồn tại");
        }
        
        // Kiểm tra sản phẩm đã có trong giỏ hàng chưa
        $check_cart = $pdo->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
        $check_cart->execute([$user_id, $product_id]);
        $existing_item = $check_cart->fetch();
        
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
        
        // Quay lại trang trước với thông báo thành công
        $_SESSION['cart_success'] = "Đã thêm sản phẩm vào giỏ hàng!";
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
        exit();
        
    } catch (Exception $e) {
        $_SESSION['cart_error'] = $e->getMessage();
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? '../index.php'));
        exit();
    }
}

// Nếu không phải POST request, quay về trang chủ
header("Location: ../index.php");
exit();
?>