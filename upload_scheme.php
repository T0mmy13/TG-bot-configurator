<?php
// upload_scheme.php - Загрузка схемы диалогов
require_once 'includes/functions.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['scheme_file'])) {
    $file = $_FILES['scheme_file'];
    
    // Проверяем тип файла
    $fileType = mime_content_type($file['tmp_name']);
    $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if ($fileExt !== 'json') {
        $response['message'] = 'Только JSON файлы разрешены';
        echo json_encode($response);
        exit;
    }
    
    // Читаем содержимое файла
    $content = file_get_contents($file['tmp_name']);
    $schemeData = json_decode($content, true);
    
    if (!$schemeData) {
        $response['message'] = 'Неверный формат JSON файла';
        echo json_encode($response);
        exit;
    }
    
    // Проверяем структуру схемы
    if (!isset($schemeData['blocks']) || !isset($schemeData['connections'])) {
        $response['message'] = 'Некорректная структура схемы';
        echo json_encode($response);
        exit;
    }
    
    // Создаем резервную копию текущей схемы если нужно
    if (isset($_POST['backup_current']) && $_POST['backup_current'] == '1') {
        $currentData = loadSchemeData();
        $backupDir = __DIR__ . '/backups';
        if (!file_exists($backupDir)) {
            mkdir($backupDir, 0777, true);
        }
        
        $backupFile = $backupDir . '/backup_' . date('Y-m-d_H-i-s') . '.json';
        file_put_contents($backupFile, json_encode($currentData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    // Обновляем токен бота (если он был в загружаемой схеме)
    $currentData = loadSchemeData();
    if (isset($schemeData['bot']['token']) && !empty($schemeData['bot']['token'])) {
        $currentData['bot']['token'] = $schemeData['bot']['token'];
    }
    if (isset($schemeData['bot']['username'])) {
        $currentData['bot']['username'] = $schemeData['bot']['username'];
    }
    if (isset($schemeData['bot']['name'])) {
        $currentData['bot']['name'] = $schemeData['bot']['name'];
    }
    
    // Объединяем остальные данные
    $currentData['blocks'] = $schemeData['blocks'];
    $currentData['connections'] = $schemeData['connections'];
    $currentData['nextId'] = $schemeData['nextId'] ?? 1;
    $currentData['title'] = $schemeData['title'] ?? 'Импортированная схема';
    
    // Сохраняем новую схему
    if (saveSchemeData($currentData)) {
        // ПРЯМОЙ РЕДИРЕКТ на главную страницу
        header('Location: index.php?message=' . urlencode('Схема успешно загружена!'));
        exit;
    } else {
        $response['message'] = 'Ошибка сохранения схемы';
    }
} else {
    $response['message'] = 'Файл не загружен';
}

// Только при ошибке возвращаем JSON
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>