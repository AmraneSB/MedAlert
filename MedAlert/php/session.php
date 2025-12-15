<?php
session_start();
header('Content-Type: application/json');

if (isset($_SESSION['user_id'])) {
    echo json_encode([
        "ok" => true,
        "id" => $_SESSION['user_id'],
        "email" => $_SESSION['email'] ?? ""
    ]);
} else {
    echo json_encode(["ok" => false]);
}
