<?php
require_once 'includes/functions.php';

$logsDir = __DIR__ . '/logs';
if (!file_exists($logsDir)) {
    mkdir($logsDir, 0777, true);
}

$logFiles = [];
if (file_exists($logsDir) && is_dir($logsDir)) {
    $files = scandir($logsDir);
    foreach ($files as $file) {
        if ($file != '.' && $file != '..' && pathinfo($file, PATHINFO_EXTENSION) == 'json') {
            $logFiles[] = $file;
        }
    }
    rsort($logFiles);
}

$action = $_GET['action'] ?? 'list';
$filename = $_GET['file'] ?? '';

function safeFileName($name) {
    return preg_replace('/[^a-zA-Z0-9._-]/', '', $name);
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Логи чатов - Конструктор диалогов</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        h1 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .back-link {
            display: inline-block;
            padding: 8px 16px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-bottom: 20px;
            transition: background 0.3s;
        }
        
        .back-link:hover {
            background: #2980b9;
        }
        
        .message-success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 4px;
            border: 1px solid #c3e6cb;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .message-success button {
            background: none;
            border: none;
            color: #155724;
            cursor: pointer;
            font-size: 18px;
        }
        
        .logs-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .tabs {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        
        .tab {
            padding: 15px 30px;
            cursor: pointer;
            border: none;
            background: none;
            font-size: 16px;
            transition: all 0.3s;
            position: relative;
        }
        
        .tab:hover {
            background: #e9ecef;
        }
        
        .tab.active {
            background: white;
            border-bottom: 3px solid #3498db;
            font-weight: 600;
        }
        
        .tab-content {
            padding: 20px;
            min-height: 300px;
        }
        
        .files-list {
            display: grid;
            gap: 10px;
        }
        
        .log-file {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 4px;
            border-left: 4px solid #3498db;
            transition: all 0.3s;
        }
        
        .log-file:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        
        .file-info {
            flex: 1;
        }
        
        .file-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .file-size {
            font-size: 14px;
            color: #6c757d;
        }
        
        .file-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-view {
            background: #3498db;
            color: white;
        }
        
        .btn-download {
            background: #2ecc71;
            color: white;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
            transform: translateY(-2px);
        }
        
        .log-content {
            background: #f8f9fa;
            border-radius: 4px;
            padding: 20px;
            max-height: 600px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.4;
        }
        
        .log-entry {
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .log-entry:last-child {
            border-bottom: none;
        }
        
        .log-time {
            color: #3498db;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .log-message {
            color: #2c3e50;
        }
        
        .log-message.user {
            color: #2ecc71;
            font-weight: 600;
        }
        
        .log-message.bot {
            color: #9b59b6;
        }
        
        .user-info {
            background: #e3f2fd;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            border-left: 4px solid #3498db;
        }
        
        .user-info h4 {
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .user-info p {
            color: #546e7a;
            font-size: 14px;
            margin: 2px 0;
        }
        
        .no-logs {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        
        .no-logs i {
            font-size: 48px;
            color: #bdc3c7;
            margin-bottom: 20px;
        }
        
        .actions-bar {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            padding: 15px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .search-box {
            flex: 1;
            max-width: 300px;
        }
        
        .search-box input {
            width: 100%;
            padding: 10px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .stats {
            display: flex;
            gap: 20px;
            font-size: 14px;
            color: #6c757d;
        }
        
        .stat-item {
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 600;
            color: #3498db;
        }
        
        .stat-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .tab {
                padding: 10px 15px;
                font-size: 14px;
            }
            
            .file-actions {
                flex-direction: column;
                gap: 5px;
            }
            
            .btn {
                padding: 6px 12px;
                font-size: 12px;
            }
            
            .actions-bar {
                flex-direction: column;
                gap: 10px;
            }
            
            .search-box {
                max-width: 100%;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div style="background: #f8f9fa; padding: 15px; border-bottom: 1px solid #ddd; position: sticky; top: 0; z-index: 1000;">
        <div class="container" style="display: flex; justify-content: flex-start; align-items: center;">
            <div>
                <a href="index.php" class="back-link" style="display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-arrow-left"></i> Вернуться в конструктор
                </a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($_GET['message'])): ?>
        <div class="message-success">
            <div>
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['message']); ?>
            </div>
            <button onclick="this.parentElement.style.display='none'">
                ×
            </button>
        </div>
        <?php endif; ?>
        
        <header>
            <h1><i class="fas fa-comments"></i> Логи чатов Telegram бота</h1>
            <p>Просмотр, поиск и управление истории диалогов</p>
        </header>
        
        <div class="actions-bar">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Поиск по логам..." onkeyup="searchLogs()">
            </div>
            
            <div class="stats">
                <div class="stat-item">
                    <span class="stat-value"><?php echo count($logFiles); ?></span>
                    <span class="stat-label">Файлов логов</span>
                </div>
                <div class="stat-item">
                    <span class="stat-value">
                        <?php
                        $totalSize = 0;
                        foreach ($logFiles as $file) {
                            $totalSize += filesize($logsDir . '/' . $file);
                        }
                        echo round($totalSize / 1024, 2);
                        ?>
                    </span>
                    <span class="stat-label">KB всего</span>
                </div>
            </div>
        </div>
        
        <div class="logs-container">
            <div class="tabs">
                <button class="tab active" onclick="showTab('list')">Список логов</button>
                <button class="tab" onclick="showTab('view')">Просмотр лога</button>
                <button class="tab" onclick="showTab('upload')">Управление схемами</button>
            </div>
            
            <div class="tab-content" id="list-tab">
                <?php if (empty($logFiles)): ?>
                    <div class="no-logs">
                        <i class="fas fa-inbox"></i>
                        <h3>Логов пока нет</h3>
                        <p>Когда пользователи начнут общаться с ботом, здесь появятся логи чатов.</p>
                    </div>
                <?php else: ?>
                    <div class="files-list" id="filesList">
                        <?php foreach ($logFiles as $file): 
                            $filePath = $logsDir . '/' . $file;
                            $fileInfo = json_decode(file_get_contents($filePath), true);
                            $userInfo = $fileInfo['user_info'] ?? [];
                            $size = filesize($filePath);
                            $date = date('d.m.Y H:i', filemtime($filePath));
                        ?>
                        <div class="log-file" data-file="<?php echo htmlspecialchars($file); ?>">
                            <div class="file-info">
                                <div class="file-name">
                                    <i class="fas fa-file-alt"></i> 
                                    <?php echo htmlspecialchars($userInfo['username'] ?? 'Без имени'); ?> - <?php echo $date; ?>
                                </div>
                                <div class="file-size">
                                    <?php echo count($fileInfo['messages'] ?? []); ?> сообщений • 
                                    <?php echo round($size / 1024, 2); ?> KB • 
                                    <?php echo $file; ?>
                                </div>
                            </div>
                            <div class="file-actions">
                                <button class="btn btn-view" onclick="viewLog('<?php echo $file; ?>')">
                                    <i class="fas fa-eye"></i> Просмотр
                                </button>
                                <a href="download_log.php?file=<?php echo urlencode($file); ?>" class="btn btn-download">
                                    <i class="fas fa-download"></i> Скачать
                                </a>
                                <button class="btn btn-delete" onclick="deleteLog('<?php echo $file; ?>')">
                                    <i class="fas fa-trash"></i> Удалить
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="tab-content" id="view-tab" style="display: none;">
                <div id="logViewer">
                    <div class="no-logs">
                        <i class="fas fa-search"></i>
                        <h3>Выберите файл лога для просмотра</h3>
                        <p>Нажмите на кнопку "Просмотр" в списке файлов</p>
                    </div>
                </div>
            </div>
            
            <div class="tab-content" id="upload-tab" style="display: none;">
                <div class="user-info" style="margin-bottom: 30px;">
                    <h4><i class="fas fa-download"></i> Загрузка схемы</h4>
                    <p>Загрузите JSON файл со схемой диалогов из сохраненного ранее файла</p>
                </div>
                
                <form action="upload_scheme.php" method="post" enctype="multipart/form-data" style="margin-bottom: 30px;">
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 4px;">
                        <div style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">Выберите файл схемы:</label>
                            <input type="file" name="scheme_file" accept=".json" required style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; width: 100%;">
                        </div>
                        <div style="margin-bottom: 15px;">
                            <label>
                                <input type="checkbox" name="backup_current" checked>
                                Создать резервную копию текущей схемы
                            </label>
                        </div>
                        <button type="submit" class="btn" style="background: #2ecc71; color: white; width: 100%;">
                            <i class="fas fa-upload"></i> Загрузить схему
                        </button>
                    </div>
                </form>
                
                <div class="user-info">
                    <h4><i class="fas fa-code"></i> Экспорт текущей схемы</h4>
                    <p>Скачайте текущую схему диалогов в формате JSON</p>
                </div>
                
                <div style="background: #f8f9fa; padding: 20px; border-radius: 4px; text-align: center;">
                    <a href="download_scheme.php" class="btn" style="background: #3498db; color: white; width: 200px;">
                        <i class="fas fa-download"></i> Скачать схему
                    </a>
                    <p style="margin-top: 10px; color: #6c757d; font-size: 14px;">
                        Файл будет сохранен как <strong>scheme_export_<?php echo date('Y-m-d'); ?>.json</strong>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.style.display = 'none';
            });
            
            document.getElementById(tabName + '-tab').style.display = 'block';
            
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
        }
        
        function viewLog(filename) {
            fetch('get_log.php?file=' + encodeURIComponent(filename))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const log = data.log;
                        let html = '<div class="user-info">';
                        html += '<h4><i class="fas fa-user"></i> Информация о пользователе</h4>';
                        html += '<p><strong>Username:</strong> @' + (log.user_info.username || 'не указан') + '</p>';
                        html += '<p><strong>Имя:</strong> ' + (log.user_info.first_name || 'не указан') + '</p>';
                        html += '<p><strong>Фамилия:</strong> ' + (log.user_info.last_name || 'не указан') + '</p>';
                        html += '<p><strong>ID чата:</strong> ' + log.user_info.chat_id + '</p>';
                        html += '<p><strong>Дата диалога:</strong> ' + log.user_info.start_time + '</p>';
                        
                        // ============ НОВЫЙ БЛОК: ОТОБРАЖЕНИЕ ПЕРЕМЕННЫХ ============
                        if (log.user_info.variables && Object.keys(log.user_info.variables).length > 0) {
                            html += '<div style="margin-top: 15px; padding: 12px; background: #e8f4f8; border-left: 4px solid #3498db; border-radius: 4px;">';
                            html += '<h5 style="margin: 0 0 10px 0; color: #2c3e50; display: flex; align-items: center; gap: 8px;">';
                            html += '<i class="fas fa-code-branch"></i> Переменные пользователя (на момент завершения):</h5>';
                            html += '<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px;">';
                            
                            for (const [key, value] of Object.entries(log.user_info.variables)) {
                                html += `<div style="background: white; padding: 8px 12px; border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center;">`;
                                html += `<span style="font-weight: 600; color: #3498db;">${key}:</span>`;
                                html += `<span style="font-family: monospace; background: #f0f0f0; padding: 2px 8px; border-radius: 12px; color: #2c3e50;">${value}</span>`;
                                html += `</div>`;
                            }
                            
                            html += '</div></div>';
                        } else {
                            html += '<div style="margin-top: 15px; padding: 12px; background: #f8f9fa; border-left: 4px solid #95a5a6; border-radius: 4px; color: #7f8c8d;">';
                            html += '<i class="fas fa-info-circle"></i> Переменные не использовались в этом диалоге';
                            html += '</div>';
                        }
                        // ============ КОНЕЦ НОВОГО БЛОКА ============
                        
                        html += '</div>';
                        
                        html += '<h4 style="margin: 20px 0 10px 0;"><i class="fas fa-comments"></i> История сообщений</h4>';
                        html += '<div class="log-content">';
                        
                        if (log.messages && log.messages.length > 0) {
                            log.messages.forEach(msg => {
                                html += '<div class="log-entry">';
                                html += '<div class="log-time">' + msg.time + '</div>';
                                html += '<div class="log-message ' + msg.type + '">';
                                if (msg.type === 'user') {
                                    html += '<i class="fas fa-user-circle"></i> <strong>Пользователь:</strong> ' + msg.text;
                                } else {
                                    html += '<i class="fas fa-robot"></i> <strong>Бот:</strong> ' + msg.text;
                                }
                                html += '</div>';
                                html += '</div>';
                            });
                        } else {
                            html += '<p style="text-align: center; color: #6c757d;">Нет сообщений в логе</p>';
                        }
                        
                        html += '</div>';
                        
                        document.getElementById('logViewer').innerHTML = html;
                        showTab('view');
                        document.getElementById('view-tab').style.display = 'block';
                    }
                })
                .catch(error => console.error('Ошибка загрузки лога:', error));
        }
        
        function deleteLog(filename) {
            if (confirm('Вы уверены, что хотите удалить этот лог?\n' + filename)) {
                fetch('delete_log.php?file=' + encodeURIComponent(filename))
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Ошибка удаления: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Ошибка при удалении лога');
                    });
            }
        }
        
        function searchLogs() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const logFiles = document.querySelectorAll('.log-file');
            
            logFiles.forEach(file => {
                const fileName = file.querySelector('.file-name').textContent.toLowerCase();
                const fileInfo = file.querySelector('.file-size').textContent.toLowerCase();
                
                if (fileName.includes(searchTerm) || fileInfo.includes(searchTerm)) {
                    file.style.display = 'flex';
                } else {
                    file.style.display = 'none';
                }
            });
        }
        
        setInterval(() => {
            if (window.location.href.includes('logs.php') && document.querySelector('.tab.active').textContent.includes('Список')) {
                fetch(window.location.href)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const newList = doc.querySelector('#filesList');
                        if (newList) {
                            document.querySelector('#filesList').innerHTML = newList.innerHTML;
                        }
                    })
                    .catch(err => console.log('Ошибка обновления:', err));
            }
        }, 30000);
        
        document.addEventListener('click', function(e) {
            if (e.target.closest('a') && e.target.closest('a').href.includes('index.php')) {
                e.preventDefault();
                window.location.href = e.target.closest('a').href;
            }
        });
        
        if (window.history.length <= 1) {
            document.querySelector('.back-link').style.display = 'none';
        }
    </script>
</body>
</html>