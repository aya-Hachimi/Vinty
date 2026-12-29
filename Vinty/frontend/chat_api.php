<?php
/* API de la messagerie (appelée en AJAX par js/chat.js) : conversations, messages, photos, vocaux, blocage, signalement */
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error' => 'login']); exit; }
$me = (int)$_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) { http_response_code(403); echo json_encode(['error' => 'csrf']); exit; }
function out($d) { echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

function conv_of($id, $me) {                      // conversation si je suis membre
    global $pdo;
    $st = $pdo->prepare('SELECT * FROM conversations WHERE id = ? AND (user1_id = ? OR user2_id = ?)');
    $st->execute([(int)$id, $me, $me]);
    return $st->fetch() ?: null;
}
function other_id($c, $me) { return (int)($c['user1_id'] == $me ? $c['user2_id'] : $c['user1_id']); }
function user_card($id) {
    global $pdo;
    $st = $pdo->prepare('SELECT id, firstname, lastname, avatar FROM users WHERE id = ?'); $st->execute([$id]);
    $u = $st->fetch(); if (!$u) return null;
    $name = trim($u['firstname'] . ' ' . $u['lastname']);
    return ['id' => (int)$u['id'], 'name' => $name, 'initial' => initials_of($name), 'avatar' => avatar_url($u['avatar'])];
}
function blocked_state($me, $other) {
    global $pdo;
    $st = $pdo->prepare('SELECT user_id FROM blocages WHERE (user_id = ? AND blocked_id = ?) OR (user_id = ? AND blocked_id = ?)');
    $st->execute([$me, $other, $other, $me]);
    $r = ['by_me' => false, 'by_other' => false];
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $uid) { if ((int)$uid === $me) $r['by_me'] = true; else $r['by_other'] = true; }
    return $r;
}
function msg_json($m, $me) {
    return ['id' => (int)$m['id'], 'mine' => (int)$m['sender_id'] === $me, 'type' => $m['type'], 'body' => $m['body'], 'file' => $m['file'],
            'edited' => (bool)$m['edited'], 'time' => date('H:i', strtotime($m['created_at'])), 'day' => date('Y-m-d', strtotime($m['created_at'])), 'read' => $m['read_at'] !== null];
}
function add_message($conv, $me, $type, $body, $file = null) {
    global $pdo;
    $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, type, body, file) VALUES (?,?,?,?,?)')->execute([$conv, $me, $type, $body, $file]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE conversations SET last_at = NOW() WHERE id = ?')->execute([$conv]);
    return $id;
}
function preview($type, $body) { return ['image' => '📷 Photo', 'audio' => '🎤 Message vocal', 'call' => '📞 ' . $body][$type] ?? $body; }

switch ($action) {

case 'unread':
    $st = $pdo->prepare('SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id WHERE (c.user1_id = ? OR c.user2_id = ?) AND m.sender_id <> ? AND m.read_at IS NULL');
    $st->execute([$me, $me, $me]);
    out(['unread' => (int)$st->fetchColumn()]);

case 'list':
    $st = $pdo->prepare('SELECT * FROM conversations WHERE user1_id = ? OR user2_id = ? ORDER BY last_at DESC');
    $st->execute([$me, $me]);
    $res = [];
    foreach ($st->fetchAll() as $c) {
        $oid = other_id($c, $me);
        $last = $pdo->prepare('SELECT * FROM messages WHERE conversation_id = ? ORDER BY id DESC LIMIT 1'); $last->execute([$c['id']]); $l = $last->fetch();
        $un = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE conversation_id = ? AND sender_id <> ? AND read_at IS NULL'); $un->execute([$c['id'], $me]);
        $res[] = ['id' => (int)$c['id'], 'other' => user_card($oid), 'unread' => (int)$un->fetchColumn(),
                  'last' => $l ? ['text' => preview($l['type'], $l['body']), 'mine' => (int)$l['sender_id'] === $me, 'time' => date('d/m') === date('d/m', strtotime($l['created_at'])) ? date('H:i', strtotime($l['created_at'])) : date('d/m', strtotime($l['created_at']))] : null];
    }
    out(['conversations' => $res]);

case 'start':                                    // ouvrir (ou créer) la conversation avec un utilisateur
    $other = (int)($_POST['user_id'] ?? 0);
    if ($other === $me || !user_card($other)) out(['error' => 'user']);
    [$a, $b] = $me < $other ? [$me, $other] : [$other, $me];
    $annonceId = (int)($_POST['annonce_id'] ?? 0);
    $adCheck = $pdo->prepare('SELECT 1 FROM annonces WHERE id = ? AND user_id = ? AND statut = ?');
    $adCheck->execute([$annonceId, $other, html_entity_decode('Publi&eacute;e', ENT_QUOTES, 'UTF-8')]);
    if ($annonceId && !$adCheck->fetch()) out(['error' => 'ad']);
    $pdo->prepare('INSERT IGNORE INTO conversations (user1_id, user2_id, annonce_id) VALUES (?,?,?)')->execute([$a, $b, $annonceId ?: null]);
    $pdo->prepare('UPDATE conversations SET annonce_id = ? WHERE user1_id = ? AND user2_id = ?')->execute([$annonceId ?: null, $a, $b]);
    $st = $pdo->prepare('SELECT id FROM conversations WHERE user1_id = ? AND user2_id = ?'); $st->execute([$a, $b]);
    out(['id' => (int)$st->fetchColumn()]);

case 'poll':                                     // nouveaux messages d'une conversation
    $c = conv_of($_GET['conv'] ?? 0, $me); if (!$c) out(['error' => 'conv']);
    $after = (int)($_GET['after'] ?? 0);
    $oid = other_id($c, $me);
    $pdo->prepare('UPDATE messages SET read_at = NOW() WHERE conversation_id = ? AND sender_id <> ? AND read_at IS NULL')->execute([$c['id'], $me]);
    $st = $pdo->prepare('SELECT * FROM messages WHERE conversation_id = ? AND id > ? ORDER BY id ASC LIMIT 200'); $st->execute([$c['id'], $after]);
    $msgs = array_map(fn($m) => msg_json($m, $me), $st->fetchAll());
    // messages modifiés / supprimés : on renvoie la liste des ids encore présents
    $ids = $pdo->prepare('SELECT id, body, edited, read_at FROM messages WHERE conversation_id = ? AND id <= ? ORDER BY id DESC LIMIT 60'); $ids->execute([$c['id'], $after]);
    out(['messages' => $msgs, 'existing' => $ids->fetchAll(), 'other' => user_card($oid), 'block' => blocked_state($me, $oid)]);

case 'send':
    $c = conv_of($_POST['conv'] ?? 0, $me); if (!$c) out(['error' => 'conv']);
    $b = blocked_state($me, other_id($c, $me)); if ($b['by_me'] || $b['by_other']) out(['error' => 'blocked']);
    $body = trim($_POST['body'] ?? ''); if ($body === '' || mb_strlen($body) > 2000) out(['error' => 'empty']);
    out(['ok' => true, 'id' => add_message($c['id'], $me, 'text', $body)]);

case 'upload':                                   // photo ou message vocal
    $c = conv_of($_POST['conv'] ?? 0, $me); if (!$c) out(['error' => 'conv']);
    $b = blocked_state($me, other_id($c, $me)); if ($b['by_me'] || $b['by_other']) out(['error' => 'blocked']);
    $f = $_FILES['file'] ?? null; if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 8 * 1024 * 1024) out(['error' => 'file']);
    $mime = mime_content_type($f['tmp_name']);
    $kind = ($_POST['kind'] ?? '') === 'audio' ? 'audio' : 'image';
    $map = $kind === 'image' ? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif']
                             : ['audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'video/mp4' => 'm4a', 'audio/mpeg' => 'mp3', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav'];
    $ext = $map[$mime] ?? null; if (!$ext) out(['error' => 'type']);
    $dir = __DIR__ . '/uploads/chat'; if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = $kind . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) out(['error' => 'file']);
    out(['ok' => true, 'id' => add_message($c['id'], $me, $kind, null, 'uploads/chat/' . $name)]);

case 'edit':
    $body = trim($_POST['body'] ?? ''); if ($body === '' || mb_strlen($body) > 2000) out(['error' => 'empty']);
    $st = $pdo->prepare("UPDATE messages SET body = ?, edited = 1 WHERE id = ? AND sender_id = ? AND type = 'text'");
    $st->execute([$body, (int)($_POST['id'] ?? 0), $me]); out(['ok' => $st->rowCount() > 0]);

case 'delete':
    $st = $pdo->prepare("SELECT file FROM messages WHERE id = ? AND sender_id = ? AND type <> 'call'"); $st->execute([(int)($_POST['id'] ?? 0), $me]);
    if ($row = $st->fetch()) {
        if ($row['file'] && strpos($row['file'], 'uploads/chat/') === 0) @unlink(__DIR__ . '/' . $row['file']);
        $pdo->prepare('DELETE FROM messages WHERE id = ? AND sender_id = ?')->execute([(int)$_POST['id'], $me]); out(['ok' => true]);
    }
    out(['ok' => false]);

case 'block':                                    // bloquer / débloquer
    $oid = (int)($_POST['user_id'] ?? 0); if ($oid === $me || !user_card($oid)) out(['error' => 'user']);
    $st = $pdo->prepare('SELECT 1 FROM blocages WHERE user_id = ? AND blocked_id = ?'); $st->execute([$me, $oid]);
    if ($st->fetch()) { $pdo->prepare('DELETE FROM blocages WHERE user_id = ? AND blocked_id = ?')->execute([$me, $oid]); out(['ok' => true, 'blocked' => false]); }
    $pdo->prepare('INSERT INTO blocages (user_id, blocked_id) VALUES (?, ?)')->execute([$me, $oid]); out(['ok' => true, 'blocked' => true]);

case 'report':                                   // signaler un utilisateur (rapport enregistré en base)
    $oid = (int)($_POST['user_id'] ?? 0); if ($oid === $me || !user_card($oid)) out(['error' => 'user']);
    $motifs = ['Spam', 'Arnaque', 'Harcèlement', 'Faux profil', 'Contenu inapproprié', 'Autre'];
    $motif = in_array($_POST['motif'] ?? '', $motifs, true) ? $_POST['motif'] : 'Autre';
    $details = mb_substr(trim($_POST['details'] ?? ''), 0, 1000);
    $pdo->prepare('INSERT INTO signalements (reporter_id, reported_id, motif, details) VALUES (?,?,?,?)')->execute([$me, $oid, $motif, $details]);
    out(['ok' => true]);

default: out(['error' => 'action']);
}
