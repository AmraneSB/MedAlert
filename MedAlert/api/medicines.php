<?php

require_once __DIR__ . '/db.php';         
require_once __DIR__ . '/../php/auth_guard.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
  if ($method === 'GET') {
    if (isset($_GET['id'])) {
      $stmt = $pdo->prepare("SELECT * FROM medicines WHERE id = ?");
      $stmt->execute([intval($_GET['id'])]);
      echo json_encode($stmt->fetch() ?: []);
    } else {
      $stmt = $pdo->query("SELECT * FROM medicines ORDER BY name ASC");
      echo json_encode($stmt->fetchAll());
    }
    exit;
  }

 
  $userId = current_user_id();
  if (!$userId) { http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Non authentifie']); exit; }

  if ($method === 'POST') {
    $name = $_POST['name'] ?? '';
    $dose = $_POST['dose'] ?? '';
    $instructions = $_POST['instructions'] ?? '';
    $age_limit = $_POST['age_limit'] ?? 'Tout_public';
    $stmt = $pdo->prepare("INSERT INTO medicines (name, dose, instructions, age_limit) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $dose, $instructions, $age_limit]);
    echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
    exit;
  }

  if ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $put);
    $id = intval($put['id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE medicines SET name = ?, dose = ?, instructions = ?, age_limit = ? WHERE id = ?");
    $stmt->execute([$put['name'] ?? '', $put['dose'] ?? '', $put['instructions'] ?? '', $put['age_limit'] ?? 'Tout_public', $id]);
    echo json_encode(['ok'=>true]);
    exit;
  }

  if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $id = intval($del['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM medicines WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['ok'=>true]);
    exit;
  }

  http_response_code(405);
  echo json_encode(['ok'=>false,'message'=>'Method not allowed']);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
