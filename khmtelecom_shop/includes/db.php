<?php
$dsn = 'mysql:host=localhost;dbname=khmtelecom_shop';
$username = 'root';
$password = '';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    die('Помилка підключення до бази даних: ' . $e->getMessage());
}
?>