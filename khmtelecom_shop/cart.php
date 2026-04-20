<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once 'includes/db.php';

error_log('Cart session initialized: ' . print_r($_SESSION['cart'], true));

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_POST['add_to_cart'])) {
    $item_type = trim($_POST['item_type']);
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)($_POST['quantity'] ?? 1); 
    if ($item_type !== 'product' && $item_type !== 'service') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Невірний тип елемента']);
        exit;
    }
    if ($item_id <= 0) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Невірний ID елемента']);
        exit;
    }
    if ($item_type === 'product') {
        $stmt = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
        $stmt->execute([$item_id]);
        $product = $stmt->fetch();
        if ($product && $quantity > $product['stock']) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Недостатньо товару на складі']);
            exit;
        }
        if ($product && $product['stock'] <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Товар закінчився на складі']);
            exit;
        }
    }
    $key = $item_type . '_' . $item_id;
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['quantity'] += $quantity; 
    } else {
        $_SESSION['cart'][$key] = [
            'item_type' => $item_type,
            'item_id' => $item_id,
            'quantity' => $quantity
        ];
    }
    session_write_close();
    error_log('Cart after add: ' . print_r($_SESSION['cart'], true));
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success']);
    exit;
}

if (isset($_POST['remove_from_cart'])) {
    $item_type = trim($_POST['item_type']);
    $item_id = (int)$_POST['item_id'];
    $key = $item_type . '_' . $item_id;
    error_log('Attempting to remove item - key: ' . $key . ', cart: ' . print_r($_SESSION['cart'], true));
    if (isset($_SESSION['cart'][$key])) {
        unset($_SESSION['cart'][$key]);
        session_write_close();
        error_log('Cart after remove: ' . print_r($_SESSION['cart'], true));
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success']);
    } else {
        error_log('Item not found in cart for removal - key: ' . $key);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Елемент не знайдено']);
    }
    exit;
}

if (isset($_GET['get_cart_count'])) {
    $count = array_sum(array_column($_SESSION['cart'], 'quantity'));
    error_log('Cart count calculated: ' . $count);
    header('Content-Type: application/json');
    echo json_encode(['count' => $count]);
    exit;
}
?>
<?php include 'includes/header.php'; ?>
<div class="container mt-4">
    <h1>Кошик</h1>
    <?php if (empty($_SESSION['cart'])): ?>
        <p>Кошик порожній</p>
    <?php else: ?>
        <table class="table" id="cart-table">
            <thead>
                <tr>
                    <th>Назва</th>
                    <th>Тип</th>
                    <th>Кількість</th>
                    <th>Ціна</th>
                    <th>Сума</th>
                    <th>Дія</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total = 0;
                foreach ($_SESSION['cart'] as $key => $cart_item):
                    $item_type = $cart_item['item_type'];
                    $item_id = (int)$cart_item['item_id'];
                    $quantity = (int)$cart_item['quantity'];
                    $table = $item_type == 'product' ? 'products' : 'services';
                    $stmt = $pdo->prepare("SELECT name, price FROM $table WHERE id = ?");
                    $stmt->execute([$item_id]);
                    $item = $stmt->fetch();
                    if ($item):
                        $subtotal = $item['price'] * $quantity;
                        $total += $subtotal;
                ?>
                    <tr data-key="<?php echo htmlspecialchars($key); ?>">
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td><?php echo $item_type == 'product' ? 'Товар' : 'Послуга'; ?></td>
                        <td><?php echo $quantity; ?></td>
                        <td><?php echo number_format($item['price'], 2); ?> грн</td>
                        <td class="subtotal"><?php echo number_format($subtotal, 2); ?> грн</td>
                        <td>
                            <button class="btn btn-danger btn-sm" onclick="removeFromCart('<?php echo htmlspecialchars($item_type); ?>', <?php echo $item_id; ?>)">Видалити</button>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-danger">Елемент не знайдено (ID: <?php echo htmlspecialchars($item_id); ?>, Тип: <?php echo htmlspecialchars($item_type); ?>)</td>
                    </tr>
                <?php endif; endforeach; ?>
                <tr>
                    <td colspan="4" class="text-end"><strong>Загалом:</strong></td>
                    <td id="total"><?php echo number_format($total, 2); ?> грн</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        <a href="payment_delivery.php" class="btn btn-primary">Оформити замовлення</a>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Валідація форм
    $('form').on('submit', function(e) {
        let valid = true;
        $(this).find('input[required]').each(function() {
            if (!$(this).val()) {
                valid = false;
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        if (!valid) e.preventDefault();
    });

    
    $('.clickable-card').hover(
        function() { $(this).css('cursor', 'pointer').addClass('shadow'); },
        function() { $(this).css('cursor', 'default').removeClass('shadow'); }
    );
});


function removeFromCart(type, id) {
    console.log('Removing item - type: ' + type + ', id: ' + id);
    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: { remove_from_cart: true, item_type: type, item_id: id },
        dataType: 'json',
        success: function(response) {
            console.log('AJAX Response:', response);
            if (response.status === 'success') {
                const key = type + '_' + id;
                $(`tr[data-key="${key}"]`).remove();
                updateTotal();
                if ($('#cart-table tbody tr').length === 1) {
                    $('#cart-table').replaceWith('<p>Кошик порожній</p>');
                }
            } else {
                alert('Помилка: ' + (response.message || 'Невідома помилка'));
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText);
            alert('Помилка при видаленні з кошика. Перевірте консоль для деталей.');
        }
    });
}


function updateTotal() {
    let total = 0;
    let rowCount = 0;
    $('#cart-table tbody tr').each(function() {
        rowCount++;
        let priceText = $(this).find('td:nth-child(4)').text().replace(' грн', '').trim();
        let quantity = 1;
        let price = parseFloat(priceText.replace(/\s/g, '').replace(',', '.')) || 0;
        let subtotal = price * quantity;
        if (!isNaN(subtotal)) {
            total += subtotal;
            $(this).find('.subtotal').text(subtotal.toString() + ' грн');
            console.log(`Row ${rowCount} subtotal: ${price} * ${quantity} = ${subtotal}`);
        } else {
            console.warn(`Row ${rowCount} invalid calculation: price=${priceText}, quantity=${quantity}`);
        }
    });
    $('#total').text(total.toString() + ' грн');
    console.log(`Total calculated from ${rowCount} rows: ${total}`);
}


function addToCart(type, id) {
    let quantity = 1;
    if (type === 'product') {
        quantity = parseInt($('#quantity').val()) || 1;
        if (quantity < 1) {
            alert('Кількість не може бути менше 1');
            return;
        }
    }
    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: { add_to_cart: true, item_type: type, item_id: id, quantity: quantity },
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                $('#cartModal').modal('show');
            } else {
                alert('Помилка: ' + (response.message || 'Невідома помилка'));
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX Error:', status, error, xhr.responseText);
            alert('Помилка при додаванні до кошика.');
        }
    });
}
</script>