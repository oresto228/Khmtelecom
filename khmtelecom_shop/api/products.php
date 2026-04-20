<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");


require_once '../includes/db.php';


$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        
        if (isset($_GET['id'])) {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->query("SELECT * FROM products");
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        echo json_encode($result ? $result : ["message" => "Нічого не знайдено"]);
        break;

    case 'POST':

        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!empty($data['name']) && isset($data['price'])) {
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, stock, category_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['name'], 
                $data['description'] ?? '', 
                $data['price'], 
                $data['stock'] ?? 0, 
                $data['category_id'] ?? null
            ]);
            echo json_encode(["message" => "Товар успішно додано", "id" => $pdo->lastInsertId()]);
        } else {
            http_response_code(400);
            echo json_encode(["error" => "Неповні дані (ім'я та ціна обов'язкові)"]);
        }
        break;

    case 'PUT':
       
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, stock=? WHERE id=?");
            $stmt->execute([
                $data['name'], 
                $data['description'], 
                $data['price'], 
                $data['stock'], 
                $data['id']
            ]);
            echo json_encode(["message" => "Товар успішно оновлено"]);
        } else {
            http_response_code(400);
            echo json_encode(["error" => "Не вказано ID товару для оновлення"]);
        }
        break;

    case 'DELETE':
       
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!empty($data['id'])) {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
            $stmt->execute([$data['id']]);
            echo json_encode(["message" => "Товар видалено"]);
        } else {
            http_response_code(400);
            echo json_encode(["error" => "Не вказано ID товару для видалення"]);
        }
        break;

    default:
      
        http_response_code(405);
        echo json_encode(["error" => "Метод не підтримується"]);
        break;
}
?>