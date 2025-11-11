<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: X-API-Key, Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config/Database.php';
require_once 'config/Auth.php';
require_once 'models/EmployeeModel.php';

$db = new Database();
$pdo = $db->connect();

$auth = new Auth($pdo);
$model = new EmployeeModel($pdo);

$auth->authenticate();

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');
$parts = explode('/', $uri);

if (count($parts) < 2 || $parts[0] !== 'api' || $parts[1] !== 'employees') {
    json_response(['error' => 'Not found'], 404);
}

$id = $parts[2] ?? null;
$method = $_SERVER['REQUEST_METHOD'];

function json_response($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function get_input() {
    return json_decode(file_get_contents('php://input'), true) ?: [];
}

try {
    switch ($method) {
        case 'GET':
            if ($id) {
                $employee = $model->getById($id);
                if (!$employee) json_response(['error' => 'Employee not found'], 404);
                json_response($employee);
            } else {
                json_response($model->getAll());
            }
            break;

        case 'POST':
            $data = get_input();
            $new_employee = $model->create($data);
            json_response($new_employee, 201);
            break;

        case 'PUT':
            if (!$id) json_response(['error' => 'ID required'], 400);
            $data = get_input();
            $updated = $model->update($id, $data);
            json_response($updated);
            break;

        case 'DELETE':
            if (!$id) json_response(['error' => 'ID required'], 400);
            $result = $model->delete($id);
            json_response($result);
            break;

        default:
            json_response(['error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    json_response(['error' => 'Server error'], 500);
}