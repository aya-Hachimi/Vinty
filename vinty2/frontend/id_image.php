<?php
/* Affiche la pièce d'identité DU UTILISATEUR CONNECTÉ uniquement (le dossier uploads/ids est bloqué) */
require_once __DIR__ . '/includes/bootstrap.php';
$u = current_user();
if (!$u) { http_response_code(403); exit; }
$side = ($_GET['side'] ?? '') === 'back' ? 'id_back' : 'id_front';
$file = basename((string)($u[$side] ?? ''));
$path = __DIR__ . '/uploads/ids/' . $file;
if ($file === '' || !is_file($path)) { http_response_code(404); exit; }
$mime = function_exists('mime_content_type') ? mime_content_type($path) : 'image/jpeg';
header('Content-Type: ' . $mime);
header('Cache-Control: private, max-age=3600');
readfile($path);
