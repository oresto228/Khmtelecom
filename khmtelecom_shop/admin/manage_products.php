<?php
if (!session_id()) {
    session_start();
}
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../includes/db.php';


function getProductImage($product_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    return $product ? $product['image'] : '';
}

// Обробка додавання/редагування
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];
    $stock = (int)$_POST['stock'];
    $image = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../assets/images/products/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $image_name = uniqid() . '_' . basename($_FILES['image']['name']);
        $image_path = $upload_dir . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $image_path)) {
            $image = $image_name;
        }
    } elseif (isset($_POST['existing_image'])) {
        $image = $_POST['existing_image'];
    }

    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id > 0) {
        // Редагування
        $stmt = $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, category_id = ?, stock = ?, image = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $category_id, $stock, $image, $id]);
    } else {
        // Додання
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category_id, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $category_id, $stock, $image]);
    }
    header('Location: manage_products.php');
    exit;
}

// Обробка видалення
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: manage_products.php');
    exit;
}

// Отримання товару для редагування
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_product = $stmt->fetch();
}

$stmt = $pdo->query("SELECT p.*, c.name as category FROM products p JOIN categories c ON p.category_id = c.id");
$products = $stmt->fetchAll();

// Отримання категорій
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<div class="container mt-4">
    <h1>Керування товарами</h1>
    <h2>Додати/Редагувати товар</h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?php echo isset($_GET['edit']) ? (int)$_GET['edit'] : 0; ?>">
        <input type="hidden" name="existing_image" value="<?php echo $edit_product ? $edit_product['image'] : ''; ?>">
        <div class="mb-3">
            <label for="name" class="form-label">Назва</label>
            <input type="text" class="form-control" id="name" name="name" value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Опис</label>
            <textarea class="form-control" id="description" name="description"><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Ціна</label>
            <input type="number" step="0.01" class="form-control" id="price" name="price" value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>" required>
        </div>
        <div class="mb-3">
            <label for="category_id" class="form-label">Категорія</label>
            <select class="form-control" id="category_id" name="category_id" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php if ($edit_product && $category['id'] == $edit_product['category_id']) echo 'selected'; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="stock" class="form-label">Кількість на складі</label>
            <input type="number" class="form-control" id="stock" name="stock" value="<?php echo $edit_product ? $edit_product['stock'] : ''; ?>" required>
        </div>
        <div class="mb-3">
            <label for="image" class="form-label">Зображення</label>
            <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png">
            <?php if ($edit_product && $edit_product['image']): ?>
                <p>Поточне зображення: <img src="../assets/images/products/<?php echo htmlspecialchars($edit_product['image']); ?>" alt="Поточне зображення" style="max-width: 100px;"></p>
            <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary">Зберегти</button>
    </form>

    <h2 class="mt-5">Список товарів</h2>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Назва</th>
                <th>Категорія</th>
                <th>Ціна</th>
                <th>Кількість</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?php echo $product['id']; ?></td>
                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                    <td><?php echo number_format($product['price'], 2); ?> грн</td>
                    <td><?php echo $product['stock']; ?></td>
                    <td>
                        <a href="?edit=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm">Редагувати</a>
                        <a href="?delete=<?php echo $product['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Ви впевнені?');">Видалити</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include '../includes/footer.php'; ?>