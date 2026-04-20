<?php
require_once 'includes/db.php';
if (!isset($_SESSION['user_id']) || empty($_SESSION['cart'])) {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $total_price = 0;
    foreach ($_SESSION['cart'] as $cart_item) {
        $item_type = $cart_item['item_type'];
        $item_id = $cart_item['item_id'];
        $quantity = $cart_item['quantity'];
        $table = $item_type == 'product' ? 'products' : 'services';
        $stmt = $pdo->prepare("SELECT price FROM $table WHERE id = ?");
        $stmt->execute([$item_id]);
        $price = $stmt->fetchColumn();
        $total_price += $price * $quantity;
    }
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_price) VALUES (?, ?)");
    $stmt->execute([$user_id, $total_price]);
    $order_id = $pdo->lastInsertId();
    $stmt_type = $pdo->prepare("SELECT id FROM order_item_types WHERE type = ?");
    foreach ($_SESSION['cart'] as $cart_item) {
        $item_type = $cart_item['item_type'];
        $item_id = $cart_item['item_id'];
        $quantity = $cart_item['quantity'];
        $table = $item_type == 'product' ? 'products' : 'services';
        $stmt = $pdo->prepare("SELECT price FROM $table WHERE id = ?");
        $stmt->execute([$item_id]);
        $price = $stmt->fetchColumn();
        $stmt_type->execute([$item_type]);
        $item_type_id = $stmt_type->fetchColumn();
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, item_type_id, item_id, quantity, price) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$order_id, $item_type_id, $item_id, $quantity, $price]);
    }
    $_SESSION['cart'] = [];
    $success = true;
}
?>
<?php include 'includes/header.php'; ?>
<div class="container mt-4">
    <h1>Оформлення замовлення</h1>
    <?php if (isset($success)): ?>
        <p class="text-success">Замовлення успішно оформлено!</p>
    <?php else: ?>
        <form method="POST">
            <button type="submit" class="btn btn-primary">Підтвердити замовлення</button>
        </form>
    <?php endif; ?>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>