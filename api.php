<?php
require_once 'includes/functions.php';

header('Content-Type: application/json');
$response = ['success' => false];

function validateSchemeIntegrity($schemeData) {
    if (!isset($schemeData['blocks']) || !is_array($schemeData['blocks'])) {
        return false;
    }
    
    $blockIds = [];
    foreach ($schemeData['blocks'] as $block) {
        if (!isset($block['id']) || in_array($block['id'], $blockIds)) {
            return false;
        }
        $blockIds[] = $block['id'];
    }
    
    if (isset($schemeData['connections']) && is_array($schemeData['connections'])) {
        foreach ($schemeData['connections'] as $conn) {
            if (!isset($conn['from']) || !isset($conn['to'])) {
                return false;
            }
            if (!in_array($conn['from'], $blockIds) || !in_array($conn['to'], $blockIds)) {
                return false;
            }
        }
    }
    
    return true;
}

function hasCircularConnectionAPI($schemeData, $fromId, $toId) {
    $visited = [];
    $queue = [$toId];
    
    while (!empty($queue)) {
        $current = array_shift($queue);
        if ($current == $fromId) {
            return true;
        }
        if (in_array($current, $visited)) {
            continue;
        }
        $visited[] = $current;
        foreach ($schemeData['connections'] as $conn) {
            if ($conn['from'] == $current) {
                $queue[] = $conn['to'];
            }
        }
    }
    return false;
}

function validateConditionData($data) {
    $errors = [];
    
    // Проверка наличия всех полей
    if (!isset($data['variable']) || empty(trim($data['variable']))) {
        $errors[] = "Не указано имя переменной";
    }
    
    if (!isset($data['operator']) || empty($data['operator'])) {
        $errors[] = "Не выбран оператор сравнения";
    }
    
    if (!isset($data['value']) || $data['value'] === '') {
        $errors[] = "Не указано значение для сравнения";
    }
    
    if (!isset($data['if_true']) || empty($data['if_true'])) {
        $errors[] = "Не выбран блок для ветки ИСТИНА";
    }
    
    if (!isset($data['if_false']) || empty($data['if_false'])) {
        $errors[] = "Не выбран блок для ветки ЛОЖЬ";
    }
    
    // Если есть ошибки, возвращаем
    if (!empty($errors)) {
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Проверка что значение для сравнения - ЧИСЛО
    $value = trim($data['value']);
    if (!is_numeric($value)) {
        return [
            'valid' => false, 
            'errors' => ["Значение для сравнения '$value' не является числом. Блок условия работает ТОЛЬКО с числами!"]
        ];
    }
    
    // Проверка что переменная не начинается с цифры и содержит только допустимые символы
    $variable = trim($data['variable']);
    if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $variable)) {
        return [
            'valid' => false,
            'errors' => ["Имя переменной '$variable' недопустимо. Используйте только буквы, цифры и знак подчеркивания, имя не должно начинаться с цифры."]
        ];
    }
    
    return ['valid' => true, 'errors' => []];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $schemeData = loadSchemeData();
    
    if (isset($schemeData['connections'])) {
        if (!is_array($schemeData['connections'])) {
            $schemeData['connections'] = [];
        } else {
            $keys = array_keys($schemeData['connections']);
            if (!empty($keys)) {
                $isAssoc = !is_int($keys[0]);
                if ($isAssoc) {
                    $schemeData['connections'] = array_values($schemeData['connections']);
                }
            }
        }
    } else {
        $schemeData['connections'] = [];
    }
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_block':
                $type = $_POST['type'] ?? 'message';
                $x = isset($_POST['x']) ? (int)$_POST['x'] : rand(100, 500);
                $y = isset($_POST['y']) ? (int)$_POST['y'] : rand(100, 300);
                
                if ($type === 'start' || $type === 'end') {
                    $hasBlock = false;
                    foreach ($schemeData['blocks'] as $block) {
                        if ($block['type'] === $type) {
                            $hasBlock = true;
                            break;
                        }
                    }
                    if ($hasBlock) {
                        $response = ['success' => false, 'message' => 'Такой блок уже существует'];
                        break;
                    }
                }
                
                $defaultTexts = [
                    'start' => 'Начало',
                    'message' => 'Сообщение',
                    'question' => 'Вопрос',
                    'input' => 'Ожидание ответа',
                    'condition' => 'Условие',
                    'end' => 'Конец'
                ];
                
                $newBlock = [
                    'id' => $schemeData['nextId']++,
                    'type' => $type,
                    'text' => $defaultTexts[$type] ?? 'Блок',
                    'x' => $x,
                    'y' => $y,
                    'data' => []
                ];
                
                $schemeData['blocks'][] = $newBlock;
                
                if (!validateSchemeIntegrity($schemeData)) {
                    $response = ['success' => false, 'message' => 'Нарушена целостность схемы после добавления блока'];
                    break;
                }
                
                $result = saveSchemeData($schemeData);
                $response = $result !== false 
                    ? ['success' => true, 'block' => $newBlock] 
                    : ['success' => false, 'message' => 'Ошибка сохранения'];
                break;
                
            case 'update_block_data':
                $blockId = (int)$_POST['block_id'];
                $text = $_POST['text'] ?? '';
                $data = json_decode($_POST['data'] ?? '[]', true);
                
                // ============ ВАЛИДАЦИЯ БЛОКА УСЛОВИЯ ============
                $blockType = null;
                foreach ($schemeData['blocks'] as $b) {
                    if ($b['id'] == $blockId) {
                        $blockType = $b['type'];
                        break;
                    }
                }
                
                if ($blockType === 'condition') {
                    $validation = validateConditionData($data);
                    if (!$validation['valid']) {
                        $errorText = implode("\n• ", array_merge([''], $validation['errors']));
                        $response = [
                            'success' => false, 
                            'message' => "❌ Ошибка в блоке условия:\n• " . implode("\n• ", $validation['errors'])
                        ];
                        break;
                    }
                    
                    // Дополнительная проверка: блоки if_true и if_false должны существовать
                    $ifTrueExists = false;
                    $ifFalseExists = false;
                    foreach ($schemeData['blocks'] as $b) {
                        if ($b['id'] == $data['if_true']) $ifTrueExists = true;
                        if ($b['id'] == $data['if_false']) $ifFalseExists = true;
                    }
                    
                    if (!$ifTrueExists) {
                        $response = ['success' => false, 'message' => '❌ Выбранный блок для ветки ИСТИНА не существует'];
                        break;
                    }
                    if (!$ifFalseExists) {
                        $response = ['success' => false, 'message' => '❌ Выбранный блок для ветки ЛОЖЬ не существует'];
                        break;
                    }
                }
                // ============ КОНЕЦ ВАЛИДАЦИИ ============
                
                $updated = false;
                foreach ($schemeData['blocks'] as &$block) {
                    if ($block['id'] == $blockId) {
                        $block['text'] = $text;
                        $block['data'] = $data;
                        
                        if (in_array($block['type'], ['start', 'message', 'input']) && isset($data['next_block'])) {
                            $nextBlockId = (int)$data['next_block'];
                            
                            if (hasCircularConnectionAPI($schemeData, $blockId, $nextBlockId)) {
                                $response = ['success' => false, 'message' => 'Обнаружена циклическая связь. Проверьте маршрут диалога.'];
                                break 2;
                            }
                            
                            $schemeData['connections'] = array_filter($schemeData['connections'], 
                                function($conn) use ($blockId) {
                                    return $conn['from'] != $blockId;
                                });
                            
                            $schemeData['connections'][] = [
                                'from' => $blockId,
                                'to' => $nextBlockId,
                                'point_type' => 'from'
                            ];
                            
                            $schemeData['connections'] = array_values($schemeData['connections']);
                        }
                        
                        if ($block['type'] === 'condition') {
                            if (isset($data['if_true']) && $data['if_true']) {
                                $ifTrueId = (int)$data['if_true'];
                                $exists = false;
                                foreach ($schemeData['connections'] as $conn) {
                                    if ($conn['from'] == $blockId && $conn['to'] == $ifTrueId) {
                                        $exists = true;
                                        break;
                                    }
                                }
                                if (!$exists) {
                                    $schemeData['connections'][] = [
                                        'from' => $blockId,
                                        'to' => $ifTrueId,
                                        'condition' => 'true'
                                    ];
                                }
                            }
                            
                            if (isset($data['if_false']) && $data['if_false']) {
                                $ifFalseId = (int)$data['if_false'];
                                $exists = false;
                                foreach ($schemeData['connections'] as $conn) {
                                    if ($conn['from'] == $blockId && $conn['to'] == $ifFalseId) {
                                        $exists = true;
                                        break;
                                    }
                                }
                                if (!$exists) {
                                    $schemeData['connections'][] = [
                                        'from' => $blockId,
                                        'to' => $ifFalseId,
                                        'condition' => 'false'
                                    ];
                                }
                            }
                            
                            $schemeData['connections'] = array_values($schemeData['connections']);
                        }
                        
                        $updated = true;
                        break;
                    }
                }
                
                if ($updated) {
                    if (!validateSchemeIntegrity($schemeData)) {
                        $response = ['success' => false, 'message' => 'Нарушена целостность схемы после обновления блока'];
                        break;
                    }
                    $result = saveSchemeData($schemeData);
                    $response = $result !== false 
                        ? ['success' => true] 
                        : ['success' => false, 'message' => 'Ошибка сохранения данных'];
                } else {
                    $response = ['success' => false, 'message' => 'Блок не найден'];
                }
                break;
                
            case 'delete_block':
                $blockId = (int)$_POST['block_id'];
                
                $blockToDelete = null;
                foreach ($schemeData['blocks'] as $block) {
                    if ($block['id'] == $blockId) {
                        $blockToDelete = $block;
                        break;
                    }
                }
                
                if (!$blockToDelete) {
                    $response = ['success' => false, 'message' => 'Блок не найден'];
                    break;
                }
                
                $hasDependentBlocks = false;
                foreach ($schemeData['connections'] as $conn) {
                    if ($conn['from'] == $blockId) {
                        $hasDependentBlocks = true;
                        break;
                    }
                }
                
                if ($hasDependentBlocks) {
                    $response = ['success' => false, 'message' => 'Невозможно удалить блок, так как от него зависят другие блоки'];
                    break;
                }
                
                $schemeData['connections'] = array_filter($schemeData['connections'], 
                    function($conn) use ($blockId) {
                        return $conn['from'] != $blockId && $conn['to'] != $blockId;
                    });
                
                $schemeData['blocks'] = array_filter($schemeData['blocks'], 
                    function($block) use ($blockId) {
                        return $block['id'] != $blockId;
                    });
                
                $schemeData['blocks'] = array_values($schemeData['blocks']);
                $schemeData['connections'] = array_values($schemeData['connections']);
                
                if (!validateSchemeIntegrity($schemeData)) {
                    $response = ['success' => false, 'message' => 'Нарушена целостность схемы после удаления блока'];
                    break;
                }
                
                $result = saveSchemeData($schemeData);
                $response = ['success' => $result !== false];
                break;
                
            case 'add_connection':
                $fromId = (int)$_POST['from'];
                $toId = (int)$_POST['to'];
                $pointType = $_POST['point_type'] ?? null;
                
                if (hasCircularConnectionAPI($schemeData, $fromId, $toId)) {
                    $response = ['success' => false, 'message' => 'Обнаружена циклическая связь. Это может привести к бесконечному циклу.'];
                    break;
                }
                
                $exists = false;
                foreach ($schemeData['connections'] as $conn) {
                    if ($conn['from'] == $fromId && $conn['to'] == $toId) {
                        $exists = true;
                        break;
                    }
                }
                
                $fromBlock = null;
                $toBlock = null;
                foreach ($schemeData['blocks'] as $block) {
                    if ($block['id'] == $fromId) $fromBlock = $block;
                    if ($block['id'] == $toId) $toBlock = $block;
                }
                
                if (!$fromBlock || !$toBlock) {
                    $response = ['success' => false, 'message' => 'Блок не найден'];
                    break;
                }
                
                $outgoingCount = 0;
                foreach ($schemeData['connections'] as $conn) {
                    if ($conn['from'] == $fromId) {
                        $outgoingCount++;
                    }
                }
                
                $maxOutgoing = ($fromBlock && $fromBlock['type'] !== 'question' && $fromBlock['type'] !== 'condition') ? 1 : 1000;
                
                if (!$exists && $fromId && $toId && $fromId != $toId && $outgoingCount < $maxOutgoing) {
                    $newConnection = [
                        'from' => $fromId,
                        'to' => $toId
                    ];
                    
                    if ($pointType) {
                        $newConnection['point_type'] = $pointType;
                    }
                    
                    $schemeData['connections'][] = $newConnection;
                    $schemeData['connections'] = array_values($schemeData['connections']);
                    
                    if ($fromBlock['type'] === 'question') {
                        foreach ($schemeData['blocks'] as &$block) {
                            if ($block['id'] == $fromId) {
                                if (!isset($block['data'])) {
                                    $block['data'] = [];
                                }
                                if (!isset($block['data']['options'])) {
                                    $block['data']['options'] = [];
                                }
                                
                                $alreadyExists = false;
                                foreach ($block['data']['options'] as $opt) {
                                    if (isset($opt['next_block']) && $opt['next_block'] == $toId) {
                                        $alreadyExists = true;
                                        break;
                                    }
                                }
                                
                                if (!$alreadyExists) {
                                    $optionNumber = count($block['data']['options']) + 1;
                                    $block['data']['options'][] = [
                                        'text' => "Вариант $optionNumber",
                                        'next_block' => $toId
                                    ];
                                }
                                break;
                            }
                        }
                    }
                    
                    foreach ($schemeData['blocks'] as &$block) {
                        if ($block['id'] == $fromId && $block['type'] !== 'question' && $block['type'] !== 'condition') {
                            if (!isset($block['data'])) {
                                $block['data'] = [];
                            }
                            $block['data']['next_block'] = $toId;
                            break;
                        }
                    }
                    
                    if (!validateSchemeIntegrity($schemeData)) {
                        $response = ['success' => false, 'message' => 'Нарушена целостность схемы после добавления соединения'];
                        break;
                    }
                    
                    $result = saveSchemeData($schemeData);
                    $response = ['success' => $result !== false];
                } else {
                    $response = [
                        'success' => false, 
                        'message' => $exists ? 'Такое соединение уже существует' : 
                                   ($outgoingCount >= $maxOutgoing ? 'Превышено максимальное количество соединений' : 'Невозможно создать соединение')
                    ];
                }
                break;
                
            case 'delete_connection':
                $fromId = (int)$_POST['from'];
                $toId = (int)$_POST['to'];
                
                $schemeData['connections'] = array_filter($schemeData['connections'], 
                    function($conn) use ($fromId, $toId) {
                        return !($conn['from'] == $fromId && $conn['to'] == $toId);
                    });
                
                $schemeData['connections'] = array_values($schemeData['connections']);
                
                foreach ($schemeData['blocks'] as &$block) {
                    if ($block['id'] == $fromId && $block['type'] === 'question') {
                        if (isset($block['data']['options']) && is_array($block['data']['options'])) {
                            $block['data']['options'] = array_filter(
                                $block['data']['options'],
                                function($opt) use ($toId) {
                                    return !(isset($opt['next_block']) && $opt['next_block'] == $toId);
                                }
                            );
                            $block['data']['options'] = array_values($block['data']['options']);
                            
                            foreach ($block['data']['options'] as $index => &$opt) {
                                if (strpos($opt['text'] ?? '', 'Вариант') === 0) {
                                    $opt['text'] = 'Вариант ' . ($index + 1);
                                }
                            }
                        }
                        break;
                    }
                }
                
                foreach ($schemeData['blocks'] as &$block) {
                    if ($block['id'] == $fromId && $block['type'] !== 'question' && $block['type'] !== 'condition') {
                        if (isset($block['data']['next_block']) && $block['data']['next_block'] == $toId) {
                            unset($block['data']['next_block']);
                        }
                        break;
                    }
                }
                
                if (!validateSchemeIntegrity($schemeData)) {
                    $response = ['success' => false, 'message' => 'Нарушена целостность схемы после удаления соединения'];
                    break;
                }
                
                $result = saveSchemeData($schemeData);
                $response = ['success' => $result !== false];
                break;
                
            case 'update_position':
                $blockId = (int)$_POST['block_id'];
                $x = (int)$_POST['x'];
                $y = (int)$_POST['y'];
                
                foreach ($schemeData['blocks'] as &$block) {
                    if ($block['id'] == $blockId) {
                        $block['x'] = $x;
                        $block['y'] = $y;
                        break;
                    }
                }
                
                $result = saveSchemeData($schemeData);
                $response = ['success' => $result !== false];
                break;
                
            case 'clear_scheme':
                $schemeData = [
                    'title' => 'Новая схема диалога',
                    'blocks' => [],
                    'connections' => [],
                    'nextId' => 1,
                    'bot' => [
                        'token' => $schemeData['bot']['token'] ?? '',
                        'status' => 'stopped',
                        'last_update' => null,
                        'username' => $schemeData['bot']['username'] ?? '',
                        'name' => $schemeData['bot']['name'] ?? ''
                    ]
                ];
                $result = saveSchemeData($schemeData);
                $response = ['success' => $result !== false];
                break;
                
            case 'save_bot_token':
                $token = $_POST['token'] ?? '';
                if (empty($token)) {
                    $response = ['success' => false, 'message' => 'Токен не указан'];
                    break;
                }
                if (!preg_match('/^\d+:[a-zA-Z0-9_-]+$/', $token)) {
                    $response = ['success' => false, 'message' => 'Неверный формат токена.'];
                    break;
                }
                $result = setBotToken($token);
                if ($result) saveSchemeData($schemeData);
                $response = ['success' => $result, 'message' => $result ? 'Токен сохранен' : 'Ошибка сохранения'];
                break;
                
            case 'test_bot_token':
                $token = $_POST['token'] ?? '';
                if (empty($token)) { $response = ['success' => false, 'message' => 'Токен не указан']; break; }
                $botInfo = checkTelegramToken($token);
                if ($botInfo) {
                    setBotToken($token);
                    $schemeData = loadSchemeData();
                    $schemeData['bot']['username'] = $botInfo['username'] ?? '';
                    $schemeData['bot']['name'] = $botInfo['first_name'] ?? '';
                    saveSchemeData($schemeData);
                    $response = ['success' => true, 'bot_username' => $botInfo['username'] ?? '', 'bot_name' => $botInfo['first_name'] ?? ''];
                } else {
                    $response = ['success' => false, 'message' => 'Неверный токен или ошибка соединения'];
                }
                break;
                
            case 'get_bot_status':
                $running = checkBotStatusSimple();
                $token = getBotToken();
                $status = getBotStatus();
                $schemeData = loadSchemeData();
                $response = [
                    'success' => true,
                    'running' => $running,
                    'status' => $status,
                    'has_token' => !empty($token),
                    'bot_username' => $schemeData['bot']['username'] ?? '',
                    'bot_name' => $schemeData['bot']['name'] ?? ''
                ];
                break;
                
            case 'start_bot':
                $result = startBot();
                $response = ['success' => $result, 'message' => $result ? '✅ Бот запущен!' : '❌ Ошибка запуска'];
                break;
                
            case 'stop_bot':
                $result = stopBot();
                $response = ['success' => $result, 'message' => $result ? '✅ Бот остановлен!' : '❌ Ошибка остановки'];
                break;
                
            default:
                $response = ['success' => false, 'message' => 'Неизвестное действие'];
        }
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
?>