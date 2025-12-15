<?php
function current_user_id() {
    return $_SESSION['user_id'] ?? 0;
}

function require_auth() {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['ok'=>false,'message'=>'Non authentifié']);
        exit;
    }
}
