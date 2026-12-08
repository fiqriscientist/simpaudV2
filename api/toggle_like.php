<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/auth.php';
if (!is_logged_in()) { http_response_code(403); echo json_encode(['ok'=>false]); exit; }

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) {
    $pdo->prepare("UPDATE lms_karya SET likes_count = likes_count + 1 WHERE id = ?")->execute([$id]);
    $st = $pdo->prepare("SELECT likes_count FROM lms_karya WHERE id = ?");
    $st->execute([$id]);
    echo json_encode(['ok' => true, 'likes' => (int)$st->fetchColumn()]);
    exit;
}
echo json_encode(['ok' => false]);
