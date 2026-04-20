<?php
if (!session_id()) {
    session_start();
}
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
require_once '../includes/db.php';

// Обробка додавання/редагування
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];
    $frequency = $_POST['frequency'];
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id > 0) {
        // Редагування
        $stmt = $pdo->prepare("UPDATE services SET name = ?, description = ?, price = ?, category_id = ?, frequency = ? WHERE id = ?");
        $stmt->execute([$name, $description, $price, $category_id, $frequency, $id]);
    } else {
        // Додавання
        $stmt = $pdo->prepare("INSERT INTO services (name, description, price, category_id, frequency) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $category_id, $frequency]);
    }
    header('Location: manage_services.php');
    exit;
}

// Обробка видалення
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: manage_services.php');
    exit;
}

// Отримання послуги для редагування
$edit_service = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_service = $stmt->fetch();
}

// Отримання послуг
$stmt = $pdo->query("SELECT s.*, c.name as category FROM services s JOIN categories c ON s.category_id = c.id");
$services = $stmt->fetchAll();

// Отримання категорій
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<div class="container mt-4">
    <h1>Керування послугами</h1>
    <h2>Додати/Редагувати послугу</h2>
    <form method="POST">
        <input type="hidden" name="id" value="<?php echo isset($_GET['edit']) ? (int)$_GET['edit'] : 0; ?>">
        <div class="mb-3">
            <label for="name" class="form-label">Назва</label>
            <input type="text" class="form-control" id="name" name="name" value="<?php echo $edit_service ? htmlspecialchars($edit_service['name']) : ''; ?>" required>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Опис</label>
            <textarea class="form-control" id="description" name="description"><?php echo $edit_service ? htmlspecialchars($edit_service['description']) : ''; ?></textarea>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Ціна</label>
            <input type="number" step="0.01" class="form-control" id="price" name="price" value="<?php echo $edit_service ? $edit_service['price'] : ''; ?>" required>
        </div>
        <div class="mb-3">
            <label for="category_id" class="form-label">Категорія</label>
            <select class="form-control" id="category_id" name="category_id" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>" <?php if ($edit_service && $category['id'] == $edit_service['category_id']) echo 'selected'; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="frequency" class="form-label">Періодичність</label>
            <select class="form-control" id="frequency" name="frequency" required>
                <option value="one_time" <?php if ($edit_service && $edit_service['frequency'] == 'one_time') echo 'selected'; ?>>Одноразово</option>
                <option value="monthly" <?php if ($edit_service && $edit_service['frequency'] == 'monthly') echo 'selected'; ?>>Щомісяця</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Зберегти</button>
    </form>

    <h2 class="mt-5">Список послуг</h2>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Назва</th>
                <th>Категорія</th>
                <th>Ціна</th>
                <th>Періодичність</th>
                <th>Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($services as $service): ?>
                <tr>
                    <td><?php echo $service['id']; ?></td>
                    <td><?php echo htmlspecialchars($service['name']); ?></td>
                    <td><?php echo htmlspecialchars($service['category']); ?></td>
                    <td><?php echo number_format($service['price'], 2); ?> грн</td>
                    <td><?php echo $service['frequency'] == 'monthly' ? 'Щомісяця' : 'Одноразово'; ?></td>
                    <td>
                        <a href="?edit=<?php echo $service['id']; ?>" class="btn btn-warning btn-sm">Редагувати</a>
                        <a href="?delete=<?php echo $service['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Ви впевнені?');">Видалити</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include '../includes/footer.php'; ?>