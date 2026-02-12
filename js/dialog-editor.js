async function sendRequest(action, data = {}) {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('ajax', '1');
    
    for (const key in data) {
        if (typeof data[key] === 'object') {
            formData.append(key, JSON.stringify(data[key]));
        } else {
            formData.append(key, data[key]);
        }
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
}

function hasCircularConnectionInBlocks(fromId, toId, blocks, connections) {
    const visited = new Set();
    const queue = [toId];
    
    while (queue.length > 0) {
        const current = queue.shift();
        if (current === fromId) return true;
        if (visited.has(current)) continue;
        visited.add(current);
        const connArray = Array.isArray(connections) ? connections : Object.values(connections);
        connArray.forEach(conn => {
            if (conn.from === current) queue.push(conn.to);
        });
    }
    return false;
}

const DialogEditor = {
    currentBlockId: null,
    currentBlockType: null,
    
    init() {
        this.bindEvents();
        console.log('DialogEditor initialized');
    },
    
    bindEvents() {
        document.getElementById('save-block-data')?.addEventListener('click', () => this.saveBlockData());
        document.getElementById('cancel-edit')?.addEventListener('click', () => this.closeEditor());
        document.querySelector('.close-modal')?.addEventListener('click', () => this.closeEditor());
        
        document.getElementById('dialog-editor')?.addEventListener('click', (e) => {
            if (e.target === e.currentTarget) this.closeEditor();
        });
        
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && document.getElementById('dialog-editor').style.display !== 'none') {
                this.closeEditor();
            }
        });
    },
    
    openEditor(blockId) {
        if (!window.blocks) return;
        const block = window.blocks.find(b => b.id === blockId);
        if (!block) return;
        
        this.currentBlockId = blockId;
        this.currentBlockType = block.type;
        
        const editor = document.getElementById('dialog-editor');
        const content = document.getElementById('editor-content');
        if (!editor || !content) return;
        
        content.innerHTML = this.getEditorTemplate(block.type);
        this.loadBlockData(block);
        this.setupDynamicElements();
        
        editor.style.display = 'flex';
        
        const firstInput = content.querySelector('input, textarea, select');
        if (firstInput) firstInput.focus();
    },
    
    getEditorTemplate(type) {
        const templates = {
            'start': () => `
                <div class="editor-header">
                    <span class="editor-type-badge start">Начало диалога</span>
                </div>
                <div class="block-editor-form">
                    <div class="form-group">
                        <label for="block-display-name">Название блока:</label>
                        <input type="text" id="block-display-name" placeholder="Начало">
                    </div>
                    <div class="form-group">
                        <label for="start-message">Приветственное сообщение:</label>
                        <textarea id="start-message" placeholder="Привет! Чем могу помочь?" rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="start-delay">Задержка отправки (секунды):</label>
                        <input type="number" id="start-delay" min="0" max="10" step="0.5" value="0">
                    </div>
                    <div class="form-group">
                        <label for="start-behavior">Поведение сообщения:</label>
                        <select id="start-behavior">
                            <option value="keep" selected>Оставить в чате</option>
                            <option value="replace">Заменить следующим</option>
                            <option value="delete">Удалить сообщение</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="start-next">Следующий блок (необязательно):</label>
                        <select id="start-next">
                            <option value="">— Не выбран —</option>
                        </select>
                        <div class="form-hint">Можно оставить пустым, чтобы добавить связь позже</div>
                    </div>
                    ${this.getActionsEditorTemplate()}
                </div>
            `,
            'message': () => `
                <div class="editor-header">
                    <span class="editor-type-badge message">Сообщение бота</span>
                </div>
                <div class="block-editor-form">
                    <div class="form-group">
                        <label for="block-display-name">Название блока:</label>
                        <input type="text" id="block-display-name" placeholder="Сообщение">
                    </div>
                    <div class="form-group">
                        <label for="message-text">Текст сообщения:</label>
                        <textarea id="message-text" placeholder="Введите текст сообщения..." rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="message-delay">Задержка отправки (секунды):</label>
                        <input type="number" id="message-delay" min="0" max="10" step="0.5" value="0">
                    </div>
                    <div class="form-group">
                        <label for="message-behavior">Поведение сообщения:</label>
                        <select id="message-behavior">
                            <option value="keep" selected>Оставить в чате</option>
                            <option value="replace">Заменить следующим</option>
                            <option value="delete">Удалить сообщение</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="message-next">Следующий блок (необязательно):</label>
                        <select id="message-next">
                            <option value="">— Не выбран —</option>
                        </select>
                        <div class="form-hint">Можно оставить пустым, чтобы добавить связь позже</div>
                    </div>
                    ${this.getActionsEditorTemplate()}
                </div>
            `,
            'question': () => `
                <div class="editor-header">
                    <span class="editor-type-badge question">Вопрос бота</span>
                </div>
                <div class="block-editor-form">
                    <div class="form-group">
                        <label for="block-display-name">Название блока:</label>
                        <input type="text" id="block-display-name" placeholder="Вопрос">
                    </div>
                    <div class="form-group">
                        <label for="question-text">Текст вопроса:</label>
                        <textarea id="question-text" placeholder="Введите вопрос..." rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="question-delay">Задержка отправки (секунды):</label>
                        <input type="number" id="question-delay" min="0" max="10" step="0.5" value="0">
                    </div>
                    <div class="form-group">
                        <label for="question-behavior">Поведение сообщения:</label>
                        <select id="question-behavior">
                            <option value="keep" selected>Оставить в чате</option>
                            <option value="replace">Заменить следующим</option>
                            <option value="delete">Удалить сообщение</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Варианты ответа (макс. 8):</label>
                        <div class="options-list" id="options-list"></div>
                        <button type="button" class="btn btn-small add-option-btn" onclick="DialogEditor.addOption()">+ Добавить вариант</button>
                        <div class="form-hint">Каждый вариант должен вести к блоку</div>
                    </div>
                    ${this.getActionsEditorTemplate()}
                </div>
            `,
            'input': () => `
                <div class="editor-header">
                    <span class="editor-type-badge input">Ожидание ответа</span>
                </div>
                <div class="block-editor-form">
                    <div class="form-group">
                        <label for="block-display-name">Название блока:</label>
                        <input type="text" id="block-display-name" placeholder="Ожидание ответа">
                    </div>
                    <div class="form-group">
                        <label for="input-message">Сообщение перед вводом:</label>
                        <textarea id="input-message" placeholder="Пожалуйста, введите ваш ответ..." rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="input-delay">Задержка отправки (секунды):</label>
                        <input type="number" id="input-delay" min="0" max="10" step="0.5" value="0">
                    </div>
                    <div class="form-group">
                        <label for="input-behavior">Поведение сообщения:</label>
                        <select id="input-behavior">
                            <option value="keep" selected>Оставить в чате</option>
                            <option value="replace">Заменить следующим</option>
                            <option value="delete">Удалить сообщение</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="input-next">Следующий блок после ответа (необязательно):</label>
                        <select id="input-next">
                            <option value="">— Не выбран —</option>
                        </select>
                        <div class="form-hint">Можно оставить пустым, чтобы добавить связь позже</div>
                    </div>
                    ${this.getActionsEditorTemplate()}
                </div>
            `,
            'condition': () => `
                <div class="editor-header">
                    <span class="editor-type-badge condition">Условие</span>
                </div>
                <div class="block-editor-form">
                    <div class="form-group">
                        <label for="block-display-name">Название блока:</label>
                        <input type="text" id="block-display-name" placeholder="Условие">
                    </div>
                    <div class="condition-form">
                        <div class="form-group">
                            <label for="condition-variable">Переменная:</label>
                            <input type="text" id="condition-variable" placeholder="score">
                        </div>
                        <div class="form-group">
                            <label for="condition-operator">Оператор:</label>
                            <select id="condition-operator">
                                <option value="==">= равно</option>
                                <option value="!=">≠ не равно</option>
                                <option value=">">> больше</option>
                                <option value=">=">≥ больше или равно</option>
                                <option value="<">< меньше</option>
                                <option value="<=">≤ меньше или равно</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="condition-value">Значение:</label>
                            <input type="text" id="condition-value" placeholder="10">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="condition-if-true">Если ИСТИНА → блок:</label>
                        <select id="condition-if-true">
                            <option value="">— Не выбран —</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="condition-if-false">Если ЛОЖЬ → блок:</label>
                        <select id="condition-if-false">
                            <option value="">— Не выбран —</option>
                        </select>
                    </div>
                    ${this.getActionsEditorTemplate()}
                </div>
            `,
            'end': () => `
                <div class="editor-header">
                    <span class="editor-type-badge end">Конец диалога</span>
                </div>
                <div class="block-editor-form">
                    <div class="form-group">
                        <label for="block-display-name">Название блока:</label>
                        <input type="text" id="block-display-name" placeholder="Конец">
                    </div>
                    <div class="form-group">
                        <label for="end-message">Финальное сообщение:</label>
                        <textarea id="end-message" placeholder="Спасибо за общение! До свидания!" rows="4"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="end-delay">Задержка отправки (секунды):</label>
                        <input type="number" id="end-delay" min="0" max="10" step="0.5" value="0">
                    </div>
                    <div class="form-group">
                        <label for="end-behavior">Поведение сообщения:</label>
                        <select id="end-behavior">
                            <option value="keep" selected>Оставить в чате</option>
                            <option value="replace">Заменить следующим</option>
                            <option value="delete">Удалить сообщение</option>
                        </select>
                    </div>
                    ${this.getActionsEditorTemplate()}
                </div>
            `
        };
        return templates[type] ? templates[type]() : `<p>Редактор для типа "${type}" не найден</p>`;
    },
    
    getActionsEditorTemplate() {
        return `
            <div class="form-group" style="margin-top: 20px; border-top: 1px solid #e8e8e8; padding-top: 20px;">
                <label>📊 Переменные и действия:</label>
                <div id="actions-list" class="actions-list" style="margin-bottom: 10px;"></div>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <select id="action-type-select" style="flex: 1; min-width: 200px;">
                        <option value="">— Выберите действие —</option>
                        <option value="set">📝 Установить значение</option>
                        <option value="inc">➕ Увеличить на</option>
                        <option value="dec">➖ Уменьшить на</option>
                        <option value="save_input">💾 Сохранить ответ</option>
                        <option value="add_input">🧮 Прибавить ответ (только число)</option>
                    </select>
                    <input type="text" id="action-var-name" placeholder="Имя переменной" style="flex: 1;">
                    <input type="text" id="action-value" placeholder="Значение (для +/–/=)" style="flex: 0.7;">
                    <button type="button" class="btn btn-small" onclick="DialogEditor.addAction()">➕ Добавить</button>
                </div>
                <div style="margin-top: 10px; color: #666; font-size: 13px; background: #f5f5f5; padding: 10px; border-radius: 4px;">
                    <strong>💡 Подсказка:</strong> В тексте сообщений используйте <code>{имя_переменной}</code> для подстановки значения.
                </div>
            </div>
        `;
    },
    
    addAction() {
        const typeSelect = document.getElementById('action-type-select');
        const varInput = document.getElementById('action-var-name');
        const valueInput = document.getElementById('action-value');
        
        const type = typeSelect.value;
        const varName = varInput.value.trim();
        
        if (!type) { alert('Выберите тип действия'); return; }
        if (!varName) { alert('Введите имя переменной'); return; }
        
        let value = valueInput.value.trim();
        if ((type === 'set' || type === 'inc' || type === 'dec') && value === '') {
            if (type === 'set') { alert('Введите значение'); return; }
            value = '1';
        }
        
        const list = document.getElementById('actions-list');
        const actionId = 'action-' + Date.now() + '-' + Math.random();
        
        let valueDisplay = '';
        if (type === 'set') valueDisplay = ` = ${value}`;
        else if (type === 'inc') valueDisplay = ` + ${value}`;
        else if (type === 'dec') valueDisplay = ` - ${value}`;
        else if (type === 'save_input') valueDisplay = ' = (ответ пользователя)';
        else if (type === 'add_input') valueDisplay = ' + (числовой ответ)';
        
        const typeNames = {
            'set': '📝 Установить',
            'inc': '➕ Увеличить',
            'dec': '➖ Уменьшить',
            'save_input': '💾 Сохранить ответ',
            'add_input': '🧮 Прибавить ответ'
        };
        
        const item = document.createElement('div');
        item.id = actionId;
        item.className = 'action-item';
        item.style.cssText = 'display: flex; justify-content: space-between; align-items: center; padding: 8px; background: #f0f7ff; border-radius: 4px; margin-bottom: 5px; border-left: 3px solid #1890ff;';
        item.innerHTML = `
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span style="font-weight: 600; color: #1890ff;">${typeNames[type] || type}</span>
                <span><strong>${varName}</strong>${valueDisplay}</span>
            </div>
            <div>
                <button type="button" class="remove-action-btn" style="background: #ff4d4f; color: white; border: none; border-radius: 4px; width: 24px; height: 24px; cursor: pointer; display: flex; align-items: center; justify-content: center;" onclick="DialogEditor.removeAction('${actionId}')">×</button>
            </div>
            <input type="hidden" name="action_data[]" value='${JSON.stringify({type, var: varName, value: value || null})}'>
        `;
        
        list.appendChild(item);
        
        typeSelect.value = '';
        varInput.value = '';
        valueInput.value = '';
    },
    
    removeAction(id) {
        const element = document.getElementById(id);
        if (element) element.remove();
    },
    
    loadBlockData(block) {
        const data = block.data || {};
        
        const displayNameInput = document.getElementById('block-display-name');
        if (displayNameInput) {
            displayNameInput.value = block.text || this.getDefaultBlockText(block.type);
        }
        
        const actionsList = document.getElementById('actions-list');
        if (actionsList) {
            actionsList.innerHTML = '';
            if (data.actions && Array.isArray(data.actions)) {
                data.actions.forEach(action => {
                    const actionId = 'action-' + Date.now() + '-' + Math.random();
                    let valueDisplay = '';
                    if (action.type === 'set') valueDisplay = ` = ${action.value}`;
                    else if (action.type === 'inc') valueDisplay = ` + ${action.value || 1}`;
                    else if (action.type === 'dec') valueDisplay = ` - ${action.value || 1}`;
                    else if (action.type === 'save_input') valueDisplay = ' = (ответ пользователя)';
                    else if (action.type === 'add_input') valueDisplay = ' + (числовой ответ)';
                    
                    const typeNames = {
                        'set': '📝 Установить',
                        'inc': '➕ Увеличить',
                        'dec': '➖ Уменьшить',
                        'save_input': '💾 Сохранить ответ',
                        'add_input': '🧮 Прибавить ответ'
                    };
                    
                    const item = document.createElement('div');
                    item.id = actionId;
                    item.className = 'action-item';
                    item.style.cssText = 'display: flex; justify-content: space-between; align-items: center; padding: 8px; background: #f0f7ff; border-radius: 4px; margin-bottom: 5px; border-left: 3px solid #1890ff;';
                    item.innerHTML = `
                        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <span style="font-weight: 600; color: #1890ff;">${typeNames[action.type] || action.type}</span>
                            <span><strong>${action.var}</strong>${valueDisplay}</span>
                        </div>
                        <div>
                            <button type="button" class="remove-action-btn" style="background: #ff4d4f; color: white; border: none; border-radius: 4px; width: 24px; height: 24px; cursor: pointer; display: flex; align-items: center; justify-content: center;" onclick="DialogEditor.removeAction('${actionId}')">×</button>
                        </div>
                        <input type="hidden" name="action_data[]" value='${JSON.stringify(action)}'>
                    `;
                    actionsList.appendChild(item);
                });
            }
        }
        
        switch(block.type) {
            case 'start':
                this.setFieldValue('start-message', data.message || 'Привет! Чем могу помочь?');
                this.setFieldValue('start-delay', data.delay || 0);
                this.setFieldValue('start-behavior', data.behavior || 'keep');
                if (data.next_block) {
                    setTimeout(() => { 
                        const s = document.getElementById('start-next'); 
                        if(s) s.value = data.next_block; 
                    }, 100);
                }
                break;
            case 'message':
                this.setFieldValue('message-text', data.message || '');
                this.setFieldValue('message-delay', data.delay || 0);
                this.setFieldValue('message-behavior', data.behavior || 'keep');
                if (data.next_block) {
                    setTimeout(() => { 
                        const s = document.getElementById('message-next'); 
                        if(s) s.value = data.next_block; 
                    }, 100);
                }
                break;
            case 'question':
                this.setFieldValue('question-text', data.question || '');
                this.setFieldValue('question-delay', data.delay || 0);
                this.setFieldValue('question-behavior', data.behavior || 'keep');
                const optionsList = document.getElementById('options-list');
                if (optionsList) {
                    optionsList.innerHTML = '';
                    if (data.options && data.options.length > 0) {
                        data.options.forEach(opt => this.addOption(opt.text, opt.next_block));
                    }
                }
                break;
            case 'input':
                this.setFieldValue('input-message', data.message || 'Пожалуйста, введите ваш ответ...');
                this.setFieldValue('input-delay', data.delay || 0);
                this.setFieldValue('input-behavior', data.behavior || 'keep');
                if (data.next_block) {
                    setTimeout(() => { 
                        const s = document.getElementById('input-next'); 
                        if(s) s.value = data.next_block; 
                    }, 100);
                }
                break;
            case 'condition':
                this.setFieldValue('condition-variable', data.variable || '');
                this.setFieldValue('condition-operator', data.operator || '==');
                this.setFieldValue('condition-value', data.value || '');
                if (data.if_true) {
                    setTimeout(() => { 
                        const s = document.getElementById('condition-if-true'); 
                        if(s) s.value = data.if_true; 
                    }, 100);
                }
                if (data.if_false) {
                    setTimeout(() => { 
                        const s = document.getElementById('condition-if-false'); 
                        if(s) s.value = data.if_false; 
                    }, 100);
                }
                break;
            case 'end':
                this.setFieldValue('end-message', data.message || 'Спасибо!');
                this.setFieldValue('end-delay', data.delay || 0);
                this.setFieldValue('end-behavior', data.behavior || 'keep');
                break;
        }
    },
    
    setFieldValue(id, value) {
        const el = document.getElementById(id);
        if (el) el.value = value;
    },
    
    setupDynamicElements() {
        this.populateBlockSelects();
    },
    
    populateBlockSelects() {
        const selects = document.querySelectorAll('select[id$="-next"], #start-next, #message-next, #input-next, #condition-if-true, #condition-if-false');
        
        selects.forEach(select => {
            const currentValue = select.value;
            select.innerHTML = '<option value="">— Не выбран —</option>';
            
            (window.blocks || []).forEach(block => {
                if (block.id === this.currentBlockId) return;
                const option = document.createElement('option');
                option.value = block.id;
                option.textContent = block.text || this.getDefaultBlockText(block.type);
                select.appendChild(option);
            });
            
            if (currentValue && currentValue !== '') {
                select.value = currentValue;
            }
        });
    },
    
    addOption(text = '', nextBlock = '') {
        const list = document.getElementById('options-list');
        if (!list) return;
        if (list.children.length >= 8) { 
            alert('Максимальное количество вариантов ответа — 8'); 
            return; 
        }
        
        const optionId = `option-${Date.now()}-${list.children.length + 1}`;
        const item = document.createElement('div');
        item.className = 'option-item';
        item.id = optionId;
        item.innerHTML = `
            <input type="text" placeholder="Текст варианта" value="${text.replace(/"/g, '&quot;')}">
            <select>
                <option value="">— Выберите следующий блок —</option>
            </select>
            <button type="button" class="remove-option-btn" onclick="DialogEditor.removeOption('${optionId}')">×</button>
        `;
        
        list.appendChild(item);
        
        const select = item.querySelector('select');
        this.populateSingleSelect(select);
        if (nextBlock) select.value = nextBlock;
    },
    
    populateSingleSelect(select) {
        const blocks = window.blocks || [];
        const currentValue = select.value;
        select.innerHTML = '<option value="">— Выберите следующий блок —</option>';
        
        blocks.forEach(block => {
            if (block.id === this.currentBlockId) return;
            const option = document.createElement('option');
            option.value = block.id;
            option.textContent = block.text || this.getDefaultBlockText(block.type);
            select.appendChild(option);
        });
        
        if (currentValue && currentValue !== '') {
            select.value = currentValue;
        }
    },
    
    removeOption(id) {
        const element = document.getElementById(id);
        if (element) element.remove();
    },
    
    collectActions() {
        const actions = [];
        document.querySelectorAll('#actions-list .action-item input[type="hidden"]').forEach(input => {
            try {
                const action = JSON.parse(input.value);
                actions.push(action);
            } catch (e) {}
        });
        return actions;
    },
    
    async saveBlockData() {
        const block = window.blocks.find(b => b.id === this.currentBlockId);
        if (!block) return;
        
        let data = {};
        let displayText = '';
        
        const displayNameInput = document.getElementById('block-display-name');
        displayText = displayNameInput ? displayNameInput.value.trim() : '';
        if (!displayText) displayText = this.getDefaultBlockText(block.type);
        
        try {
            switch(block.type) {
                case 'start':
                    const startMessage = document.getElementById('start-message').value.trim();
                    const startNext = document.getElementById('start-next')?.value;
                    
                    data = {
                        message: startMessage || 'Привет!',
                        delay: parseFloat(document.getElementById('start-delay').value) || 0,
                        behavior: document.getElementById('start-behavior').value || 'keep',
                        actions: this.collectActions()
                    };
                    
                    if (startNext && startNext !== '') {
                        data.next_block = parseInt(startNext);
                        if (hasCircularConnectionInBlocks(block.id, data.next_block, window.blocks, window.connections)) {
                            alert('Обнаружена циклическая связь! Проверьте маршрут диалога.');
                            return;
                        }
                    }
                    break;
                    
                case 'message':
                    const messageText = document.getElementById('message-text').value.trim();
                    const messageNext = document.getElementById('message-next')?.value;
                    
                    data = {
                        message: messageText || 'Сообщение',
                        delay: parseFloat(document.getElementById('message-delay').value) || 0,
                        behavior: document.getElementById('message-behavior').value || 'keep',
                        actions: this.collectActions()
                    };
                    
                    if (messageNext && messageNext !== '') {
                        data.next_block = parseInt(messageNext);
                        if (hasCircularConnectionInBlocks(block.id, data.next_block, window.blocks, window.connections)) {
                            alert('Обнаружена циклическая связь! Проверьте маршрут диалога.');
                            return;
                        }
                    }
                    break;
                    
                case 'question':
                    const questionText = document.getElementById('question-text').value.trim();
                    
                    data = {
                        question: questionText || 'Вопрос',
                        delay: parseFloat(document.getElementById('question-delay').value) || 0,
                        behavior: document.getElementById('question-behavior').value || 'keep',
                        options: [],
                        actions: this.collectActions()
                    };
                    
                    const options = [];
                    document.querySelectorAll('#options-list .option-item').forEach(item => {
                        const input = item.querySelector('input');
                        const select = item.querySelector('select');
                        if (input.value.trim()) {
                            if (select.value && select.value !== '') {
                                options.push({
                                    text: input.value.trim(),
                                    next_block: parseInt(select.value)
                                });
                            }
                        }
                    });
                    
                    if (options.length > 0) {
                        data.options = options;
                    }
                    break;
                    
                case 'input':
                    const inputMessage = document.getElementById('input-message').value.trim();
                    const inputNextBlock = document.getElementById('input-next')?.value;
                    
                    data = {
                        message: inputMessage || 'Пожалуйста, введите ваш ответ...',
                        delay: parseFloat(document.getElementById('input-delay').value) || 0,
                        behavior: document.getElementById('input-behavior').value || 'keep',
                        actions: this.collectActions()
                    };
                    
                    if (inputNextBlock && inputNextBlock !== '') {
                        data.next_block = parseInt(inputNextBlock);
                        if (hasCircularConnectionInBlocks(block.id, data.next_block, window.blocks, window.connections)) {
                            alert('Обнаружена циклическая связь! Проверьте маршрут диалога.');
                            return;
                        }
                    }
                    break;
                    
                case 'condition':
                    const variable = document.getElementById('condition-variable').value.trim();
                    const operator = document.getElementById('condition-operator').value;
                    const value = document.getElementById('condition-value').value.trim();
                    const ifTrue = document.getElementById('condition-if-true')?.value;
                    const ifFalse = document.getElementById('condition-if-false')?.value;
                    
                    data = {
                        actions: this.collectActions()
                    };
                    
                    if (variable) data.variable = variable;
                    if (operator) data.operator = operator;
                    if (value) data.value = isNaN(value) ? value : parseFloat(value);
                    if (ifTrue && ifTrue !== '') data.if_true = parseInt(ifTrue);
                    if (ifFalse && ifFalse !== '') data.if_false = parseInt(ifFalse);
                    break;
                    
                case 'end':
                    const endMessage = document.getElementById('end-message').value.trim();
                    
                    data = {
                        message: endMessage || 'Спасибо!',
                        delay: parseFloat(document.getElementById('end-delay').value) || 0,
                        behavior: document.getElementById('end-behavior').value || 'keep',
                        actions: this.collectActions()
                    };
                    break;
            }
            
            const result = await sendRequest('update_block_data', {
                block_id: block.id,
                data: JSON.stringify(data),
                text: displayText
            });
            
            if (result.success) {
                block.data = data;
                block.text = displayText;
                if (typeof SchemeRenderer !== 'undefined') {
                    SchemeRenderer.updateBlockText(block.id, displayText);
                    SchemeRenderer.renderFullScheme();
                }
                this.closeEditor();
                console.log('Блок сохранён:', block.id, data);
            } else {
                alert('Ошибка сохранения: ' + (result.message || 'Неизвестная ошибка'));
            }
        } catch (error) {
            console.error('Ошибка сохранения:', error);
            alert('Произошла ошибка при сохранении');
        }
    },
    
    getDefaultBlockText(type) {
        const texts = {
            start: 'Начало',
            message: 'Сообщение',
            question: 'Вопрос',
            input: 'Ожидание ответа',
            condition: 'Условие',
            end: 'Конец'
        };
        return texts[type] || 'Блок';
    },
    
    closeEditor() {
        document.getElementById('dialog-editor').style.display = 'none';
        this.currentBlockId = null;
        this.currentBlockType = null;
    }
};

document.addEventListener('DOMContentLoaded', () => DialogEditor.init());