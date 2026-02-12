<?php
require_once 'includes/functions.php';

header('Content-Type: text/html; charset=utf-8');

$schemeData = loadSchemeData();

echo '<!DOCTYPE html>
<html>
<head>
    <title>Отладка схемы</title>
    <style>
        body { font-family: monospace; margin: 20px; }
        .block { margin: 10px 0; padding: 10px; border: 1px solid #ccc; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        pre { background: #f5f5f5; padding: 10px; overflow: auto; }
    </style>
</head>
<body>
    <h1>Отладка конструктора диалогов</h1>
    
    <div class="block">
        <h2>Информация о схеме</h2>
        <p>Блоков: ' . count($schemeData['blocks']) . '</p>
        <p>Соединений: ' . (isset($schemeData['connections']) ? (is_array($schemeData['connections']) ? count($schemeData['connections']) : 'object') : '0') . '</p>
        <p>Next ID: ' . ($schemeData['nextId'] ?? 'не указан') . '</p>
    </div>
    
    <div class="block">
        <h2>Блоки</h2>';
        
if (empty($schemeData['blocks'])) {
    echo '<p class="warning">Нет блоков</p>';
} else {
    echo '<ul>';
    foreach ($schemeData['blocks'] as $block) {
        echo '<li>#' . $block['id'] . ' - ' . $block['type'] . ' ("' . $block['text'] . '") - x:' . $block['x'] . ', y:' . $block['y'] . '</li>';
    }
    echo '</ul>';
}

echo '</div>

    <div class="block">
        <h2>Соединения</h2>';
        
if (empty($schemeData['connections'])) {
    echo '<p class="warning">Нет соединений</p>';
} else {
    echo '<ul>';
    $connections = is_array($schemeData['connections']) ? $schemeData['connections'] : array_values($schemeData['connections']);
    foreach ($connections as $conn) {
        echo '<li>' . $conn['from'] . ' → ' . $conn['to'] . ' (type: ' . ($conn['point_type'] ?? 'none') . ')</li>';
    }
    echo '</ul>';
}

echo '</div>

    <div class="block">
        <h2>Bot информация</h2>
        <p>Токен: ' . (!empty($schemeData['bot']['token']) ? 'установлен' : 'не установлен') . '</p>
        <p>Статус: ' . ($schemeData['bot']['status'] ?? 'unknown') . '</p>
        <p>Username: @' . ($schemeData['bot']['username'] ?? 'не указан') . '</p>
    </div>
    
    <div class="block">
        <h2>Полные данные JSON</h2>
        <pre>' . json_encode($schemeData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . '</pre>
    </div>
    
    <div class="block">
        <h2>Действия</h2>
        <p><a href="index.php" target="_blank">Перейти в конструктор</a></p>
        <p><a href="debug.php?action=validate">Проверить целостность</a></p>
        <p><a href="debug.php?action=reset">Сбросить схему (очистить)</a></p>
    </div>
</body>
</html>';

// Обработка действий
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'validate':
            // Проверка целостности
            $errors = [];
            
            // Проверка уникальности ID блоков
            $blockIds = [];
            foreach ($schemeData['blocks'] as $block) {
                if (isset($blockIds[$block['id']])) {
                    $errors[] = 'Дублирование ID блока: ' . $block['id'];
                }
                $blockIds[$block['id']] = true;
            }
            
            // Проверка соединений
            if (isset($schemeData['connections'])) {
                $connections = is_array($schemeData['connections']) ? $schemeData['connections'] : array_values($schemeData['connections']);
                foreach ($connections as $conn) {
                    if (!isset($conn['from']) || !isset($conn['to'])) {
                        $errors[] = 'Некорректное соединение: ' . json_encode($conn);
                        continue;
                    }
                    
                    $fromExists = false;
                    $toExists = false;
                    foreach ($schemeData['blocks'] as $block) {
                        if ($block['id'] == $conn['from']) $fromExists = true;
                        if ($block['id'] == $conn['to']) $toExists = true;
                    }
                    
                    if (!$fromExists) $errors[] = 'Соединение ссылается на несуществующий блок from: ' . $conn['from'];
                    if (!$toExists) $errors[] = 'Соединение ссылается на несуществующий блок to: ' . $conn['to'];
                }
            }
            
            if (empty($errors)) {
                echo '<div class="block success"><h3>✓ Целостность схемы в порядке</h3></div>';
            } else {
                echo '<div class="block error"><h3>✗ Найдены ошибки:</h3><ul>';
                foreach ($errors as $error) {
                    echo '<li>' . $error . '</li>';
                }
                echo '</ul></div>';
            }
            break;
            
        case 'reset':
            // Сброс схемы
            $defaultData = [
                'title' => 'Новая схема диалога',
                'blocks' => [],
                'connections' => [],
                'nextId' => 1,
                'bot' => [
                    'token' => $schemeData['bot']['token'] ?? '',
                    'status' => 'stopped',
                    'last_update' => null,
                    'username' => '',
                    'name' => ''
                ]
            ];
            
            saveSchemeData($defaultData);
            echo '<div class="block success"><h3>✓ Схема сброшена</h3></div>';
            echo '<meta http-equiv="refresh" content="2;url=debug.php">';
            break;
    }
}
?>