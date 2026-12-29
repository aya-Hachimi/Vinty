<?php
/* Point d'entrée AJAX : ajoute / retire un favori (ou une annonce enregistrée) */
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) { echo json_encode(['ok' => false, 'login' => true]); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { http_response_code(403); echo json_encode(['ok' => false]); exit; }

$uid  = (int)$_SESSION['user_id'];
$id   = (int)($_POST['id'] ?? 0);
$type = ($_POST['type'] ?? 'favori') === 'enregistree' ? 'enregistree' : 'favori';

$st = $pdo->prepare('SELECT id FROM annonces WHERE id = ?');
$st->execute([$id]);
if (!$st->fetch()) { echo json_encode(['ok' => false]); exit; }

$st = $pdo->prepare('SELECT 1 FROM favoris WHERE user_id = ? AND annonce_id = ? AND type = ?');
$st->execute([$uid, $id, $type]);
if ($st->fetch()) {
    $pdo->prepare('DELETE FROM favoris WHERE user_id = ? AND annonce_id = ? AND type = ?')->execute([$uid, $id, $type]);
    $active = false;
} else {
    $pdo->prepare('INSERT INTO favoris (user_id, annonce_id, type) VALUES (?, ?, ?)')->execute([$uid, $id, $type]);
    $active = true;
}
$c = $pdo->prepare('SELECT COUNT(*) FROM favoris WHERE user_id = ? AND type = ?');
$c->execute([$uid, $type]);
echo json_encode(['ok' => true, 'active' => $active, 'count' => (int)$c->fetchColumn()]);
