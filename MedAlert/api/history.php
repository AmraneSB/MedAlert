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
    $from = $_GET['from'] ?? null;
    $to = $_GET['to'] ?? null;
    $sql = "SELECT h.*, m.name as medicine_name FROM history h JOIN medicines m ON h.medicine_id = m.id WHERE h.user_id = ?";
    $params = [$userId];
    if ($from && $to) {
      $sql .= " AND h.taken_at BETWEEN ? AND ?";
      $params[] = $from;
      $params[] = $to;
    }
    $sql .= " ORDER BY h.taken_at DESC LIMIT 500";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
    exit;
  }

  if ($method === 'POST') {
    $medicine_id = intval($_POST['medicine_id'] ?? 0);
    $taken_at = $_POST['taken_at'] ?? date('Y-m-d H:i:s');
    $method_confirm = $_POST['method'] ?? 'ui';
    $confirmed = isset($_POST['confirmed']) ? intval($_POST['confirmed']) : 1;
    $note = $_POST['note'] ?? null;
    $stmt = $pdo->prepare("INSERT INTO history (user_id, medicine_id, taken_at, confirmation_method, confirmed, note) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $medicine_id, $taken_at, $method_confirm, $confirmed, $note]);
    echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
    exit;
  }

  if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $id = intval($del['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM history WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    echo json_encode(['ok'=>true]);
    exit;
  }

} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
