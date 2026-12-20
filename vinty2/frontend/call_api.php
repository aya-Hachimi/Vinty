<?php
/* Signalisation des appels vocaux (WebRTC) : la voix passe directement d'un navigateur à l'autre,
   ce fichier échange seulement l'offre / la réponse / les candidats ICE via la base de données. */
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error' => 'login']); exit; }
$me = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) { http_response_code(403); echo json_encode(['error' => 'csrf']); exit; }
function out($d) { echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
const RING_SECONDS = 45;

function get_call($id, $me) {
    global $pdo;
    $st = $pdo->prepare('SELECT * FROM calls WHERE id = ? AND (caller_id = ? OR callee_id = ?)'); $st->execute([(int)$id, $me, $me]);
    return $st->fetch() ?: null;
}
/* Termine l'appel et écrit une ligne « Appel vocal » dans la conversation */
function end_call($call, $status) {
    global $pdo;
    if (in_array($call['status'], ['ended', 'declined', 'missed'], true)) return;
    $pdo->prepare('UPDATE calls SET status = ?, ended_at = NOW() WHERE id = ?')->execute([$status, $call['id']]);
    if ($status === 'ended' && $call['answered_at']) { $s = max(0, time() - strtotime($call['answered_at'])); $txt = sprintf('Appel vocal · %02d:%02d', intdiv($s, 60), $s % 60); }
    else $txt = $status === 'declined' ? 'Appel refusé' : 'Appel manqué';
    $pdo->prepare("INSERT INTO messages (conversation_id, sender_id, type, body) VALUES (?, ?, 'call', ?)")->execute([$call['conversation_id'], $call['caller_id'], $txt]);
    $pdo->prepare('UPDATE conversations SET last_at = NOW() WHERE id = ?')->execute([$call['conversation_id']]);
}
function expire_ringing($call) {                  // sonnerie trop longue → appel manqué
    if ($call['status'] === 'ringing' && time() - strtotime($call['created_at']) > RING_SECONDS) { end_call($call, 'missed'); return true; }
    return false;
}

switch ($action) {

case 'incoming':                                 // appel entrant ? + messages non lus (pastille)
    $st = $pdo->prepare("SELECT * FROM calls WHERE callee_id = ? AND status = 'ringing' ORDER BY id DESC LIMIT 1"); $st->execute([$me]);
    $call = $st->fetch(); $res = ['call' => null, 'unread' => unread_total()];
    if ($call && !expire_ringing($call)) {
        $u = $pdo->prepare('SELECT firstname, lastname FROM users WHERE id = ?'); $u->execute([$call['caller_id']]); $r = $u->fetch();
        $res['call'] = ['id' => (int)$call['id'], 'conv' => (int)$call['conversation_id'], 'name' => trim($r['firstname'] . ' ' . $r['lastname'])];
    }
    out($res);

case 'start':
    $cv = $pdo->prepare('SELECT * FROM conversations WHERE id = ? AND (user1_id = ? OR user2_id = ?)'); $cv->execute([(int)($_POST['conv'] ?? 0), $me, $me]);
    $c = $cv->fetch(); if (!$c) out(['error' => 'conv']);
    $other = $c['user1_id'] == $me ? $c['user2_id'] : $c['user1_id'];
    $b = $pdo->prepare('SELECT 1 FROM blocages WHERE (user_id = ? AND blocked_id = ?) OR (user_id = ? AND blocked_id = ?)'); $b->execute([$me, $other, $other, $me]);
    if ($b->fetch()) out(['error' => 'blocked']);
    $busy = $pdo->prepare("SELECT * FROM calls WHERE status IN ('ringing','active') AND (caller_id IN (?,?) OR callee_id IN (?,?))"); $busy->execute([$me, $other, $me, $other]);
    foreach ($busy->fetchAll() as $row) {
        if ($row['status'] === 'ringing') { if (!expire_ringing($row)) out(['error' => 'busy']); }
        elseif ($row['ping_at'] && time() - strtotime($row['ping_at']) <= 15) out(['error' => 'busy']);
        else end_call($row, 'ended');             // appel actif abandonné (onglet fermé) → on le termine
    }
    $offer = (string)($_POST['offer'] ?? ''); if ($offer === '' || strlen($offer) > 60000) out(['error' => 'offer']);
    $pdo->prepare('INSERT INTO calls (conversation_id, caller_id, callee_id, offer) VALUES (?,?,?,?)')->execute([$c['id'], $me, $other, $offer]);
    out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);

case 'poll':
    $call = get_call($_GET['call'] ?? 0, $me); if (!$call) out(['error' => 'call']);
    expire_ringing($call); $call = get_call($call['id'], $me);
    if ($call['status'] === 'active') $pdo->prepare('UPDATE calls SET ping_at = NOW() WHERE id = ?')->execute([$call['id']]);
    $after = (int)($_GET['after'] ?? 0);
    $ice = $pdo->prepare('SELECT id, candidate FROM call_ice WHERE call_id = ? AND from_user <> ? AND id > ? ORDER BY id'); $ice->execute([$call['id'], $me, $after]);
    $res = ['status' => $call['status'], 'ice' => $ice->fetchAll()];
    if ($call['caller_id'] == $me && $call['answer']) $res['answer'] = $call['answer'];
    if ($call['callee_id'] == $me) $res['offer'] = $call['offer'];
    if ($call['answered_at']) $res['answered_at'] = strtotime($call['answered_at']);
    out($res);

case 'answer':
    $call = get_call($_POST['call'] ?? 0, $me); if (!$call || $call['callee_id'] != $me || $call['status'] !== 'ringing') out(['error' => 'call']);
    $ans = (string)($_POST['answer'] ?? ''); if ($ans === '' || strlen($ans) > 60000) out(['error' => 'answer']);
    $pdo->prepare("UPDATE calls SET answer = ?, status = 'active', answered_at = NOW(), ping_at = NOW() WHERE id = ?")->execute([$ans, $call['id']]);
    out(['ok' => true]);

case 'ice':
    $call = get_call($_POST['call'] ?? 0, $me); if (!$call || !in_array($call['status'], ['ringing', 'active'], true)) out(['error' => 'call']);
    $cand = (string)($_POST['candidate'] ?? ''); if ($cand === '' || strlen($cand) > 4000) out(['error' => 'cand']);
    $pdo->prepare('INSERT INTO call_ice (call_id, from_user, candidate) VALUES (?,?,?)')->execute([$call['id'], $me, $cand]);
    out(['ok' => true]);

case 'hangup':
    $call = get_call($_POST['call'] ?? 0, $me); if (!$call) out(['error' => 'call']);
    if ($call['status'] === 'ringing') end_call($call, $call['caller_id'] == $me ? 'missed' : 'declined');
    elseif ($call['status'] === 'active') end_call($call, 'ended');
    out(['ok' => true]);

default: out(['error' => 'action']);
}
