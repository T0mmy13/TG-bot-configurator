/**
 * Управление Telegram ботом (оптимизированная версия)
 */
const BotManager = {
    // Отправка запроса к API
    async sendRequest(action, data = {}) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('ajax', '1');
        
        for (const key in data) {
            formData.append(key, data[key]);
        }
        
        try {
            const response = await fetch('api.php', {
                method: 'POST',
                body: formData
            });
            return await response.json();
        } catch (error) {
            console.error('Ошибка:', error);
            return { success: false, message: 'Ошибка сети' };
        }
    },
    
    // Показ уведомлений
    showNotification(message, type = 'info') {
        // Удаляем старые уведомления
        const old = document.querySelectorAll('.notification');
        old.forEach(n => n.remove());
        
        // Создаем новое уведомление
        const div = document.createElement('div');
        div.className = `notification notification-${type}`;
        div.textContent = message;
        div.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 8px;
            color: white;
            background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
            z-index: 9999;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            animation: slideIn 0.3s ease-out;
        `;
        
        document.body.appendChild(div);
        
        // Автоудаление через 4 секунды
        setTimeout(() => {
            div.style.opacity = '0';
            div.style.transition = 'opacity 0.5s';
            setTimeout(() => div.remove(), 500);
        }, 4000);
    },
    
    // Инициализация
    async init() {
        console.log('BotManager инициализирован');
        
        // Инициализация модального окна токена
        this.initTokenModal();
        
        // Привязка событий кнопок
        this.bindEvents();
        
        // Проверка статуса при загрузке
        await this.checkBotStatus();
        
        // Периодическая проверка статуса
        setInterval(() => this.checkBotStatus(), 10000);
    },
    
    // Инициализация модального окна токена
    initTokenModal() {
        const tokenModal = document.getElementById('token-modal');
        if (tokenModal) {
            tokenModal.addEventListener('click', (e) => {
                if (e.target === tokenModal) {
                    this.closeTokenModal();
                }
            });
            
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && tokenModal.style.display !== 'none') {
                    this.closeTokenModal();
                }
            });
        }
    },
    
    // Привязка событий
    bindEvents() {
        // Кнопка запуска/остановки бота
        const botBtn = document.getElementById('bot-action-btn');
        if (botBtn) {
            botBtn.addEventListener('click', () => {
                if (botBtn.classList.contains('btn-stop')) {
                    this.stopBot();
                } else {
                    this.startBot();
                }
            });
        }
        
        // Кнопка настроек токена
        document.getElementById('token-settings-btn')?.addEventListener('click', () => 
            this.openTokenModal()
        );
        
        // Кнопки в модальном окне
        document.getElementById('save-token-btn')?.addEventListener('click', () => 
            this.saveToken()
        );
        
        document.getElementById('test-token-btn')?.addEventListener('click', () => 
            this.testToken()
        );
        
        // Закрытие модальных окон
        document.querySelectorAll('.close-modal').forEach(btn => {
            btn.addEventListener('click', () => {
                this.closeTokenModal();
                document.getElementById('dialog-editor').style.display = 'none';
            });
        });
        
        // Кнопка отмены в модальном окне токена
        document.getElementById('cancel-token-btn')?.addEventListener('click', () => 
            this.closeTokenModal()
        );
    },
    
    // Открыть модальное окно настройки токена
    openTokenModal() {
        const modal = document.getElementById('token-modal');
        if (modal) {
            modal.style.display = 'flex';
            const input = document.getElementById('bot-token-input');
            if (input) {
                input.focus();
                input.select();
            }
        }
    },
    
    // Закрыть модальное окно настройки токена
    closeTokenModal() {
        const modal = document.getElementById('token-modal');
        if (modal) {
            modal.style.display = 'none';
        }
    },
    
    // Проверка статуса бота
    async checkBotStatus() {
        try {
            const result = await this.sendRequest('get_bot_status');
            if (result.success) {
                this.updateBotUI(result.running, result.has_token);
                this.updateBotInfo(result.bot_username);
            }
        } catch (error) {
            console.error('Ошибка проверки статуса:', error);
        }
    },
    
    // Обновление информации о боте в верхней панели
    updateBotInfo(botUsername) {
        const botNameElements = document.querySelectorAll('.bot-name');
        if (botNameElements.length > 0) {
            const displayName = botUsername ? `@${botUsername}` : 'настройте_бота';
            botNameElements.forEach(el => {
                el.textContent = displayName;
            });
        }
    },
    
    // Обновление интерфейса статуса бота
    updateBotUI(isRunning, hasToken = true) {
        const botBtn = document.getElementById('bot-action-btn');
        const statusIndicator = document.querySelector('.bot-status-indicator');
        const statusText = document.querySelector('.bot-status-text');
        const botInfoPanel = document.querySelector('.bot-info');
        
        if (botBtn && statusIndicator && statusText) {
            // Управляем видимостью элементов в зависимости от наличия токена
            if (botInfoPanel) {
                botInfoPanel.style.display = hasToken ? 'flex' : 'none';
            }
            botBtn.style.display = hasToken ? 'flex' : 'none';
            
            if (isRunning) {
                statusIndicator.className = 'bot-status-indicator running';
                statusText.textContent = 'работает';
                
                botBtn.className = 'btn-bot btn-stop';
                botBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="6" width="12" height="12" rx="1"/></svg> Остановить бота';
                botBtn.disabled = false;
            } else {
                statusIndicator.className = 'bot-status-indicator stopped';
                statusText.textContent = 'остановлен';
                
                botBtn.className = 'btn-bot btn-start';
                botBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg> Запустить бота';
                botBtn.disabled = !hasToken;
            }
        }
    },
    
    // Сохранение токена
    async saveToken() {
        const tokenInput = document.getElementById('bot-token-input');
        const token = tokenInput?.value.trim();
        
        if (!token) {
            this.showNotification('Введите токен бота', 'error');
            return;
        }
        
        this.showNotification('Сохранение токена...', 'info');
        const result = await this.sendRequest('save_bot_token', { token });
        
        if (result.success) {
            this.showNotification('✅ Токен сохранен', 'success');
            // После сохранения проверяем токен
            setTimeout(() => this.testToken(), 1000);
        } else {
            this.showNotification('❌ ' + result.message, 'error');
        }
    },
    
    // Проверка токена
    async testToken() {
        const tokenInput = document.getElementById('bot-token-input');
        const token = tokenInput?.value.trim();
        
        if (!token) {
            this.showNotification('Введите токен бота', 'error');
            return;
        }
        
        this.showNotification('Проверка токена...', 'info');
        const result = await this.sendRequest('test_bot_token', { token });
        
        if (result.success) {
            this.showNotification(`✅ Токен рабочий! Бот: @${result.bot_username}`, 'success');
            // Обновляем информацию о боте
            this.updateBotInfo(result.bot_username);
            this.closeTokenModal();
            // Принудительно обновляем UI чтобы показать панель
            this.updateBotUI(false, true);
            setTimeout(() => this.checkBotStatus(), 2000);
        } else {
            this.showNotification('❌ ' + result.message, 'error');
            // Если токен не рабочий, скрываем панель
            this.updateBotUI(false, false);
        }
    },
    
    // Запуск бота
    async startBot() {
        const botBtn = document.getElementById('bot-action-btn');
        const statusText = document.querySelector('.bot-status-text');
        
        if (botBtn) botBtn.disabled = true;
        if (statusText) statusText.textContent = 'запускается...';
        
        this.showNotification('Запускаю бота...', 'info');
        const result = await this.sendRequest('start_bot');
        
        this.showNotification(result.message || 'Бот запущен', result.success ? 'success' : 'error');
        
        if (result.success) {
            setTimeout(() => this.checkBotStatus(), 2000);
        } else {
            if (botBtn) botBtn.disabled = false;
            if (statusText) statusText.textContent = 'остановлен';
        }
    },
    
    // Остановка бота
    async stopBot() {
        const botBtn = document.getElementById('bot-action-btn');
        const statusText = document.querySelector('.bot-status-text');
        
        if (botBtn) botBtn.disabled = true;
        if (statusText) statusText.textContent = 'останавливается...';
        
        this.showNotification('Останавливаю бота...', 'info');
        const result = await this.sendRequest('stop_bot');
        
        this.showNotification(result.message || 'Бот остановлен', result.success ? 'success' : 'error');
        
        if (result.success) {
            setTimeout(() => this.checkBotStatus(), 1000);
        } else {
            if (botBtn) botBtn.disabled = false;
            if (statusText) statusText.textContent = 'работает';
        }
    }
};

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', () => BotManager.init());