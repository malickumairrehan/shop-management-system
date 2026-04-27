<?php
require_once(__DIR__ . '/../auth.php');
ensure_authenticated($conn, '../login.php');
require_once(__DIR__ . '/../modules/controllers/ApiController.php');

header('Content-Type: application/json; charset=utf-8');

$controller = new ApiController($conn);
$response = $controller->handle();

if(!headers_sent() && is_array($response)){
    echo json_encode($response);
}
