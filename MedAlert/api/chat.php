<?php
session_start();

require_once __DIR__ . '/db.php';            // OK
require_once __DIR__ . '/../php/auth_guard.php';


header("Content-Type: application/json");

$message = trim($_POST['message'] ?? '');
$user_id = current_user_id();

if (!$message) {
    echo json_encode([ "ok"=>false, "response" => "Message vide." ]);
    exit;
}

$msg = mb_strtolower($message, 'UTF-8');

// Helper
function respond($t, $pdo, $user_id, $message) {
    $ins = $pdo->prepare("INSERT INTO chatbot_logs (user_id, message, response) VALUES (?, ?, ?)");
    $ins->execute([$user_id, $message, $t]);

    echo json_encode([ "ok"=>true, "response"=>$t ]);
    exit;
}

/* -----------------------------------
   INTENT 1 — Prochain rappel
------------------------------------ */
if (strpos($msg, "prochain") !== false || strpos($msg, "rappel") !== false) {

    $q = $pdo->prepare("
        SELECT m.name, st.scheduled_time 
        FROM schedule_times st
        JOIN treatments t ON t.id = st.treatment_id
        JOIN medicines m ON m.id = t.medicine_id
        WHERE t.user_id = ?
        ORDER BY st.scheduled_time ASC
        LIMIT 1
    ");
    $q->execute([$user_id]);
    $row = $q->fetch();

    if (!$row) {
        respond("Vous n’avez aucun rappel programmé.", $pdo, $user_id, $message);
    }

    respond(
        "Votre prochain rappel est : ".$row["name"]." à ".$row["scheduled_time"],
        $pdo, $user_id, $message
    );
}

/* -----------------------------------
   INTENT 2 — Horaires d’un médicament
   “horaire”, “heure”, “quand prendre X”
------------------------------------ */
if (
    strpos($msg, "horaire") !== false ||
    strpos($msg, "heure") !== false ||
    strpos($msg, "quand") !== false
) {
    // On essaie d’extraire un nom de médicament
    $words = explode(" ", $msg);
    $possible = end($words);

    $q = $pdo->prepare("SELECT id, name FROM medicines WHERE LOWER(name) LIKE ?");
    $q->execute(["%".$possible."%"]);
    $med = $q->fetch();

    if (!$med) {
        respond("Je ne trouve pas ce médicament : ".$possible, $pdo, $user_id, $message);
    }

    $q = $pdo->prepare("
        SELECT scheduled_time 
        FROM schedule_times st
        JOIN treatments t ON t.id = st.treatment_id
        WHERE t.user_id = ? AND t.medicine_id = ?
    ");
    $q->execute([$user_id, $med["id"]]);
    $times = $q->fetchAll();

    if (!$times) {
        respond("Vous n’avez aucun horaire enregistré pour ".$med["name"], $pdo, $user_id, $message);
    }

    $list = array_map(fn($a)=>$a["scheduled_time"], $times);
    respond(
        "Vous devez prendre ".$med["name"]." aux horaires : ".implode(", ", $list),
        $pdo, $user_id, $message
    );
}

/* -----------------------------------
   INTENT 3 — “Comment prendre X”
------------------------------------ */
if (strpos($msg, "comment") !== false && strpos($msg, "prendre") !== false) {

    $words = explode(" ", $msg);
    $possible = end($words);

    $q = $pdo->prepare("SELECT name, instructions FROM medicines WHERE LOWER(name) LIKE ?");
    $q->execute(["%".$possible."%"]);
    $med = $q->fetch();

    if (!$med) {
        respond("Je ne connais pas ce médicament.", $pdo, $user_id, $message);
    }

    respond(
        "Instructions pour ".$med["name"]." : ".$med["instructions"],
        $pdo, $user_id, $message
    );
}

/* -----------------------------------
   INTENT 4 — Historique
------------------------------------ */
if (strpos($msg, "historique") !== false) {

    $q = $pdo->prepare("
        SELECT m.name, h.taken_at, h.confirmed
        FROM history h
        JOIN medicines m ON m.id = h.medicine_id
        WHERE h.user_id = ?
        ORDER BY h.taken_at DESC
        LIMIT 5
    ");
    $q->execute([$user_id]);
    $rows = $q->fetchAll();

    if (!$rows) {
        respond("Votre historique est vide.", $pdo, $user_id, $message);
    }

    $text = "Voici vos 5 dernières prises :\n";
    foreach ($rows as $r) {
        $text .= "- ".$r["name"]." (".$r["taken_at"].") : ".($r["confirmed"] ? "pris" : "non pris")."\n";
    }

    respond($text, $pdo, $user_id, $message);
}

/* -----------------------------------
   Default fallback
------------------------------------ */
respond(
    "Je ne suis pas sûr de comprendre. Essayez :\n".
    "- \"prochain rappel\"\n".
    "- \"horaires [nom médicament]\"\n".
    "- \"comment prendre [nom médicament]\"\n".
    "- \"historique\"",
    $pdo, $user_id, $message
);
