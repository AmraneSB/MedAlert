<?php
session_start();

require_once __DIR__ . '/db.php';           
require_once __DIR__ . '/../php/auth_guard.php';

header('Content-Type: application/json');

$userId = current_user_id();
if (!$userId) { http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Non authentifie']); exit; }

$medicine_id = intval($_POST['medicine_id'] ?? 0);
$yes_no = $_POST['yes_no'] ?? 'no';
$minutes = intval($_POST['minutes'] ?? 0);

try {
  if ($yes_no === 'yes') {
    $stmt = $pdo->prepare("INSERT INTO history (user_id, medicine_id, taken_at, confirmation_method, confirmed) VALUES (?, ?, ?, 'voice', 1)");
    $stmt->execute([$userId, $medicine_id, date('Y-m-d H:i:s')]);
    echo json_encode(['ok'=>true,'message'=>'Pris']);
    exit;
  } else {
    // rappeler plus tard ou marquer comme non pris
    if ($minutes > 0) {
      // renvoyer reponse de snooze, l'application gère le rappel
      echo json_encode(['ok'=>true,'message'=>'Snooze','minutes'=>$minutes]);
      exit;
    } else {
      $stmt = $pdo->prepare("INSERT INTO history (user_id, medicine_id, taken_at, confirmation_method, confirmed) VALUES (?, ?, ?, 'voice', 0)");
      $stmt->execute([$userId, $medicine_id, date('Y-m-d H:i:s')]);
      echo json_encode(['ok'=>true,'message'=>'Enregistre comme non pris']);
      exit;
    }
  }
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
