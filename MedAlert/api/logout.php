<?php
session_start();

require_once __DIR__ . '/db.php';           
require_once __DIR__ . '/../php/auth_guard.php';

header('Content-Type: application/json');

session_unset();
session_destroy();
echo json_encode(['ok'=>true,'message'=>'Deconnecte']);
