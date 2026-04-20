<?php
if (!session_id()) {
    session_start();
}
require_once 'includes/db.php';
$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$item = null;
$maxStock = 0;
if ($type == 'product') {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    $maxStock = $item ? (int)$item['stock'] : 0;
} elseif ($type == 'service') {
    $stmt = $pdo->prepare("SELECT s.*, c.name as category FROM services s JOIN categories c ON s.category_id = c.id WHERE s.id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
?>
<?php include 'includes/header.php'; ?>
<div class="container mt-4">
    <?php if ($item): ?>
        <div class="row">
            <?php if ($type == 'product'): ?>
                <div class="col-md-4">
                    <img src="assets/images/<?php echo htmlspecialchars($type == 'product' ? ($item['image'] ?? 'placeholder.jpg') : 'service_placeholder.jpg'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="img-fluid">
                </div>
            <?php endif; ?>
            <div class="col-md-<?php echo $type == 'product' ? '8' : '12'; ?>">
                <h1><?php echo htmlspecialchars($item['name']); ?></h1>
                <p><?php echo htmlspecialchars($item['description']); ?></p>
                <p>Категорія: <?php echo htmlspecialchars($item['category']); ?></p>
                <p>Ціна: <?php echo number_format($item['price'], 2); ?> грн
                    <?php if ($type == 'service'): ?>
                        (<?php echo $item['frequency'] == 'monthly' ? 'щомісяця' : 'одноразово'; ?>)
                    <?php endif; ?>
                </p>
                <?php if ($type == 'product'): ?>
                    <div class="mb-3 d-flex align-items-center">
                        <button class="btn btn-outline-secondary" onclick="changeQuantity(-1)" id="decrease">-</button>
                        <span id="quantity" class="mx-2">1</span>
                        <button class="btn btn-outline-secondary" onclick="changeQuantity(1)" id="increase">+</button>
                        <?php if ($maxStock > 0): ?>
                            <small class="text-muted ms-3">Доступно: <?php echo $maxStock; ?> од.</small>
                        <?php elseif ($maxStock == 0): ?>
                            <small class="text-danger ms-3">Товар відсутній на складі</small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#cartModal" onclick="addToCart('<?php echo $type; ?>', <?php echo $id; ?>)">Додати в кошик</button>
            </div>
        </div>
    <?php else: ?>
        <p class="text-danger">Елемент не знайдено</p>
    <?php endif; ?>
</div>


<div class="modal fade" id="cartModal" tabindex="-1" aria-labelledby="cartModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cartModalLabel">Елемент додано до кошика</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Продовжити покупки</button>
                <a href="cart.php" class="btn btn-primary">Перейти до кошика</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
let quantity = 1;
let maxStock = <?php echo $maxStock; ?>;

function changeQuantity(delta) {
    let newQuantity = quantity + delta;
    if (newQuantity < 1) newQuantity = 1;
    if (maxStock > 0 && newQuantity > maxStock) newQuantity = maxStock;
    quantity = newQuantity;
    $('#quantity').text(quantity);
}

function addToCart(type, id) {
    let qty = type === 'product' ? quantity : 1;
    if (type === 'product' && maxStock === 0) {
        alert('Товар відсутній на складі');
        return;
    }
    if (type === 'product' && qty > maxStock) {
        alert('Недостатньо товару на складі. Максимум: ' + maxStock);
        return;
    }
    $.ajax({
        url: 'cart.php',
        type: 'POST',
        data: { add_to_cart: true, item_type: type, item_id: id, quantity: qty },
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