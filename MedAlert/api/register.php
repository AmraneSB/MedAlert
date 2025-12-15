<?php
session_start();

require_once __DIR__ . '/db.php';           
require_once __DIR__ . '/../php/auth_guard.php';  
header('Content-Type: application/json');

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$name = trim($_POST['name'] ?? '');

if (!$email || !$password) {
  echo json_encode(['ok'=>false,'message'=>'Champs manquants']);
  exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  echo json_encode(['ok'=>false,'message'=>'Email invalide']);
  exit;
}

try {
  $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
  $stmt->execute([$email]);
  if ($stmt->fetch()) {
    echo json_encode(['ok'=>false,'message'=>'Email déjà utilisé']);
    exit;
  }
  $hash = password_hash($password, PASSWORD_DEFAULT);
  $ins = $pdo->prepare("INSERT INTO users (email, password_hash, name) VALUES (?, ?, ?)");
  $ins->execute([$email, $hash, $name]);
  echo json_encode(['ok'=>true,'message'=>'Inscription réussie']);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>'Erreur serveur','detail'=>$e->getMessage()]);
}
