<?php
session_start();

require_once __DIR__ . '/db.php';          
require_once __DIR__ . '/../php/auth_guard.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$userId = current_user_id();
if (!$userId) { http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Non authentifie']); exit; }

try {
  if ($method === 'GET') {
    // id utilisateur requis pour recuperer les traitements
    $stmt = $pdo->prepare("SELECT t.*, m.name as medicine_name, m.dose FROM treatments t JOIN medicines m ON t.medicine_id = m.id WHERE t.user_id = ?");
    $stmt->execute([$userId]);
    echo json_encode($stmt->fetchAll());
    exit;
  }
  if ($method === 'POST') {
    $medicine_id = intval($_POST['medicine_id'] ?? 0);
    $start_date = $_POST['start_date'] ?? null;
    $end_date = $_POST['end_date'] ?? null;
    $recurrence = $_POST['recurrence'] ?? 'daily';
    $stmt = $pdo->prepare("INSERT INTO treatments (user_id, medicine_id, start_date, end_date, recurrence) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $medicine_id, $start_date, $end_date, $recurrence]);
    echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
    exit;
  }
  if ($method === 'PUT') {
    parse_str(file_get_contents('php://input'), $put);
    $id = intval($put['id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE treatments SET medicine_id = ?, start_date = ?, end_date = ?, recurrence = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([intval($put['medicine_id'] ?? 0), $put['start_date'] ?? null, $put['end_date'] ?? null, $put['recurrence'] ?? 'daily', $id, $userId]);
    echo json_encode(['ok'=>true]);
    exit;
  }
  if ($method === 'DELETE') {
    parse_str(file_get_contents('php://input'), $del);
    $id = intval($del['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM treatments WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    echo json_encode(['ok'=>true]);
    exit;
  }
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
