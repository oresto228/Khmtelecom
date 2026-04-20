<?php
if (!session_id()) {
    session_start();
}
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
require_once('includes/db.php');

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    if (password_verify($current_password, $user['password_hash'])) {
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$new_password_hash, $user_id]);
        $password_success = 'Пароль успішно змінено!';
    } else {
        $password_error = 'Неправильний поточний пароль!';
    }
}

// Отримання замовлень
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$orders = $stmt->fetchAll();
?>
<?php include 'includes/header.php'; ?>
<div class="container mt-4">
    <h1 class="text-center" style="color: black;">Особистий кабінет</h1>
    <div class="d-flex justify-content-end mb-3">
        <a href="../logout.php" class="btn btn-danger">Вихід</a>
    </div>
    <h2>Профіль</h2>
    <p><strong>Логін:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
    <p><strong>Роль:</strong> <?php echo $user['role'] == 'admin' ? 'Адміністратор' : 'Користувач'; ?></p>

    <h2>Змінити пароль</h2>
    <?php if (isset($password_success)): ?>
        <p class="text-success"><?php echo $password_success; ?></p>
    <?php endif; ?>
    <?php if (isset($password_error)): ?>
        <p class="text-danger"><?php echo $password_error; ?></p>
    <?php endif; ?>
    <form method="POST">
        <input type="hidden" name="change_password" value="1">
        <div class="mb-3">
            <label for="current_password" class="form-label">Поточний пароль</label>
            <input type="password" class="form-control" id="current_password" name="current_password" required>
        </div>
        <div class="mb-3">
            <label for="new_password" class="form-label">Новий пароль</label>
            <input type="password" class="form-control" id="new_password" name="new_password" required>
        </div>
        <button type="submit" class="btn btn-primary">Змінити пароль</button>
    </form>

    <h2 class="mt-5">Історія замовлень</h2>
    <?php if (empty($orders)): ?>
        <p>У вас немає замовлень.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>№ замовлення</th>
                    <th>Дата</th>
                    <th>Сума</th>
                    <th>Статус</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?php echo $order['id']; ?></td>
                        <td><?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></td>
                        <td><?php echo number_format($order['total_price'], 2); ?> грн</td>
                        <td>Завершено</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>