<?php
define('SCHEME_FILE', 'data.json');

function loadSchemeData() {
    $defaultData = [
        'title' => 'Новая схема диалога',
        'blocks' => [],
        'connections' => [],
        'nextId' => 1,
        'bot' => [
            'token' => '',
            'status' => 'stopped',
            'last_update' => null,
            'username' => '',
            'name' => ''
        ]
    ];
    
    if (!file_exists(SCHEME_FILE)) {
        $result = saveSchemeData($defaultData);
        if ($result) {
            error_log("Создан новый файл схемы: " . SCHEME_FILE);
        }
        return $defaultData;
    }
    
    $jsonContent = file_get_contents(SCHEME_FILE);
    $data = json_decode($jsonContent, true);
    
    if (!$data) {
        return $defaultData;
    }
    
    $data = array_merge($defaultData, $data);
    
    if (!isset($data['blocks'])) $data['blocks'] = [];
    
    if (isset($data['connections'])) {
        if (!is_array($data['connections'])) {
            $data['connections'] = [];
        } else {
            $isAssoc = false;
            $keys = array_keys($data['connections']);
            if (!empty($keys)) {
                $isAssoc = !is_int($keys[0]);
            }
            if ($isAssoc) {
                $data['connections'] = array_values($data['connections']);
            }
        }
    } else {
        $data['connections'] = [];
    }
    
    if (!isset($data['nextId'])) {
        $maxId = 0;
        foreach ($data['blocks'] as $block) {
            if (isset($block['id']) && $block['id'] > $maxId) {
                $maxId = $block['id'];
            }
        }
        $data['nextId'] = $maxId + 1;
    }
    
    if (!isset($data['bot'])) {
        $data['bot'] = $defaultData['bot'];
    }
    
    return $data;
}

function saveSchemeData($schemeData) {
    if (isset($schemeData['connections']) && is_array($schemeData['connections'])) {
        $keys = array_keys($schemeData['connections']);
        if (!empty($keys)) {
            $isAssoc = !is_int($keys[0]);
            if ($isAssoc) {
                $schemeData['connections'] = array_values($schemeData['connections']);
            }
        }
    }
    return file_put_contents(SCHEME_FILE, json_encode($schemeData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function calculateConnectionPoints($fromBlock, $toBlock, $fromPointType = null) {
    $sizes = [
        'start' => ['width' => 120, 'height' => 120],
        'end' => ['width' => 120, 'height' => 120],
        'message' => ['width' => 160, 'height' => 80],
        'question' => ['width' => 160, 'height' => 80],
        'input' => ['width' => 160, 'height' => 80],
        'condition' => ['width' => 160, 'height' => 80]
    ];
    
    $fromType = $fromBlock['type'];
    $toType = $toBlock['type'];
    
    $fromSize = $sizes[$fromType] ?? ['width' => 160, 'height' => 80];
    $toSize = $sizes[$toType] ?? ['width' => 160, 'height' => 80];
    
    $x1 = $fromBlock['x'] + $fromSize['width'] / 2;
    $y1 = $fromBlock['y'] + $fromSize['height'];
    
    $x2 = $toBlock['x'] + $toSize['width'] / 2;
    $y2 = $toBlock['y'];
    
    return [$x1, $y1, $x2, $y2];
}

function calculateArrowPoints($x1, $y1, $x2, $y2) {
    $angle = atan2($y2 - $y1, $x2 - $x1);
    $arrowSize = 10;
    
    $x3 = $x2 - $arrowSize * cos($angle - M_PI/6);
    $y3 = $y2 - $arrowSize * sin($angle - M_PI/6);
    $x4 = $x2 - $arrowSize * cos($angle + M_PI/6);
    $y4 = $y2 - $arrowSize * sin($angle + M_PI/6);
    
    return "$x3,$y3 $x4,$y4 $x2,$y2";
}

function getBotStatus() {
    $schemeData = loadSchemeData();
    return $schemeData['bot']['status'] ?? 'stopped';
}

function setBotStatus($status) {
    $schemeData = loadSchemeData();
    $schemeData['bot']['status'] = $status;
    $schemeData['bot']['last_update'] = date('Y-m-d H:i:s');
    return saveSchemeData($schemeData);
}

function getBotToken() {
    $schemeData = loadSchemeData();
    return $schemeData['bot']['token'] ?? '';
}

function setBotToken($token) {
    $schemeData = loadSchemeData();
    $schemeData['bot']['token'] = $token;
    $schemeData['bot']['last_update'] = date('Y-m-d H:i:s');
    return saveSchemeData($schemeData);
}

function checkBotStatusSimple() {
    $status = getBotStatus();
    return $status === 'running';
}

function startBot() {
    setBotStatus('running');
    
    $botScript = realpath(dirname(__FILE__) . '/../telegram-bot/bot.php');
    $outputLog = dirname(__FILE__) . '/../telegram-bot/bot_output.log';
    
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $command = 'start /B php "' . $botScript . '" > "' . $outputLog . '" 2>&1';
        pclose(popen($command, 'r'));
    } else {
        $command = 'php "' . $botScript . '" > "' . $outputLog . '" 2>&1 &';
        exec($command);
    }
    
    return true;
}

function stopBot() {
    setBotStatus('stopped');
    
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        exec('taskkill /F /IM php.exe 2>nul');
    } else {
        exec('pkill -f "php.*bot.php" 2>/dev/null');
    }
    
    return true;
}

function checkTelegramToken($token) {
    if (empty($token)) return null;
    
    $url = "https://api.telegram.org/bot{$token}/getMe";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    if ($response) {
        $data = json_decode($response, true);
        if ($data && isset($data['ok']) && $data['ok']) {
            return $data['result'];
        }
    }
    
    return null;
}

function exportScheme() {
    $schemeData = loadSchemeData();
    
    $exportData = [
        'title' => $schemeData['title'] . ' (экспорт от ' . date('Y-m-d H:i:s') . ')',
        'blocks' => $schemeData['blocks'],
        'connections' => $schemeData['connections'],
        'nextId' => $schemeData['nextId'],
        'bot' => [
            'token' => $schemeData['bot']['token'] ?? '',
            'username' => $schemeData['bot']['username'] ?? '',
            'name' => $schemeData['bot']['name'] ?? ''
        ],
        'export_date' => date('Y-m-d H:i:s'),
        'export_version' => '1.0',
        'source' => 'Конструктор диалогов Telegram бота'
    ];
    
    return $exportData;
}

function createBackup() {
    $schemeData = loadSchemeData();
    $backupDir = dirname(__FILE__) . '/../backups';
    
    if (!file_exists($backupDir)) {
        mkdir($backupDir, 0777, true);
    }
    
    $backupFile = $backupDir . '/backup_' . date('Y-m-d_H-i-s') . '.json';
    
    if (file_put_contents($backupFile, json_encode($schemeData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
        return $backupFile;
    }
    
    return false;
}

function getLogFiles() {
    $logsDir = dirname(__FILE__) . '/../logs';
    
    if (!file_exists($logsDir)) {
        return [];
    }
    
    $files = scandir($logsDir);
    $logFiles = [];
    
    foreach ($files as $file) {
        if ($file != '.' && $file != '..' && pathinfo($file, PATHINFO_EXTENSION) == 'json') {
            $filePath = $logsDir . '/' . $file;
            $logFiles[] = [
                'name' => $file,
                'path' => $filePath,
                'size' => filesize($filePath),
                'modified' => filemtime($filePath)
            ];
        }
    }
    
    usort($logFiles, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
    
    return $logFiles;
}

function getLogsStats() {
    $logFiles = getLogFiles();
    $totalFiles = count($logFiles);
    $totalSize = 0;
    $totalMessages = 0;
    
    foreach ($logFiles as $log) {
        $totalSize += $log['size'];
        
        $content = file_get_contents($log['path']);
        $data = json_decode($content, true);
        
        if ($data && isset($data['messages'])) {
            $totalMessages += count($data['messages']);
        }
    }
    
    return [
        'total_files' => $totalFiles,
        'total_size_kb' => round($totalSize / 1024, 2),
        'total_messages' => $totalMessages,
        'average_messages_per_file' => $totalFiles > 0 ? round($totalMessages / $totalFiles, 2) : 0
    ];
}

function checkDirectories() {
    $directories = [
        dirname(__FILE__) . '/../logs',
        dirname(__FILE__) . '/../backups'
    ];
    
    foreach ($directories as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }
        
        $htaccess = $dir . '/.htaccess';
        if (!file_exists($htaccess)) {
            $htaccessContent = "Order deny,allow\nDeny from all\n";
            file_put_contents($htaccess, $htaccessContent);
        }
    }
    
    return true;
}

checkDirectories();
?>