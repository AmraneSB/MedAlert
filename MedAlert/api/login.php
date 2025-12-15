<?php
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../php/auth_guard.php'; 
header('Content-Type: application/json');

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
  echo json_encode(['ok'=>false,'message'=>'Champs manquants']);
  exit;
}

try {
  $stmt = $pdo->prepare("SELECT id, password_hash, name FROM users WHERE email = ?");
  $stmt->execute([$email]);
  $user = $stmt->fetch();

  if (!$user || !password_verify($password, $user['password_hash'])) {
    echo json_encode(['ok'=>false,'message'=>'Identifiants invalides']);
    exit;
  }

  session_regenerate_id(true);

  $_SESSION['user_id'] = (int)$user['id'];
  $_SESSION['user_email'] = $email;
  $_SESSION['user_name'] = $user['name'];

  echo json_encode([
    'ok' => true,
    'user' => [
      'id' => $_SESSION['user_id'],
      'email' => $_SESSION['user_email'],
      'name' => $_SESSION['user_name']
    ]
  ]);

} catch (Exception $e) {
  http_response_code(500);
  echo json_encode([
    'ok'=>false,
    'message'=>'Erreur serveur',
    'detail'=>$e->getMessage()
  ]);
}
