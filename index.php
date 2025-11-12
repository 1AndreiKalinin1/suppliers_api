<?php

declare(strict_types=1);

use Config\Auth;
use Config\Database;
use Controllers\SupplierController;
use Models\SupplierModel;

require __DIR__ . '/config/Database.php';
require __DIR__ . '/config/Auth.php';
require __DIR__ . '/models/SupplierModel.php';
require __DIR__ . '/controllers/SupplierController.php';

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }

        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

header('Content-Type: application/json; charset=UTF-8');

$database = new Database();
$connection = $database->getConnection();

$auth = new Auth($connection);
$supplierModel = new SupplierModel($connection);
$supplierController = new SupplierController($supplierModel);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';

$path = parse_url($requestUri, PHP_URL_PATH) ?? '/';

if (!empty($scriptName)) {
    $basePath = str_replace('\\', '/', dirname($scriptName));
    if ($basePath !== '/' && str_starts_with($path, $basePath)) {
        $path = substr($path, strlen($basePath));
    }
}

$path = trim($path, '/');
$segments = $path === '' ? [] : explode('/', $path);

if (count($segments) < 2 || $segments[0] !== 'api' || $segments[1] !== 'suppliers') {
    respondWithJson(404, [
        'status'  => 'error',
        'message' => 'Endpoint not found.',
    ]);
}

$supplierId = null;

if (isset($segments[2]) && ctype_digit($segments[2])) {
    $supplierId = (int) $segments[2];
} elseif (isset($segments[2])) {
    respondWithJson(400, [
        'status'  => 'error',
        'message' => 'Invalid supplier identifier provided.',
    ]);
}

$headers = getRequestHeaders();
$normalizedHeaders = array_change_key_case($headers, CASE_UPPER);
$apiKey = $normalizedHeaders['X-API-KEY'] ?? $normalizedHeaders['HTTP_X_API_KEY'] ?? null;

$authContext = $auth->validateApiKey($apiKey);

if ($authContext === null) {
    respondWithJson(401, [
        'status'  => 'error',
        'message' => 'Unauthorized. Valid API key required.',
    ]);
}

try {
    switch ($method) {
        case 'GET':
            handleGet($supplierController, $supplierId);
            break;
        case 'POST':
            handlePost($supplierController);
            break;
        case 'PUT':
            handlePut($supplierController, $supplierId);
            break;
        case 'DELETE':
            handleDelete($supplierController, $supplierId);
            break;
        default:
            respondWithJson(405, [
                'status'  => 'error',
                'message' => 'Method not allowed.',
            ]);
    }
} catch (Throwable $exception) {
    respondWithJson(500, [
        'status'  => 'error',
        'message' => 'An unexpected error occurred.',
        'details' => $exception->getMessage(),
    ]);
}

function handleGet(SupplierController $controller, ?int $supplierId): void
{
    if ($supplierId === null) {
        $suppliers = $controller->index();
        respondWithJson(200, [
            'status' => 'success',
            'data'   => $suppliers,
        ]);
        return;
    }

    $supplier = $controller->show($supplierId);

    if ($supplier === null) {
        respondWithJson(404, [
            'status'  => 'error',
            'message' => 'Supplier not found.',
        ]);
        return;
    }

    respondWithJson(200, [
        'status' => 'success',
        'data'   => $supplier,
    ]);
}

function handlePost(SupplierController $controller): void
{
    $payload = readJsonPayload();
    validateSupplierPayload($payload);

    $supplier = $controller->store($payload);

    respondWithJson(201, [
        'status' => 'success',
        'data'   => $supplier,
    ]);
}

function handlePut(SupplierController $controller, ?int $supplierId): void
{
    if ($supplierId === null) {
        respondWithJson(400, [
            'status'  => 'error',
            'message' => 'Supplier identifier is required for update.',
        ]);
    }

    $payload = readJsonPayload();
    validateSupplierPayload($payload);

    $updatedSupplier = $controller->update($supplierId, $payload);

    if ($updatedSupplier === null) {
        respondWithJson(404, [
            'status'  => 'error',
            'message' => 'Supplier not found.',
        ]);
        return;
    }

    respondWithJson(200, [
        'status' => 'success',
        'data'   => $updatedSupplier,
    ]);
}

function handleDelete(SupplierController $controller, ?int $supplierId): void
{
    if ($supplierId === null) {
        respondWithJson(400, [
            'status'  => 'error',
            'message' => 'Supplier identifier is required for deletion.',
        ]);
    }

    $deleted = $controller->destroy($supplierId);

    if (!$deleted) {
        respondWithJson(404, [
            'status'  => 'error',
            'message' => 'Supplier not found.',
        ]);
        return;
    }

    respondWithJson(204, null);
}

function readJsonPayload(): array
{
    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput ?? '', true);

    if (json_last_error() !== JSON_ERROR_NONE || !is_array($payload)) {
        respondWithJson(400, [
            'status'  => 'error',
            'message' => 'Invalid JSON payload.',
        ]);
    }

    return $payload;
}

function validateSupplierPayload(array &$payload): void
{
    $requiredFields = ['company_name', 'contact_name', 'phone', 'email'];
    $missing = [];

    foreach ($requiredFields as $field) {
        if (!array_key_exists($field, $payload) || trim((string) $payload[$field]) === '') {
            $missing[] = $field;
        } else {
            $payload[$field] = trim((string) $payload[$field]);
        }
    }

    if (!empty($missing)) {
        respondWithJson(422, [
            'status'  => 'error',
            'message' => 'Missing or empty required fields.',
            'fields'  => $missing,
        ]);
    }

    $email = $payload['email'];
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        respondWithJson(422, [
            'status'  => 'error',
            'message' => 'Invalid email address format.',
        ]);
    }
    
    if (strlen($email) > 255) {
        respondWithJson(422, [
            'status'  => 'error',
            'message' => 'Email address is too long. Maximum length is 255 characters.',
        ]);
    }
    
    $emailParts = explode('@', $email);
    if (count($emailParts) !== 2 || empty($emailParts[0]) || empty($emailParts[1])) {
        respondWithJson(422, [
            'status'  => 'error',
            'message' => 'Invalid email address format.',
        ]);
    }
    
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $emailParts[0])) {
        respondWithJson(422, [
            'status'  => 'error',
            'message' => 'Invalid email address format. Local part contains invalid characters.',
        ]);
    }
    
    if (!preg_match('/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $emailParts[1])) {
        respondWithJson(422, [
            'status'  => 'error',
            'message' => 'Invalid email address format. Domain part is invalid.',
        ]);
    }
    
    $payload['email'] = strtolower($email);
}

function getRequestHeaders(): array
{
    if (function_exists('getallheaders')) {
        return array_change_key_case(getallheaders(), CASE_UPPER);
    }

    $headers = [];

    foreach ($_SERVER as $key => $value) {
        if (str_starts_with($key, 'HTTP_')) {
            $headerName = str_replace('_', '-', substr($key, 5));
            $headers[$headerName] = $value;
        }
    }

    return $headers;
}

function respondWithJson(int $statusCode, mixed $payload): void
{
    http_response_code($statusCode);

    if ($payload === null) {
        exit;
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}


