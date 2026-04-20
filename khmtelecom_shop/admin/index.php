<?php
if (!session_id()) {
    session_start();
}
if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
?>
<?php include '../includes/header.php'; ?>
<div class="container mt-4">
    <h1>Адмін-панель</h1>
    <p>Ласкаво просимо, адміністратор!</p>
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Керування товарами</h5>
                    <p class="card-text">Додавання, редагування та видалення товарів.</p>
                    <a href="manage_products.php" class="btn btn-primary">Перейти</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title">Керування послугами</h5>
                    <p class="card-text">Додавання, редагування та видалення послуг.</p>
                    <a href="manage_services.php" class="btn btn-primary">Перейти</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>