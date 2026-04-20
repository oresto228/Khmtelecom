<?php
if (!session_id()) {
    session_start();
}
require_once 'includes/db.php';

if (empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$success = false;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim(strip_tags($_POST['full_name'] ?? ''));
    $address = trim(strip_tags($_POST['address'] ?? ''));
    $phone = trim(strip_tags($_POST['phone'] ?? ''));
    $payment_method = trim(strip_tags($_POST['payment_method'] ?? ''));
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : NULL;

    // Валідація
    if (empty($name) || empty($address) || empty($phone) || empty($payment_method)) {
        $error = 'Усі поля є обов’язковими.';
    } else {
        // Розрахунок загальної суми
        $total_price = 0;
        $order_items = [];
        foreach ($_SESSION['cart'] as $key => $cart_item) {
            $item_type = $cart_item['item_type'];
            $item_id = (int)$cart_item['item_id'];
            $quantity = (int)$cart_item['quantity'];
            $table = $item_type == 'product' ? 'products' : 'services';
            $stmt = $pdo->prepare("SELECT name, price FROM $table WHERE id = ?");
            $stmt->execute([$item_id]);
            $item = $stmt->fetch();
            if ($item) {
                $subtotal = $item['price'] * $quantity;
                $total_price += $subtotal;
                $order_items[] = [
                    'item_type_id' => $item_type, 
                    'item_id' => $item_id,
                    'quantity' => $quantity,
                    'price' => $item['price']
                ];
            } else {
                $error = 'Помилка: один із товарів/послуг не знайдено.';
                break;
            }
        }

        if (!isset($error)) {
            try {
                // Початок транзакції
                $pdo->beginTransaction();

                // Збереження замовлення
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, name, address, phone, payment_method, total_price, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([$user_id, $name, $address, $phone, $payment_method, $total_price]);
                $order_id = $pdo->lastInsertId();

                // Збереження деталей замовлення
                foreach ($order_items as $item) {
                    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, item_type_id, item_id, quantity, price) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$order_id, $item['item_type_id'], $item['item_id'], $item['quantity'], $item['price']]);
                }

                // Фіксація транзакції
                $pdo->commit();
                $success = true;

                // Очищення кошика після успішної операції
                $_SESSION['cart'] = [];
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'Помилка при збереженні замовлення: ' . $e->getMessage();
                error_log('Database error in payment_delivery.php: ' . $e->getMessage());
            }
        }
    }

    if ($success) {
        header('Location: index.php?order_success=1');
        exit;
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="container mt-4">
    <h1>Оплата та доставка</h1>
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php elseif (isset($_GET['order_success']) && $_GET['order_success'] == 1): ?>
        <div class="alert alert-success">Замовлення успішно оформлено! Дякуємо!</div>
    <?php endif; ?>
    <form method="POST">
        <div class="mb-3">
            <label for="full_name" class="form-label">ПІБ</label>
            <input type="text" class="form-control" id="full_name" name="full_name" required value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
        </div>
        <div class="mb-3">
            <label for="address" class="form-label">Адреса доставки</label>
            <input type="text" class="form-control" id="address" name="address" required value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
        </div>
        <div class="mb-3">
            <label for="phone" class="form-label">Телефон</label>
            <input type="text" class="form-control" id="phone" name="phone" required value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
        </div>
        <div class="mb-3">
            <label for="payment_method" class="form-label">Спосіб оплати</label>
            <select class="form-control" id="payment_method" name="payment_method" required>
                <option value="cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'cash') ? 'selected' : ''; ?>>Готівка при отриманні</option>
                <option value="card" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] == 'card') ? 'selected' : ''; ?>>Карткою онлайн</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Підтвердити замовлення</button>
    </form>
</div>
<?php include 'includes/footer.php'; ?>