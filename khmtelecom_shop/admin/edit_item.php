<?php
require_once '../includes/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}
$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? 0;
$item = null;
if ($type == 'product') {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
} elseif ($type == 'service') {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    if ($type == 'product') {
        $image = $_POST['image'];
        $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, category_id = ?, image = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $category_id, $image, $id]);
    } elseif ($type == 'service') {
        $frequency = $_POST['frequency'];
        $stmt = $pdo->prepare("UPDATE services SET name = ?, description = ?, price = ?, category_id = ?, frequency = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $category_id, $frequency, $id]);
    }
    header('Location: index.php');
    exit;
}
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<div class="container mt-4">
    <h1>Редагувати <?php echo $type == 'product' ? 'товар' : 'послугу'; ?></h1>
    <?php if ($item): ?>
        <form method="POST">
            <div class="mb-3">
                <label for="name" class="form-label">Назва</label>
                <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($item['name']); ?>" required>
            </div>
            <div class="mb-3">
                <label for="description" class="form-label">Опис</label>
                <textarea class="form-control" id="description" name="description" required><?php echo htmlspecialchars($item['description']); ?></textarea>
            </div>
            <div class="mb-3">
                <label for="price" class="form-label">Ціна</label>
                <input type="number" step="0.01" class="form-control" id="price" name="price" value="<?php echo $item['price']; ?>" required>
            </div>
            <div class="mb-3">
                <label for="category_id" class="form-label">Категорія</label>
                <select class="form-control" id="category_id" name="category_id" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo $category['id']; ?>" <?php if ($category['id'] == $item['category_id']) echo 'selected'; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($type == 'product'): ?>
                <div class="mb-3">
                    <label for="image" class="form-label">Зображення (назва файлу)</label>
                    <input type="text" class="form-control" id="image" name="image" value="<?php echo htmlspecialchars($item['image']); ?>" required>
                </div>
            <?php elseif ($type == 'service'): ?>
                <div class="mb-3">
                    <label for="frequency" class="form-label">Періодичність</label>
                    <select class="form-control" id="frequency" name="frequency" required>
                        <option value="one_time" <?php if ($item['frequency'] == 'one_time') echo 'selected'; ?>>Одноразово</option>
                        <option value="monthly" <?php if ($item['frequency'] == 'monthly') echo 'selected'; ?>>Щомісяця</option>
                    </select>
                </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary">Зберегти</button>
        </form>
    <?php else: ?>
        <p class="text-danger">Елемент не знайдено</p>
    <?php endif; ?>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>