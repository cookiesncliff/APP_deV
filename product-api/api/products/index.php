<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

$dataFile = __DIR__ . '/../../data/products.json';

function readProducts($file) {
    if (!file_exists($file)) return [];
    $json = file_get_contents($file);
    return json_decode($json, true) ?? [];
}

function writeProducts($file, $products) {
    file_put_contents($file, json_encode(array_values($products), JSON_PRETTY_PRINT));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && !isset($_GET['id'])) {
    $products = readProducts($dataFile);
    http_response_code(200);
    echo json_encode([
        "success" => true,
        "count"   => count($products),
        "data"    => $products
    ]);
    exit;
}

if ($method === 'GET' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $products = readProducts($dataFile);

    foreach ($products as $product) {
        if ($product['id'] === $id) {
            http_response_code(200);
            echo json_encode(["success" => true, "data" => $product]);
            exit;
        }
    }

    http_response_code(404);
    echo json_encode(["success" => false, "message" => "Product not found"]);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);

    if (empty($input['product']) || !isset($input['price'])) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Fields 'product' and 'price' are required"]);
        exit;
    }

    $products = readProducts($dataFile);

    $maxId = 0;
    foreach ($products as $p) {
        if ($p['id'] > $maxId) $maxId = $p['id'];
    }

    $newProduct = [
        "id"      => $maxId + 1,
        "product" => htmlspecialchars(strip_tags($input['product'])),
        "price"   => (float) $input['price']
    ];

    $products[] = $newProduct;
    writeProducts($dataFile, $products);

    http_response_code(201);
    echo json_encode(["success" => true, "message" => "Product created", "data" => $newProduct]);
    exit;
}

if ($method === 'PUT' && isset($_GET['id'])) {
    $id    = (int) $_GET['id'];
    $input = json_decode(file_get_contents("php://input"), true);

    $products = readProducts($dataFile);
    $found    = false;

    foreach ($products as &$product) {
        if ($product['id'] === $id) {
            if (!empty($input['product'])) {
                $product['product'] = htmlspecialchars(strip_tags($input['product']));
            }
            if (isset($input['price'])) {
                $product['price'] = (float) $input['price'];
            }
            $updated = $product;
            $found   = true;
            break;
        }
    }
    unset($product);

    if (!$found) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Product not found"]);
        exit;
    }

    writeProducts($dataFile, $products);
    http_response_code(200);
    echo json_encode(["success" => true, "message" => "Product updated", "data" => $updated]);
    exit;
}

if ($method === 'DELETE' && isset($_GET['id'])) {
    $id       = (int) $_GET['id'];
    $products = readProducts($dataFile);
    $filtered = array_filter($products, fn($p) => $p['id'] !== $id);
    if (count($filtered) === count($products)) {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Product not found"]);
        exit;
    }

    writeProducts($dataFile, $filtered);
    http_response_code(200);
    echo json_encode(["success" => true, "message" => "Product deleted"]);
    exit;
}
http_response_code(405);
echo json_encode(["success" => false, "message" => "Method not allowed"]);