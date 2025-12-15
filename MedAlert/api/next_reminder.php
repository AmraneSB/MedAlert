<?php
session_start();

require_once __DIR__ . '/db.php';          
require_once __DIR__ . '/../php/auth_guard.php';

header('Content-Type: application/json');

$userId = current_user_id();
if (!$userId) { http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Non authentifie']); exit; }

try {
// obtenir les traitements actifs avec horaires
  $today = date('Y-m-d');
  $now = date('H:i:s');

  $sql = "
    SELECT t.id as treatment_id, m.id as medicine_id, m.name, st.scheduled_time
    FROM treatments t
    JOIN medicines m ON t.medicine_id = m.id
    JOIN schedule_times st ON st.treatment_id = t.id
    WHERE t.user_id = ?
      AND (t.end_date IS NULL OR t.end_date >= ?)
      AND (t.start_date IS NULL OR t.start_date <= ?)
    ORDER BY st.scheduled_time ASC
    LIMIT 10
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$userId, $today, $today]);
  $rows = $stmt->fetchAll();

  // trouver le prochain rappel
  $next = null;
  foreach ($rows as $r) {
    if ($r['scheduled_time'] >= $now) { $next = $r; break; }
  }
  if (!$next && count($rows)) $next = $rows[0];

  echo json_encode(['ok'=>true,'next'=>$next]);
} catch (Exception $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}
