<?php
// telegram-bot/config.php
$SCHEME_FILE = dirname(__DIR__) . '/data.json';
$LOG_FILE = __DIR__ . '/bot.log';
$OUTPUT_LOG = __DIR__ . '/bot_output.log';

// Загружаем токен из data.json
$BOT_TOKEN = '';
if (file_exists($SCHEME_FILE)) {
    $jsonContent = file_get_contents($SCHEME_FILE);
    $data = json_decode($jsonContent, true);
    if ($data && isset($data['bot']['token'])) {
        $BOT_TOKEN = trim($data['bot']['token']);
    }
}

// Валидация токена
function validateBotToken($token) {
    return !empty($token) && preg_match('/^\d+:[a-zA-Z0-9_-]+$/', $token);
}
?>