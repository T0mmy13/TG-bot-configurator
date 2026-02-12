<?php
header('Content-Type: application/json');

$logsDir = __DIR__ . '/logs';
$filename = $_GET['file'] ?? '';

function safeFileName($name) {
    return preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
}

$filename = safeFileName($filename);
$filepath = $logsDir . '/' . $filename;

if (file_exists($filepath)) {
    $content = file_get_contents($filepath);
    $data = json_decode($content, true);
    
    if ($data) {
        // Убеждаемся, что поле variables существует
        if (!isset($data['user_info']['variables'])) {
            $data['user_info']['variables'] = [];
        }
        echo json_encode(['success' => true, 'log' => $data], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['success' => false, 'message' => 'Неверный формат лога'], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Файл не найден'], JSON_UNESCAPED_UNICODE);
}
exit;
?>