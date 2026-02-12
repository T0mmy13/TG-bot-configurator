const SchemeRenderer = {
    renderFullScheme() {
        console.log('Renderer: отрисовка полной схемы');
        
        const blocksContainer = document.getElementById('blocks-container');
        const connectionsSvg = document.getElementById('connections');
        
        if (!blocksContainer || !connectionsSvg) {
            console.error('Renderer: контейнеры не найдены');
            return;
        }
        
        blocksContainer.innerHTML = '';
        connectionsSvg.innerHTML = '';
        
        if (!window.schemeData || !window.schemeData.blocks) {
            console.warn('Renderer: нет данных схемы');
            this.showEmptyState();
            return;
        }
        
        const blocks = window.schemeData.blocks;
        const connections = window.schemeData.connections || {};
        
        blocks.forEach(block => {
            this.renderBlock(block);
        });
        
        this.renderConnections(blocks, connections);
        this.updateSidebarButtons(blocks);
        
        console.log(`Renderer: отрисовано ${blocks.length} блоков`);
    },
    
    renderBlock(block) {
        const blocksContainer = document.getElementById('blocks-container');
        if (!blocksContainer) return;
        
        const blockEl = document.createElement('div');
        blockEl.className = `block ${block.type}`;
        blockEl.dataset.id = block.id;
        blockEl.style.left = `${block.x}px`;
        blockEl.style.top = `${block.y}px`;
        
        let connectionPoints = '';
        
        if (block.type === 'start') {
            connectionPoints = `
                <div class="connection-point bottom-point" 
                     data-block-id="${block.id}"
                     data-point-type="from"></div>
            `;
        } else if (block.type === 'end') {
            connectionPoints = `
                <div class="connection-point top-point" 
                     data-block-id="${block.id}"
                     data-point-type="to"></div>
            `;
        } else {
            connectionPoints = `
                <div class="connection-point top-point" 
                     data-block-id="${block.id}"
                     data-point-type="to"></div>
                
                <div class="connection-point bottom-point" 
                     data-block-id="${block.id}"
                     data-point-type="from"></div>
            `;
        }
        
        const displayText = block.text || this.getDefaultBlockText(block.type);
        
        blockEl.innerHTML = `
            <div class="block-content" 
                 data-block-id="${block.id}"
                 contenteditable="false">
                ${this.escapeHtml(displayText)}
            </div>
            
            <div class="connection-points">
                ${connectionPoints}
            </div>
        `;
        
        blocksContainer.appendChild(blockEl);
        
        this.attachBlockEventListeners(blockEl, block.id);
    },
    
    renderConnections(blocks, connections) {
        const connectionsSvg = document.getElementById('connections');
        if (!connectionsSvg) return;
        
        connectionsSvg.innerHTML = '';
        
        let connectionsArray = [];
        if (Array.isArray(connections)) {
            connectionsArray = connections;
        } else if (connections && typeof connections === 'object') {
            connectionsArray = Object.values(connections);
        }
        
        connectionsArray.forEach(conn => {
            const fromBlock = blocks.find(b => b.id == conn.from);
            const toBlock = blocks.find(b => b.id == conn.to);
            
            if (!fromBlock || !toBlock) {
                console.warn(`Renderer: не найден блок для соединения ${conn.from}->${conn.to}`);
                return;
            }
            
            const {x1, y1, x2, y2} = this.calculateConnectionPoints(fromBlock, toBlock);
            const arrowPoints = this.calculateArrowPoints(x1, y1, x2, y2);
            
            const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            line.setAttribute('x1', x1);
            line.setAttribute('y1', y1);
            line.setAttribute('x2', x2);
            line.setAttribute('y2', y2);
            line.setAttribute('class', 'connection-line');
            line.setAttribute('data-from', conn.from);
            line.setAttribute('data-to', conn.to);
            
            const arrow = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
            arrow.setAttribute('points', arrowPoints);
            arrow.setAttribute('class', 'connection-arrow');
            arrow.setAttribute('data-from', conn.from);
            arrow.setAttribute('data-to', conn.to);
            
            connectionsSvg.appendChild(line);
            connectionsSvg.appendChild(arrow);
        });
    },
    
    showEmptyState() {
        const workspaceInner = document.querySelector('.workspace-inner');
        if (!workspaceInner) return;
        
        const oldMsg = workspaceInner.querySelector('.empty-workspace');
        if (oldMsg) oldMsg.remove();
        
        const emptyDiv = document.createElement('div');
        emptyDiv.className = 'empty-workspace';
        emptyDiv.innerHTML = `
            <h3>Добро пожаловать в конструктор диалогов!</h3>
            <p>1. Добавьте блок "Начало" из бокового меню</p>
            <p>2. Дважды кликните на блок, чтобы настроить сообщение</p>
            <p>3. Создайте связи между блоками для диалога</p>
            <p>4. Настройте Telegram бота в правом верхнем углу</p>
        `;
        
        workspaceInner.appendChild(emptyDiv);
    },
    
    attachBlockEventListeners(blockEl, blockId) {
        blockEl.addEventListener('mousedown', (e) => {
            if (e.target.classList.contains('connection-point')) {
                e.stopPropagation();
                e.preventDefault();
                return;
            }
            
            document.querySelectorAll('.block.selected').forEach(b => {
                b.classList.remove('selected');
            });
            
            blockEl.classList.add('selected');
            window.selectedBlockId = blockId;
            
            e.stopPropagation();
        });
        
        blockEl.addEventListener('dblclick', (e) => {
            if (e.target.classList.contains('connection-point')) return;
            
            e.preventDefault();
            e.stopPropagation();
            
            if (typeof DialogEditor !== 'undefined' && DialogEditor.openEditor) {
                DialogEditor.openEditor(blockId);
            }
        });
        
        if (typeof startDrag !== 'undefined') {
            blockEl.addEventListener('mousedown', startDrag);
        }
        
        const points = blockEl.querySelectorAll('.connection-point');
        points.forEach(point => {
            point.removeEventListener('mousedown', startConnection);
            if (typeof startConnection !== 'undefined') {
                point.addEventListener('mousedown', startConnection);
            }
        });
    },
    
    updateSidebarButtons(blocks) {
        const blockTypes = document.querySelectorAll('.block-type');
        
        blockTypes.forEach(type => {
            const blockType = type.dataset.type;
            
            if (blockType === 'start' || blockType === 'end') {
                const exists = blocks.some(b => b.type === blockType);
                if (exists) {
                    type.classList.add('disabled');
                    type.title = `Может быть только один блок "${blockType === 'start' ? 'Начало' : 'Конец'}"`;
                } else {
                    type.classList.remove('disabled');
                    type.title = '';
                }
            }
        });
    },
    
    addBlock(block) {
        this.renderBlock(block);
        
        if (!window.blocks) window.blocks = [];
        if (!window.blocks.find(b => b.id === block.id)) {
            window.blocks.push(block);
        }
        
        const emptyMsg = document.querySelector('.empty-workspace');
        if (emptyMsg) emptyMsg.remove();
        
        this.updateSidebarButtons(window.blocks);
        console.log('Renderer: добавлен блок', block.id);
    },
    
    addConnection(conn) {
        const connectionsSvg = document.getElementById('connections');
        if (!connectionsSvg) return;
        
        const fromBlock = window.blocks.find(b => b.id == conn.from);
        const toBlock = window.blocks.find(b => b.id == conn.to);
        
        if (!fromBlock || !toBlock) {
            console.warn('Renderer: не найден блок для соединения', conn);
            return;
        }
        
        const existingLine = connectionsSvg.querySelector(`line[data-from="${conn.from}"][data-to="${conn.to}"]`);
        const existingArrow = connectionsSvg.querySelector(`polygon[data-from="${conn.from}"][data-to="${conn.to}"]`);
        if (existingLine) existingLine.remove();
        if (existingArrow) existingArrow.remove();
        
        const {x1, y1, x2, y2} = this.calculateConnectionPoints(fromBlock, toBlock);
        const arrowPoints = this.calculateArrowPoints(x1, y1, x2, y2);
        
        const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        line.setAttribute('x1', x1);
        line.setAttribute('y1', y1);
        line.setAttribute('x2', x2);
        line.setAttribute('y2', y2);
        line.setAttribute('class', 'connection-line');
        line.setAttribute('data-from', conn.from);
        line.setAttribute('data-to', conn.to);
        
        const arrow = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
        arrow.setAttribute('points', arrowPoints);
        arrow.setAttribute('class', 'connection-arrow');
        arrow.setAttribute('data-from', conn.from);
        arrow.setAttribute('data-to', conn.to);
        
        connectionsSvg.appendChild(line);
        connectionsSvg.appendChild(arrow);
        
        console.log('Renderer: добавлено соединение', conn.from, '->', conn.to);
    },
    
    removeConnection(fromId, toId) {
        const connectionsSvg = document.getElementById('connections');
        if (!connectionsSvg) return;
        
        const line = connectionsSvg.querySelector(`line[data-from="${fromId}"][data-to="${toId}"]`);
        const arrow = connectionsSvg.querySelector(`polygon[data-from="${fromId}"][data-to="${toId}"]`);
        
        if (line) line.remove();
        if (arrow) arrow.remove();
        
        const fromBlock = window.blocks.find(b => b.id == fromId);
        if (fromBlock && fromBlock.type !== 'question' && fromBlock.type !== 'condition') {
            if (fromBlock.data && fromBlock.data.next_block == toId) {
                delete fromBlock.data.next_block;
            }
        }
        
        console.log('Renderer: удалено соединение', fromId, '->', toId);
    },
    
    removeBlock(blockId) {
        const blockEl = document.querySelector(`.block[data-id="${blockId}"]`);
        if (blockEl) blockEl.remove();
        
        window.blocks = window.blocks.filter(b => b.id != blockId);
        
        const connectionsSvg = document.getElementById('connections');
        if (connectionsSvg) {
            connectionsSvg.querySelectorAll(`line[data-from="${blockId}"]`).forEach(el => el.remove());
            connectionsSvg.querySelectorAll(`polygon[data-from="${blockId}"]`).forEach(el => el.remove());
            connectionsSvg.querySelectorAll(`line[data-to="${blockId}"]`).forEach(el => el.remove());
            connectionsSvg.querySelectorAll(`polygon[data-to="${blockId}"]`).forEach(el => el.remove());
        }
        
        this.updateSidebarButtons(window.blocks);
        
        if (window.blocks.length === 0) {
            this.showEmptyState();
        }
        
        console.log('Renderer: удален блок', blockId);
    },
    
    updateBlockText(blockId, text) {
        const blockEl = document.querySelector(`.block[data-id="${blockId}"] .block-content`);
        if (blockEl) {
            blockEl.textContent = text;
            
            const block = window.blocks.find(b => b.id === blockId);
            if (block) {
                block.text = text;
            }
            
            console.log('Renderer: обновлен текст блока', blockId, '->', text);
        }
    },
    
    updateBlockPosition(blockId, x, y) {
        const blockEl = document.querySelector(`.block[data-id="${blockId}"]`);
        if (blockEl) {
            blockEl.style.left = `${x}px`;
            blockEl.style.top = `${y}px`;
            
            const block = window.blocks.find(b => b.id === blockId);
            if (block) {
                block.x = x;
                block.y = y;
            }
            
            this.updateBlockConnections(blockId);
            
            console.log('Renderer: обновлена позиция блока', blockId, '->', x, y);
        }
    },
    
    updateBlockConnections(blockId) {
        const connectionsSvg = document.getElementById('connections');
        if (!connectionsSvg) return;
        
        connectionsSvg.querySelectorAll(`line[data-from="${blockId}"]`).forEach(line => {
            const toId = line.getAttribute('data-to');
            this.updateSingleConnection(blockId, parseInt(toId));
        });
        
        connectionsSvg.querySelectorAll(`line[data-to="${blockId}"]`).forEach(line => {
            const fromId = line.getAttribute('data-from');
            this.updateSingleConnection(parseInt(fromId), blockId);
        });
    },
    
    updateSingleConnection(fromId, toId) {
        const connectionsSvg = document.getElementById('connections');
        if (!connectionsSvg) return;
        
        const fromBlock = window.blocks.find(b => b.id == fromId);
        const toBlock = window.blocks.find(b => b.id == toId);
        
        if (!fromBlock || !toBlock) return;
        
        const line = connectionsSvg.querySelector(`line[data-from="${fromId}"][data-to="${toId}"]`);
        const arrow = connectionsSvg.querySelector(`polygon[data-from="${fromId}"][data-to="${toId}"]`);
        
        if (!line || !arrow) return;
        
        const {x1, y1, x2, y2} = this.calculateConnectionPoints(fromBlock, toBlock);
        const arrowPoints = this.calculateArrowPoints(x1, y1, x2, y2);
        
        line.setAttribute('x1', x1);
        line.setAttribute('y1', y1);
        line.setAttribute('x2', x2);
        line.setAttribute('y2', y2);
        
        arrow.setAttribute('points', arrowPoints);
    },
    
    getDefaultBlockText(type) {
        switch(type) {
            case 'start': return 'Начало';
            case 'message': return 'Сообщение';
            case 'question': return 'Вопрос';
            case 'input': return 'Ожидание ответа';
            case 'condition': return 'Условие';
            case 'end': return 'Конец';
            default: return 'Блок';
        }
    },
    
    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },
    
    calculateConnectionPoints(fromBlock, toBlock) {
        const sizes = {
            'start': { width: 120, height: 120 },
            'end': { width: 120, height: 120 },
            'message': { width: 160, height: 80 },
            'question': { width: 160, height: 80 },
            'input': { width: 160, height: 80 },
            'condition': { width: 160, height: 80 }
        };
        
        const fromSize = sizes[fromBlock.type] || { width: 160, height: 80 };
        const toSize = sizes[toBlock.type] || { width: 160, height: 80 };
        
        const x1 = fromBlock.x + fromSize.width / 2;
        const y1 = fromBlock.y + fromSize.height;
        
        const x2 = toBlock.x + toSize.width / 2;
        const y2 = toBlock.y;
        
        return { x1, y1, x2, y2 };
    },
    
    calculateArrowPoints(x1, y1, x2, y2) {
        const angle = Math.atan2(y2 - y1, x2 - x1);
        const arrowSize = 10;
        
        const x3 = x2 - arrowSize * Math.cos(angle - Math.PI / 6);
        const y3 = y2 - arrowSize * Math.sin(angle - Math.PI / 6);
        const x4 = x2 - arrowSize * Math.cos(angle + Math.PI / 6);
        const y4 = y2 - arrowSize * Math.sin(angle + Math.PI / 6);
        
        return `${x3},${y3} ${x4},${y4} ${x2},${y2}`;
    }
};

window.SchemeRenderer = SchemeRenderer;