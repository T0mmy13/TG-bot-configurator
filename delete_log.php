<?php
// delete_log.php - Удаление лог-файла
header('Content-Type: application/json');

$logsDir = __DIR__ . '/logs';
$filename = $_GET['file'] ?? '';

// Безопасная проверка имени файла
function safeFileName($name) {
    return preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
}

$filename = safeFileName($filename);
$filepath = $logsDir . '/' . $filename;

if (file_exists($filepath)) {
    if (unlink($filepath)) {
        echo json_encode(['success' => true, 'message' => 'Лог удален'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка удаления'], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Файл не найден'], JSON_UNESCAPED_UNICODE);
}
exit;
?>