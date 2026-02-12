<?php
require_once 'includes/functions.php';

$schemeData = loadSchemeData();

$botToken = $schemeData['bot']['token'] ?? '';
$botUsername = $schemeData['bot']['username'] ?? '';
$botStatus = $schemeData['bot']['status'] ?? 'stopped';
$botRunning = ($botStatus === 'running');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    require_once 'api.php';
    exit;
}

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <?php require_once 'includes/header.php'; ?>
    <link rel="stylesheet" href="css/bot-panel.css">
</head>
<body>
    <div class="container">
        <div class="top-panel">
            <div class="panel-left">
                <button id="toggle-sidebar" class="btn">
                    ☰ Конструктор диалогов
                </button>
            </div>
            <div class="panel-right">
                <button id="view-logs-btn" class="btn" title="Просмотр логов чатов">
                    <i class="fas fa-comments"></i> Логи чатов
                </button>
                
                <div class="bot-info" style="display: <?php echo !empty($botToken) ? 'flex' : 'none'; ?>">
                    <span class="bot-name">@<?php echo htmlspecialchars($botUsername ?: 'настройте_бота'); ?></span>
                    <span class="bot-status-indicator <?php echo $botRunning ? 'running' : 'stopped'; ?>"></span>
                    <span id="bot-status-text" class="bot-status-text">
                        <?php echo $botRunning ? 'работает' : 'остановлен'; ?>
                    </span>
                </div>
                
                <button id="bot-action-btn" class="btn-bot <?php echo $botRunning ? 'btn-stop' : 'btn-start'; ?>" 
                    style="display: <?php echo !empty($botToken) ? 'flex' : 'none'; ?>"
                    <?php echo empty($botToken) ? 'disabled' : ''; ?>>
                    <?php if ($botRunning): ?>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <rect x="6" y="6" width="12" height="12" rx="1"/>
                        </svg>
                        Остановить бота
                    <?php else: ?>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M8 5v14l11-7z"/>
                        </svg>
                        Запустить бота
                    <?php endif; ?>
                </button>
                
                <button id="token-settings-btn" class="btn-bot btn-settings">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M19.43 12.98c.04-.32.07-.64.07-.98s-.03-.66-.07-.98l2.11-1.65c.19-.15.24-.42.12-.64l-2-3.46c-.12-.22-.39-.3-.61-.22l-2.49 1c-.52-.4-1.08-.73-1.69-.98l-.38-2.65C14.46 2.18 14.25 2 14 2h-4c-.25 0-.46.18-.49.42l-.38 2.65c-.61.25-1.17.59-1.69.98l-2.49-1c-.23-.09-.49 0-.61.22l-2 3.46c-.13.22-.07.49.12.64l2.11 1.65c-.04.32-.07.65-.07.98s.03.66.07.98l-2.11 1.65c-.19.15-.24.42-.12.64l2 3.46c.12.22.39.3.61.22l2.49-1c.52.4 1.08.73 1.69.98l.38 2.65c.03.24.24.42.49.42h4c.25 0 .46-.18.49-.42l.38 2.65c.61-.25 1.17-.59 1.69-.98l2.49 1c.23.09.49 0 .61-.22l2-3.46c.12-.22.07-.49-.12-.64l-2.11-1.65zM12 15.5c-1.93 0-3.5-1.57-3.5-3.5s1.57-3.5 3.5-3.5 3.5 1.57 3.5 3.5-1.57 3.5-3.5 3.5z"/>
                    </svg>
                    <?php echo empty($botToken) ? 'Настроить бота' : 'Изменить токен'; ?>
                </button>
                
                <button id="clear-scheme" class="btn btn-danger">
                    🗑️ Очистить схему
                </button>
            </div>
        </div>

        <div class="main-area">
            <div class="sidebar" id="sidebar">
                <div class="sidebar-header">
                    <h3>Добавить блок диалога</h3>
                    <button class="close-sidebar" id="close-sidebar">×</button>
                </div>
                
                <div class="block-types">
                    <?php
                    $blockTypes = [
                        'start' => 'Начало',
                        'message' => 'Сообщение',
                        'question' => 'Вопрос',
                        'input' => 'Ввод',
                        'condition' => 'Условие',
                        'end' => 'Конец'
                    ];
                    
                    foreach ($blockTypes as $type => $name): 
                        $exists = array_filter($schemeData['blocks'], function($block) use ($type) {
                            return $block['type'] === $type;
                        });
                    ?>
                    <div class="block-type <?php echo (($type === 'start' || $type === 'end') && !empty($exists)) ? 'disabled' : ''; ?>" 
                         data-type="<?php echo $type; ?>">
                        <div class="block-preview <?php echo $type; ?>"></div>
                        <span><?php echo $name; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="workspace" id="workspace">
                <div class="workspace-inner">
                    <?php if (empty($schemeData['blocks'])): ?>
                        <div class="empty-workspace">
                            <h3>Добро пожаловать в конструктор диалогов!</h3>
                            <p>1. Добавьте блок "Начало" из бокового меню</p>
                            <p>2. Дважды кликните на блок, чтобы настроить сообщение</p>
                            <p>3. Создайте связи между блоками для диалога</p>
                            <p>4. Настройте Telegram бота в правом верхнем углу</p>
                            <p>5. Используйте кнопку "Логи чатов" для просмотра истории диалогов</p>
                        </div>
                    <?php endif; ?>
                    
                    <svg class="temp-connection-layer" id="temp-connection-layer" style="display: none;">
                        <line class="temp-connection" id="temp-connection"></line>
                    </svg>
                    
                    <div class="blocks-container" id="blocks-container"></div>
                    <svg class="connections" id="connections"></svg>
                </div>
            </div>
        </div>
    </div>

    <div id="dialog-editor" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Редактирование блока</h3>
                <button class="close-modal">×</button>
            </div>
            <div class="modal-body">
                <div id="editor-content"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" id="save-block-data">Сохранить</button>
                <button class="btn" id="cancel-edit">Отмена</button>
            </div>
        </div>
    </div>

    <div id="token-modal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Настройка Telegram бота</h3>
                <button class="close-modal">×</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="bot-token-input">Токен бота:</label>
                    <input type="text" id="bot-token-input" 
                           placeholder="1234567890:ABCdefGHIjklMNOpqrsTUVwxyz" 
                           value="<?php echo htmlspecialchars($botToken); ?>">
                    <small>Получите у @BotFather в Telegram</small>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" id="save-token-btn">Сохранить токен</button>
                <button class="btn" id="test-token-btn">Проверить токен</button>
                <button class="btn" id="cancel-token-btn">Отмена</button>
            </div>
        </div>
    </div>
    
    <?php require_once 'includes/footer.php'; ?>
    
    <script src="js/init-renderer.js"></script>
    <script src="js/script.js"></script>
    <script src="js/dialog-editor.js"></script>
    <script src="js/bot-simple.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const cancelTokenBtn = document.getElementById('cancel-token-btn');
        if (cancelTokenBtn) {
            cancelTokenBtn.onclick = function() {
                document.getElementById('token-modal').style.display = 'none';
            };
        }
        
        document.getElementById('view-logs-btn')?.addEventListener('click', function() {
            window.location.href = 'logs.php';
        });
        
        const botToken = '<?php echo $botToken; ?>';
        const botInfoPanel = document.querySelector('.bot-info');
        const botActionBtn = document.getElementById('bot-action-btn');
        
        if (!botToken.trim()) {
            setTimeout(() => {
                const notification = document.createElement('div');
                notification.className = 'notification notification-info';
                notification.innerHTML = `
                    <strong>🤖 Настройте Telegram бота</strong><br>
                    Для начала работы добавьте токен бота через кнопку "Настроить бота"
                    <button onclick="this.parentElement.remove()" style="margin-left: 10px; background: none; border: none; color: white; cursor: pointer;">×</button>
                `;
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 15px 20px;
                    border-radius: 8px;
                    color: white;
                    background: #3b82f6;
                    z-index: 9999;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                    animation: slideIn 0.3s ease-out;
                    max-width: 300px;
                `;
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.opacity = '0';
                    notification.style.transition = 'opacity 0.5s';
                    setTimeout(() => notification.remove(), 500);
                }, 10000);
            }, 1500);
        }
        
        if (!localStorage.getItem('logs_feature_shown')) {
            setTimeout(() => {
                const notification = document.createElement('div');
                notification.className = 'notification notification-info';
                notification.innerHTML = `
                    <strong>✨ Новая функция!</strong> Теперь доступны логи чатов и управление схемами.
                    <button onclick="this.parentElement.remove()" style="margin-left: 10px; background: none; border: none; color: white; cursor: pointer;">×</button>
                `;
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 12px 20px;
                    border-radius: 8px;
                    color: white;
                    background: #3b82f6;
                    z-index: 9999;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                    animation: slideIn 0.3s ease-out;
                `;
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.opacity = '0';
                    notification.style.transition = 'opacity 0.5s';
                    setTimeout(() => notification.remove(), 500);
                }, 5000);
                
                localStorage.setItem('logs_feature_shown', 'true');
            }, 1000);
        }
    });
    </script>
</body>
</html>