<?php
require_once __DIR__ . '/config.php';

ignore_user_abort(true);
set_time_limit(0);

function logMessage($msg) {
    global $LOG_FILE;
    $time = date('H:i:s');
    $line = "[$time] $msg\n";
    file_put_contents($LOG_FILE, $line, FILE_APPEND);
    echo $line;
}

function saveChatLog($chat_id, $user_data, $message_type, $message_text, $vars = []) {
    $logsDir = dirname(__DIR__) . '/logs';
    
    if (!file_exists($logsDir)) {
        mkdir($logsDir, 0777, true);
    }
    
    $logFile = $logsDir . '/chat_' . $chat_id . '_' . date('Y-m-d') . '.json';
    
    if (file_exists($logFile)) {
        $log = json_decode(file_get_contents($logFile), true);
    } else {
        $log = [
            'user_info' => [
                'chat_id' => $chat_id,
                'username' => $user_data['username'] ?? 'не указан',
                'first_name' => $user_data['first_name'] ?? 'не указан',
                'last_name' => $user_data['last_name'] ?? 'не указан',
                'start_time' => date('Y-m-d H:i:s'),
                'last_activity' => date('Y-m-d H:i:s'),
                'variables' => []
            ],
            'messages' => []
        ];
    }
    
    $log['user_info']['last_activity'] = date('Y-m-d H:i:s');
    
    if (!empty($vars)) {
        $log['user_info']['variables'] = $vars;
    }
    
    $log['messages'][] = [
        'time' => date('H:i:s'),
        'type' => $message_type,
        'text' => $message_text,
        'timestamp' => time()
    ];
    
    if (count($log['messages']) > 100) {
        $log['messages'] = array_slice($log['messages'], -100);
    }
    
    file_put_contents($logFile, json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function validateVariable($var_name, &$vars, $operation = 'read') {
    if (!isset($vars[$var_name])) {
        logMessage("⚠️ ПРЕДУПРЕЖДЕНИЕ: Переменная '$var_name' не существует, создаём с значением 0");
        $vars[$var_name] = 0;
        return false;
    }
    return true;
}

function isNumericVariable($var_name, &$vars) {
    if (!isset($vars[$var_name])) {
        logMessage("⚠️ ПРЕДУПРЕЖДЕНИЕ: Переменная '$var_name' не существует в числовой проверке");
        return false;
    }
    
    if (!is_numeric($vars[$var_name])) {
        logMessage("❌ ОШИБКА: Переменная '$var_name' = '{$vars[$var_name]}' не является числом! Используйте числовые значения для сравнения.");
        return false;
    }
    
    return true;
}

function applyActions($actions, &$vars, $user_input = null) {
    if (empty($actions) || !is_array($actions)) return;
    
    foreach ($actions as $action) {
        if (!isset($action['type']) || !isset($action['var'])) continue;
        
        $var = $action['var'];
        $value = $action['value'] ?? 0;
        
        switch ($action['type']) {
            case 'set':
                $vars[$var] = $value;
                logMessage("✅ Переменная $var = $value");
                break;
            case 'inc':
                if (!validateVariable($var, $vars)) {
                    $vars[$var] = 0;
                }
                if (!is_numeric($vars[$var])) {
                    logMessage("❌ ОШИБКА: Нельзя увеличить нечисловую переменную '$var' = '{$vars[$var]}'");
                    break;
                }
                $vars[$var] = ($vars[$var] ?? 0) + $value;
                logMessage("✅ Переменная $var увеличена на $value = " . $vars[$var]);
                break;
            case 'dec':
                if (!validateVariable($var, $vars)) {
                    $vars[$var] = 0;
                }
                if (!is_numeric($vars[$var])) {
                    logMessage("❌ ОШИБКА: Нельзя уменьшить нечисловую переменную '$var' = '{$vars[$var]}'");
                    break;
                }
                $vars[$var] = ($vars[$var] ?? 0) - $value;
                logMessage("✅ Переменная $var уменьшена на $value = " . $vars[$var]);
                break;
            case 'save_input':
                if ($user_input !== null) {
                    $vars[$var] = $user_input;
                    logMessage("✅ Переменная $var = '$user_input' (сохранён ввод)");
                }
                break;
            case 'add_input':
                if ($user_input !== null) {
                    if (!validateVariable($var, $vars)) {
                        $vars[$var] = 0;
                    }
                    if (!is_numeric($vars[$var])) {
                        logMessage("❌ ОШИБКА: Нельзя прибавить к нечисловой переменной '$var' = '{$vars[$var]}'");
                        break;
                    }
                    if (is_numeric($user_input)) {
                        $vars[$var] = ($vars[$var] ?? 0) + intval($user_input);
                        logMessage("✅ Переменная $var + $user_input = " . $vars[$var]);
                    } else {
                        logMessage("⚠️ ПРЕДУПРЕЖДЕНИЕ: Переменная $var не изменена (введён нечисловой текст '$user_input')");
                    }
                }
                break;
        }
    }
}

function replacePlaceholders($text, $vars) {
    if (empty($vars) || !is_array($vars)) return $text;
    
    foreach ($vars as $key => $value) {
        $text = str_replace('{' . $key . '}', $value, $text);
    }
    return $text;
}

function sendTelegramMessage($chat_id, $text, $buttons = [], $edit_message_id = null, $new_message = false, $vars = []) {
    global $BOT_TOKEN;
    
    $text = replacePlaceholders($text, $vars);
    
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'Markdown',
        'disable_web_page_preview' => true
    ];
    
    if (!empty($buttons)) {
        $keyboard = ['inline_keyboard' => []];
        foreach ($buttons as $row) {
            $keyboard_row = [];
            foreach ($row as $button) {
                $button_text = replacePlaceholders($button['text'], $vars);
                $keyboard_row[] = [
                    'text' => $button_text,
                    'callback_data' => $button['action']
                ];
            }
            $keyboard['inline_keyboard'][] = $keyboard_row;
        }
        $data['reply_markup'] = json_encode($keyboard);
    }
    
    if ($edit_message_id && !$new_message) {
        $url = "https://api.telegram.org/bot{$BOT_TOKEN}/editMessageText";
        $data['message_id'] = $edit_message_id;
        $action = "Отредактировано";
    } else {
        $url = "https://api.telegram.org/bot{$BOT_TOKEN}/sendMessage";
        $action = "Отправлено";
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) logMessage("Ошибка отправки в $chat_id: $error");
    logMessage("$action в $chat_id: " . mb_substr($text, 0, 50, 'UTF-8') . "...");
    
    if ((!$edit_message_id || $new_message) && $result) {
        $response = json_decode($result, true);
        if ($response && isset($response['result']['message_id'])) {
            return $response['result']['message_id'];
        }
    }
    return $result;
}

function deleteTelegramMessage($chat_id, $message_id) {
    global $BOT_TOKEN;
    
    $url = "https://api.telegram.org/bot{$BOT_TOKEN}/deleteMessage";
    $data = [
        'chat_id' => $chat_id,
        'message_id' => $message_id
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($ch);
    curl_close($ch);
    
    if ($result) {
        logMessage("Удалено сообщение $message_id в чате $chat_id");
        return true;
    }
    return false;
}

function handlePreviousMessageBehavior($chat_id, $current_block) {
    global $user_states;
    
    if (!isset($user_states[$chat_id]['last_message_id']) || 
        !isset($user_states[$chat_id]['last_message_type']) ||
        !isset($user_states[$chat_id]['last_behavior'])) {
        return;
    }
    
    $last_message_id = $user_states[$chat_id]['last_message_id'];
    $last_behavior = $user_states[$chat_id]['last_behavior'];
    
    switch ($last_behavior) {
        case 'delete':
            deleteTelegramMessage($chat_id, $last_message_id);
            break;
        case 'replace':
            $user_states[$chat_id]['message_to_replace'] = $last_message_id;
            break;
    }
}

function processBlock($block_id, $chat_id, $user_input = null) {
    global $blocks, $connections, $user_states;
    
    if (!isset($blocks[$block_id])) {
        sendTelegramMessage($chat_id, "❌ Ошибка: блок не найден", [], null, false, $user_states[$chat_id]['vars'] ?? []);
        return null;
    }
    
    $block = $blocks[$block_id];
    $type = $block['type'];
    $data = $block['data'] ?? [];
    $behavior = $data['behavior'] ?? 'keep';
    
    if (!isset($user_states[$chat_id]['vars'])) {
        $user_states[$chat_id]['vars'] = [];
    }
    
    if (isset($data['actions']) && is_array($data['actions']) && $type !== 'input') {
        applyActions($data['actions'], $user_states[$chat_id]['vars'], $user_input);
    }
    
    handlePreviousMessageBehavior($chat_id, $block);
    
    $send_new_message = !(isset($user_states[$chat_id]['message_to_replace']) && $behavior !== 'keep');
    
    if (isset($data['delay']) && $data['delay'] > 0) {
        sleep($data['delay']);
    }
    
    switch ($type) {
        case 'start':
            $message = $data['message'] ?? 'Привет! Я ваш бот.';
            $message_id = sendTelegramMessage($chat_id, $message, [], null, true, $user_states[$chat_id]['vars']);
            
            if ($message_id) {
                $user_states[$chat_id]['message_id'] = $message_id;
                $user_states[$chat_id]['last_message_id'] = $message_id;
                $user_states[$chat_id]['last_message_type'] = 'start';
                $user_states[$chat_id]['last_behavior'] = $behavior;
                unset($user_states[$chat_id]['message_to_replace']);
            }
            
            saveChatLog($chat_id, [], 'bot', replacePlaceholders($message, $user_states[$chat_id]['vars'] ?? []), $user_states[$chat_id]['vars']);
            
            $next_block = $data['next_block'] ?? null;
            if (!$next_block && isset($connections[$block_id]) && !empty($connections[$block_id])) {
                $next_block = $connections[$block_id][0];
            }
            
            if ($next_block) {
                usleep(500000);
                processBlock($next_block, $chat_id);
            }
            break;
            
        case 'message':
            $message = $data['message'] ?? 'Сообщение';
            
            if (!$send_new_message && isset($user_states[$chat_id]['message_to_replace'])) {
                $message_id_to_edit = $user_states[$chat_id]['message_to_replace'];
                sendTelegramMessage($chat_id, $message, [], $message_id_to_edit, false, $user_states[$chat_id]['vars']);
                $new_message_id = $message_id_to_edit;
                unset($user_states[$chat_id]['message_to_replace']);
            } else {
                $new_message_id = sendTelegramMessage($chat_id, $message, [], null, true, $user_states[$chat_id]['vars']);
            }
            
            if ($new_message_id) {
                $user_states[$chat_id]['message_id'] = $new_message_id;
                $user_states[$chat_id]['last_message_id'] = $new_message_id;
                $user_states[$chat_id]['last_message_type'] = 'message';
                $user_states[$chat_id]['last_behavior'] = $behavior;
            }
            
            saveChatLog($chat_id, [], 'bot', replacePlaceholders($message, $user_states[$chat_id]['vars'] ?? []), $user_states[$chat_id]['vars']);
            
            $next_block = $data['next_block'] ?? null;
            if (!$next_block && isset($connections[$block_id]) && !empty($connections[$block_id])) {
                $next_block = $connections[$block_id][0];
            }
            
            if ($next_block) {
                usleep(500000);
                processBlock($next_block, $chat_id);
            }
            break;
            
        case 'question':
            $question = $data['question'] ?? 'Выберите вариант:';
            $buttons = [];
            $row = [];
            
            if (!empty($data['options'])) {
                foreach ($data['options'] as $option) {
                    $row[] = [
                        'text' => $option['text'] ?? 'Вариант',
                        'action' => "goto_" . ($option['next_block'] ?? 1)
                    ];
                }
                $buttons[] = $row;
            }
            
            if (!$send_new_message && isset($user_states[$chat_id]['message_to_replace'])) {
                $message_id_to_edit = $user_states[$chat_id]['message_to_replace'];
                sendTelegramMessage($chat_id, $question, $buttons, $message_id_to_edit, false, $user_states[$chat_id]['vars']);
                $new_message_id = $message_id_to_edit;
                unset($user_states[$chat_id]['message_to_replace']);
            } else {
                $new_message_id = sendTelegramMessage($chat_id, $question, $buttons, null, true, $user_states[$chat_id]['vars']);
            }
            
            if ($new_message_id) {
                $user_states[$chat_id]['message_id'] = $new_message_id;
                $user_states[$chat_id]['last_message_id'] = $new_message_id;
                $user_states[$chat_id]['last_message_type'] = 'question';
                $user_states[$chat_id]['last_behavior'] = $behavior;
            }
            
            saveChatLog($chat_id, [], 'bot', replacePlaceholders($question, $user_states[$chat_id]['vars'] ?? []), $user_states[$chat_id]['vars']);
            break;
            
        case 'input':
            $message = $data['message'] ?? 'Пожалуйста, введите ваш ответ...';
            
            if (!$send_new_message && isset($user_states[$chat_id]['message_to_replace'])) {
                $message_id_to_edit = $user_states[$chat_id]['message_to_replace'];
                sendTelegramMessage($chat_id, $message, [], $message_id_to_edit, false, $user_states[$chat_id]['vars']);
                $new_message_id = $message_id_to_edit;
                unset($user_states[$chat_id]['message_to_replace']);
            } else {
                $new_message_id = sendTelegramMessage($chat_id, $message, [], null, true, $user_states[$chat_id]['vars']);
            }
            
            if ($new_message_id) {
                $user_states[$chat_id]['message_id'] = $new_message_id;
                $user_states[$chat_id]['last_message_id'] = $new_message_id;
                $user_states[$chat_id]['last_message_type'] = 'input';
                $user_states[$chat_id]['last_behavior'] = $behavior;
                $user_states[$chat_id]['waiting_for_input'] = true;
                $user_states[$chat_id]['input_next_block'] = $data['next_block'] ?? null;
                $user_states[$chat_id]['input_actions'] = $data['actions'] ?? [];
                
                if (!$user_states[$chat_id]['input_next_block'] && isset($connections[$block_id]) && !empty($connections[$block_id])) {
                    $user_states[$chat_id]['input_next_block'] = $connections[$block_id][0];
                }
            }
            
            saveChatLog($chat_id, [], 'bot', replacePlaceholders($message, $user_states[$chat_id]['vars'] ?? []), $user_states[$chat_id]['vars']);
            logMessage("Бот ожидает ответа от пользователя $chat_id");
            break;
            
        case 'condition':
            if (!isset($data['variable']) || !isset($data['operator']) || !isset($data['value']) || !isset($data['if_true']) || !isset($data['if_false'])) {
                logMessage("❌ ОШИБКА: Неполная настройка блока условия");
                $next_block = null;
            } else {
                $var_name = $data['variable'];
                
                if (!validateVariable($var_name, $user_states[$chat_id]['vars'])) {
                    $user_states[$chat_id]['vars'][$var_name] = 0;
                    logMessage("⚠️ Переменная '$var_name' не существовала, установлена в 0");
                }
                
                if (!isNumericVariable($var_name, $user_states[$chat_id]['vars'])) {
                    logMessage("❌ ОШИБКА: Невозможно выполнить сравнение - переменная '$var_name' не является числом!");
                    sendTelegramMessage($chat_id, "❌ *Ошибка в сценарии*\n\nПеременная *{$var_name}* = '{$user_states[$chat_id]['vars'][$var_name]}' не является числом.\n\n🔧 Используйте числовые значения для сравнения.", [], null, false, $user_states[$chat_id]['vars']);
                    $next_block = null;
                    break;
                }
                
                if (!is_numeric($data['value'])) {
                    logMessage("❌ ОШИБКА: Значение для сравнения '{$data['value']}' не является числом!");
                    sendTelegramMessage($chat_id, "❌ *Ошибка в сценарии*\n\nЗначение *{$data['value']}* не является числом.\n\n🔧 Используйте числовые значения для сравнения.", [], null, false, $user_states[$chat_id]['vars']);
                    $next_block = null;
                    break;
                }
                
                $var_value = $user_states[$chat_id]['vars'][$var_name];
                $compare_value = $data['value'];
                $condition = false;
                
                switch ($data['operator']) {
                    case '==': $condition = ($var_value == $compare_value); break;
                    case '!=': $condition = ($var_value != $compare_value); break;
                    case '>': $condition = ($var_value > $compare_value); break;
                    case '>=': $condition = ($var_value >= $compare_value); break;
                    case '<': $condition = ($var_value < $compare_value); break;
                    case '<=': $condition = ($var_value <= $compare_value); break;
                }
                
                $next_block = $condition ? (int)$data['if_true'] : (int)$data['if_false'];
                logMessage("✅ Условие: {$var_name} = $var_value {$data['operator']} $compare_value => " . ($condition ? 'Истина' : 'Ложь') . ", переход к блоку $next_block");
            }
            
            if ($next_block) {
                usleep(500000);
                processBlock($next_block, $chat_id);
            }
            break;
            
        case 'end':
            $message = $data['message'] ?? 'Диалог завершен.';
            
            if (!$send_new_message && isset($user_states[$chat_id]['message_to_replace'])) {
                $message_id_to_edit = $user_states[$chat_id]['message_to_replace'];
                sendTelegramMessage($chat_id, $message, [], $message_id_to_edit, false, $user_states[$chat_id]['vars']);
                $new_message_id = $message_id_to_edit;
                unset($user_states[$chat_id]['message_to_replace']);
            } else {
                $new_message_id = sendTelegramMessage($chat_id, $message, [], null, true, $user_states[$chat_id]['vars']);
            }
            
            if ($new_message_id) {
                $user_states[$chat_id]['message_id'] = $new_message_id;
                $user_states[$chat_id]['last_message_id'] = $new_message_id;
                $user_states[$chat_id]['last_message_type'] = 'end';
                $user_states[$chat_id]['last_behavior'] = $behavior;
            }
            
            if (isset($data['actions']) && is_array($data['actions'])) {
                applyActions($data['actions'], $user_states[$chat_id]['vars'], $user_input);
            }
            
            saveChatLog($chat_id, [], 'bot', replacePlaceholders($message, $user_states[$chat_id]['vars'] ?? []), $user_states[$chat_id]['vars']);
            
            unset($user_states[$chat_id]['current_block']);
            break;
    }
    
    if ($type !== 'end' && $type !== 'condition') {
        $user_states[$chat_id]['current_block'] = $block_id;
    }
    
    return null;
}

$last_update_id = 0;
logMessage("=== БОТ ЗАПУЩЕН ===");

if (empty($BOT_TOKEN)) {
    logMessage("ОШИБКА: Установите токен бота в настройках конструктора");
    exit;
}

$schemeFile = dirname(__DIR__) . '/data.json';
if (!file_exists($schemeFile)) {
    logMessage("ОШИБКА: data.json не найден");
    exit;
}

$schemeData = json_decode(file_get_contents($schemeFile), true);
if (!$schemeData) {
    logMessage("ОШИБКА: Не удалось загрузить data.json");
    exit;
}

$blocks = [];
foreach ($schemeData['blocks'] as $block) {
    $blocks[$block['id']] = $block;
}

$connections = [];

if (isset($schemeData['connections'])) {
    $rawConnections = $schemeData['connections'];
    if (is_array($rawConnections)) {
        $keys = array_keys($rawConnections);
        if (!empty($keys)) {
            $isAssoc = !is_int($keys[0]);
            if ($isAssoc) {
                $rawConnections = array_values($rawConnections);
            }
        }
        foreach ($rawConnections as $conn) {
            if (!isset($conn['from']) || !isset($conn['to'])) continue;
            if (!isset($connections[$conn['from']])) {
                $connections[$conn['from']] = [];
            }
            $connections[$conn['from']][] = $conn['to'];
        }
    }
}

logMessage("Загружено блоков: " . count($blocks));
$user_states = [];

while (true) {
    try {
        $url = "https://api.telegram.org/bot{$BOT_TOKEN}/getUpdates?offset=" . ($last_update_id + 1) . "&timeout=10";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        if ($response === false) {
            sleep(5);
            continue;
        }
        
        $data = json_decode($response, true);
        
        if (isset($data['result'])) {
            foreach ($data['result'] as $update) {
                $last_update_id = $update['update_id'];
                
                if (isset($update['message']) && strpos($update['message']['text'], '/start') === 0) {
                    $chat_id = $update['message']['chat']['id'];
                    $user_data = $update['message']['from'];
                    
                    logMessage(($user_data['first_name'] ?? 'Пользователь') . " ($chat_id) написал /start");
                    saveChatLog($chat_id, $user_data, 'user', '/start');
                    
                    $user_states[$chat_id] = [
                        'current_block' => null,
                        'message_id' => null,
                        'last_message_id' => null,
                        'last_message_type' => null,
                        'last_behavior' => null,
                        'message_to_replace' => null,
                        'vars' => []
                    ];
                    
                    $start_block = null;
                    foreach ($blocks as $block) {
                        if ($block['type'] === 'start') {
                            $start_block = $block;
                            break;
                        }
                    }
                    
                    if ($start_block) {
                        processBlock($start_block['id'], $chat_id);
                    } else {
                        sendTelegramMessage($chat_id, "❌ Бот не настроен. Блок 'Начало' не найден.", [], null, false, []);
                    }
                }
                
                elseif (isset($update['message']) && isset($update['message']['text'])) {
                    $chat_id = $update['message']['chat']['id'];
                    $user_data = $update['message']['from'];
                    $user_text = $update['message']['text'];
                    
                    logMessage("Получен текст от $chat_id: " . mb_substr($user_text, 0, 50, 'UTF-8') . "...");
                    saveChatLog($chat_id, $user_data, 'user', $user_text);
                    
                    if (isset($user_states[$chat_id]) && isset($user_states[$chat_id]['waiting_for_input']) && $user_states[$chat_id]['waiting_for_input']) {
                        $next_block = $user_states[$chat_id]['input_next_block'] ?? null;
                        $actions = $user_states[$chat_id]['input_actions'] ?? [];
                        
                        unset($user_states[$chat_id]['waiting_for_input']);
                        unset($user_states[$chat_id]['input_next_block']);
                        unset($user_states[$chat_id]['input_actions']);
                        
                        if (!empty($actions)) {
                            applyActions($actions, $user_states[$chat_id]['vars'], $user_text);
                        }
                        
                        if ($next_block) {
                            $user_states[$chat_id]['last_input'] = $user_text;
                            processBlock($next_block, $chat_id, $user_text);
                        } else {
                            sendTelegramMessage($chat_id, "❌ Ошибка в настройке диалога.", [], null, false, $user_states[$chat_id]['vars'] ?? []);
                        }
                    }
                }
                
                elseif (isset($update['callback_query'])) {
                    $callback = $update['callback_query'];
                    $chat_id = $callback['message']['chat']['id'];
                    $user_data = $callback['from'];
                    $callback_data = $callback['data'];
                    $message_id = $callback['message']['message_id'];
                    
                    logMessage("Нажата кнопка: $callback_data в чате $chat_id");
                    
                    $button_text = "Неизвестная кнопка";
                    if (isset($callback['message']['reply_markup']['inline_keyboard'])) {
                        foreach ($callback['message']['reply_markup']['inline_keyboard'] as $row) {
                            foreach ($row as $btn) {
                                if (isset($btn['callback_data']) && $btn['callback_data'] == $callback_data) {
                                    $button_text = $btn['text'] ?? "Кнопка";
                                    break 2;
                                }
                            }
                        }
                    }
                    saveChatLog($chat_id, $user_data, 'user', "[Кнопка] " . $button_text);
                    
                    $answerUrl = "https://api.telegram.org/bot{$BOT_TOKEN}/answerCallbackQuery?callback_query_id=" . $callback['id'];
                    file_get_contents($answerUrl);
                    
                    if (strpos($callback_data, 'goto_') === 0) {
                        $block_id = (int) str_replace('goto_', '', $callback_data);
                        $user_states[$chat_id]['message_id'] = $message_id;
                        processBlock($block_id, $chat_id, $button_text);
                    }
                }
            }
        }
        
        sleep(1);
        
    } catch (Exception $e) {
        logMessage("❌ Ошибка: " . $e->getMessage());
        sleep(5);
    }
}
?>