<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_admin('orders');

// Скачать файл, приложенный к запросу сметы (файлы лежат вне открытой папки uploads)
$id = (int)($_GET['id'] ?? 0);
$n = (int)($_GET['n'] ?? -1);
$lead = q('SELECT files FROM leads WHERE id = ?', [$id])->fetch();
$files = $lead ? (json_decode((string)$lead['files'], true) ?: []) : [];
$f = $files[$n] ?? null;
$path = $f ? lead_files_dir($id) . '/' . basename((string)$f['file']) : '';
if (!$f || !is_file($path)) {
    http_response_code(404);
    exit('Файл не найден');
}
$name = (string)$f['name'];
header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($path));
header("Content-Disposition: attachment; filename=\"" . preg_replace('~[^\w.\-]+~', '_', translit_slug(pathinfo($name, PATHINFO_FILENAME)) ?: 'file') . '.' . strtolower(pathinfo($path, PATHINFO_EXTENSION)) . "\"; filename*=UTF-8''" . rawurlencode($name));
header('X-Content-Type-Options: nosniff');
readfile($path);
