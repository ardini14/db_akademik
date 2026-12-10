<?php
function sendResponse($status, $massege, $data = null, $httpCode = 200) {
    http_response_code($httpCode);
    header("Content-Type: application/json");
    echo json_encode([
        "status" => $status,
        "massage" => $massege,
        "data" => $data
    ]);
    exit();
}