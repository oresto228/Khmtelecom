<?php
require_once '../includes/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $category_id = $_POST['category_id'];
    $frequency = $_POST['frequency'];
    $stmt = $pdo->prepare("INSERT INTO services (name, description, price, category_id, frequency) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $description, $price, $category_id, $frequency]);
    header('Location: index.php');
    exit;
}
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<div class="container mt-4">
    <h1>Додати послугу</h1>
    <form method="POST">
        <div class="mb-3">
            <label for="name" class="form-label">Назва</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Опис</label>
            <textarea class="form-control" id="description" name="description" required></textarea>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label">Ціна</label>
            <input type="number" step="0.01" class="form-control" id="price" name="price" required>
        </div>
        <div class="mb-3">
            <label for="category_id" class="form-label">Категорія</label>
            <select class="form-control" id="category_id" name="category_id" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="frequency" class="form-label">Періодичність</label>
            <select class="form-control" id="frequency" name="frequency" required>
                <option value="one_time">Одноразово</option>
                <option value="monthly">Щомісяця</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Додати</button>
    </form>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/main.js"></script>
</body>
</html>