<footer class="bg-dark text-white py-4 mt-5">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <h5>Про Хмтелеком</h5>
                <p>Хмтелеком — провідний оператор зв’язку Хмельницького з 1991 року, що забезпечує телекомунікаційні послуги та підтримує цифровий розвиток міста.</p>
            </div>
            <div class="col-md-4">
                <h5>Навігація</h5>
                <ul class="list-unstyled">
                    <li><a href="../index.php" class=" text-decoration-none nav-link">Каталог</a></li>
                    <li><a href="../cart.php" class=" text-decoration-none nav-link">Кошик</a></li>
                    <?php if (!empty($_SESSION['user_id'])): ?>
                        <li><a href="../profile.php" class=" text-decoration-none nav-link">Кабінет</a></li>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <li><a href="../admin/index.php" class=" text-decoration-none nav-link">Адмін-панель</a></li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li><a href="../login.php" class=" text-decoration-none nav-link">Авторизація</a></li>
                    <?php endif; ?>
                    <li><a href="../about.php" class=" text-decoration-none nav-link">Про нас</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h5>Контакти</h5>
                <p>Email: support@khmtelecom.com</p>
                <p>Телефон: +380 44 123 4567</p>
            </div>
        </div>
        <div class="text-center mt-3">
            <p>© <?php echo date('Y'); ?> Хмтелеком. Усі права захищено.</p>
        </div>
    </div>
</footer>
