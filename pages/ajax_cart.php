<?php
include '../includes/config.php';
include '../includes/auth.php';
include '../includes/functions.php';

// XỬ LÝ CẬP NHẬT SỐ LƯỢNG
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_cart'])) {
    header('Content-Type: text/plain');
    
    if (!isLoggedIn()) {
        echo 'Vui lòng đăng nhập';
        exit();
    }
    
    $cart_id = intval($_POST['cart_id']);
    $quantity = intval($_POST['quantity']);
    $user_id = $_SESSION['user_id'];
    
    // Kiểm tra quyền sở hữu
    $check_stmt = $pdo->prepare("SELECT * FROM cart WHERE id = ? AND user_id = ?");
    $check_stmt->execute([$cart_id, $user_id]);
    
    if ($check_stmt->fetch()) {
        if ($quantity <= 0) {
            // Xóa nếu số lượng <= 0
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
            $stmt->execute([$cart_id]);
        } else {
            // Cập nhật số lượng
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
            $stmt->execute([$quantity, $cart_id]);
        }
        echo 'success';
    } else {
        echo 'Không có quyền cập nhật';
    }
    exit();
}

// XỬ LÝ XÓA SẢN PHẨM
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remove_item'])) {
    header('Content-Type: text/plain');
    
    if (!isLoggedIn()) {
        echo 'Vui lòng đăng nhập';
        exit();
    }
    
    $cart_id = intval($_POST['cart_id']);
    $user_id = $_SESSION['user_id'];
    
    // Kiểm tra quyền sở hữu
    $check_stmt = $pdo->prepare("SELECT * FROM cart WHERE id = ? AND user_id = ?");
    $check_stmt->execute([$cart_id, $user_id]);
    
    if ($check_stmt->fetch()) {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
        $stmt->execute([$cart_id]);
        echo 'success';
    } else {
        echo 'Không có quyền xóa';
    }
    exit();
}

// XỬ LÝ LẤY SỐ LƯỢNG GIỎ HÀNG
if (isset($_GET['action']) && $_GET['action'] == 'get_count') {
    header('Content-Type: application/json');
    
    if (!isLoggedIn()) {
        echo json_encode(['total_items' => 0, 'total_amount' => 0]);
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    $stmt = $pdo->prepare("SELECT SUM(quantity) as total_items, SUM(quantity * (CASE WHEN p.sale_price IS NOT NULL THEN p.sale_price ELSE p.price END)) as total_amount FROM cart c JOIN products p ON c.product_id = p.id WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    $cart_data = $stmt->fetch();
    
    echo json_encode([
        'total_items' => $cart_data['total_items'] ?? 0,
        'total_amount' => $cart_data['total_amount'] ?? 0
    ]);
    exit();
}

// ==================== HIỂN THỊ GIỎ HÀNG ====================

if (!isLoggedIn()) {
    echo '<div class="empty-cart">
        <i class="fas fa-shopping-cart"></i>
        <h3>Vui lòng đăng nhập</h3>
        <p>Bạn cần đăng nhập để xem giỏ hàng</p>
        <a href="login.php" class="btn btn-view-cart">Đăng nhập ngay</a>
    </div>';
    exit();
}

$user_id = $_SESSION['user_id'];

// Lấy giỏ hàng
$stmt = $pdo->prepare("
    SELECT c.*, p.name, p.price, p.sale_price, p.image, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    echo '<div class="empty-cart">
        <i class="fas fa-shopping-cart"></i>
        <h3>Giỏ hàng trống</h3>
        <p>Hãy thêm sản phẩm vào giỏ hàng!</p>
    </div>';
} else {
    foreach ($cart_items as $item) {
        $price = $item['sale_price'] ?: $item['price'];
        $subtotal = $price * $item['quantity'];
        ?>
        <div class="cart-item">
            <div class="cart-item-info">
                <img src="https://via.placeholder.com/50" alt="<?php echo $item['name']; ?>" class="cart-item-image">
                <div class="cart-item-details">
                    <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                    <div class="cart-item-price"><?php echo formatPrice($price); ?></div>
                </div>
            </div>
            <div class="cart-item-quantity" data-cart-id="<?php echo $item['id']; ?>">
                <button class="quantity-btn" type="button">-</button>
                <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" 
                       min="1" max="<?php echo $item['stock']; ?>">
                <button class="quantity-btn" type="button">+</button>
                <button class="remove-btn" type="button" data-cart-id="<?php echo $item['id']; ?>">
                    <i class="fas fa-trash"></i> Xóa
                </button>
            </div>
        </div>
        <?php
    }
}
?>

<style>
.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 0;
    border-bottom: 1px solid #eee;
    transition: all 0.3s ease;
}

.cart-item:last-child {
    border-bottom: none;
}

.cart-item-info {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
}

.cart-item-image {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.cart-item-details {
    flex: 1;
}

.cart-item-name {
    font-weight: 600;
    margin-bottom: 5px;
    color: #333;
}

.cart-item-price {
    color: #e74c3c;
    font-weight: bold;
    font-size: 16px;
}

.cart-item-quantity {
    display: flex;
    align-items: center;
    gap: 8px;
}

.quantity-btn {
    background: #f8f9fa;
    border: 1px solid #ddd;
    width: 35px;
    height: 35px;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    font-weight: bold;
    font-size: 16px;
}

.quantity-btn:hover {
    background: #e9ecef;
    border-color: #adb5bd;
    transform: scale(1.05);
}

.quantity-btn:active {
    transform: scale(0.95);
}

.quantity-input {
    width: 60px;
    text-align: center;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 8px;
    font-size: 14px;
    font-weight: 500;
}

.quantity-input:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
}

.remove-btn {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    margin-left: 15px;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 14px;
    font-weight: 500;
}

.remove-btn:hover {
    background: #c0392b;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3);
}

.remove-btn:active {
    transform: scale(0.95);
}

.empty-cart {
    text-align: center;
    padding: 40px 20px;
    color: #666;
}

.empty-cart i {
    font-size: 64px;
    color: #bdc3c7;
    margin-bottom: 20px;
}

.empty-cart h3 {
    margin-bottom: 10px;
    color: #333;
}

.empty-cart p {
    margin-bottom: 20px;
}

.loading {
    text-align: center;
    padding: 30px;
    color: #666;
    font-style: italic;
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
</style>

<script>
// Hàm để index.php gọi khi load xong giỏ hàng
function initializeCartActions() {
    console.log('Cart actions initialized');
    
    // Gắn sự kiện cho nút + -
    document.querySelectorAll('.quantity-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const quantityContainer = this.closest('.cart-item-quantity');
            const cartId = quantityContainer.getAttribute('data-cart-id');
            const isIncrease = this.textContent === '+';
            
            if (cartId) {
                // Gọi hàm từ index.php
                if (typeof updateCartQuantity === 'function') {
                    updateCartQuantity(cartId, isIncrease ? 1 : -1);
                }
            }
        });
    });
    
    // Gắn sự kiện cho nút xóa
    document.querySelectorAll('.remove-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const cartId = this.getAttribute('data-cart-id');
            
            if (cartId && confirm('Bạn có chắc muốn xóa sản phẩm này khỏi giỏ hàng?')) {
                // Gọi hàm từ index.php
                if (typeof removeFromCart === 'function') {
                    removeFromCart(cartId);
                }
            }
        });
    });
    
    // Gắn sự kiện cho input số lượng
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            const quantityContainer = this.closest('.cart-item-quantity');
            const cartId = quantityContainer.getAttribute('data-cart-id');
            const newQuantity = parseInt(this.value);
            
            if (cartId && newQuantity > 0) {
                // Gọi hàm từ index.php
                if (typeof updateCartQuantity === 'function') {
                    updateCartQuantity(cartId, 0, newQuantity);
                }
            }
        });
    });
}

// Tự động khởi tạo khi load xong
document.addEventListener('DOMContentLoaded', function() {
    initializeCartActions();
});
</script>