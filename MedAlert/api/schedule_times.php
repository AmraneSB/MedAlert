<?php
session_start();

require_once __DIR__ . '/db.php';            
require_once __DIR__ . '/../php/auth_guard.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$userId = current_user_id();
if (!$userId && $method !== 'GET') { http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Non authentifie']); exit; }

try {
  if ($method === 'GET') {
    if (isset($_GET['treatment_id'])) {
      $stmt = $pdo->prepare("SELECT * FROM schedule_times WHERE treatment_id = ?");
      $stmt->execute([intval($_GET['treatment_id'])]);
      echo json_encode($stmt->fetchAll());
      exit;
    }
    echo json_encode([]);
    exit;
  }
  if ($method === 'POST') {
    $treatment_id = intval($_POST['treatment_id'] ?? 0);
    $time = $_POST['scheduled_time'] ?? '08:00:00';
    $stmt = $pdo->prepare("INSERT INTO schedule_times (treatment_id, scheduled_time) VALUES (?, ?)");
    $stmt->execute([$treatment_id, $time]);
    echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
    exit;
  }
  if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $id = intval($del['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM schedule_times WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['ok'=>true]);
    exit;
  }
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
