<?php
// download_log.php - Скачивание лог-файла
$logsDir = __DIR__ . '/logs';

if (!file_exists($logsDir)) {
    mkdir($logsDir, 0777, true);
}

$filename = $_GET['file'] ?? '';

// Безопасная проверка имени файла
function safeFileName($name) {
    return preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
}

$filename = safeFileName($filename);
$filepath = $logsDir . '/' . $filename;

if (file_exists($filepath)) {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filepath));
    
    readfile($filepath);
    exit;
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Файл не найден'], JSON_UNESCAPED_UNICODE);
}
?>