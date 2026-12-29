<?php
/* Pont entre le site (navigateur) et le service Python du chatbot.
   Le navigateur ne parle JAMAIS directement à Python ni à Gemini : la clé reste côté Python. */
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

/* ===== À RÉGLER ===== */
                const CHATBOT_URL   = 'http://127.0.0.1:8002/chat';
const CHATBOT_TOKEN = 'vinty-chatbot-2026-local';// = INTERNAL_TOKEN du fichier .env Python
/* ==================== */

if (empty($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error' => 'login']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { http_response_code(403); echo json_encode(['error' => 'csrf']); exit; }

$in = json_decode(file_get_contents('php://input'), true);
$msgs = [];
$image = (string)($in['image'] ?? '');
$imageMime = (string)($in['image_mime'] ?? 'image/jpeg');
if (strlen($image) > 11 * 1024 * 1024) { http_response_code(413); echo json_encode(['error' => 'image_too_large']); exit; }
foreach (array_slice((array)($in['messages'] ?? []), -6) as $m) {          // 6 derniers messages seulement
    $role = ($m['role'] ?? '') === 'user' ? 'user' : 'bot';
    $text = mb_substr(trim((string)($m['text'] ?? '')), 0, 400);
    if ($text !== '') $msgs[] = ['role' => $role, 'text' => $text];
}
if (!$msgs) { http_response_code(400); echo json_encode(['error' => 'empty']); exit; }

$payload = ['messages' => $msgs];
if ($image !== '') { $payload['image'] = $image; $payload['image_mime'] = $imageMime; }
$ch = curl_init(CHATBOT_URL);
curl_setopt_array($ch, [
    CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Token: ' . CHATBOT_TOKEN],
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
]);
$res  = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($res === false || $code !== 200) { http_response_code(503); echo json_encode(['error' => 'bot_down']); exit; }
echo $res;
