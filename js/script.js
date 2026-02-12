let workspace, blocksContainer, connectionsSvg, sidebar, toggleSidebarBtn;
let closeSidebarBtn, clearSchemeBtn, blockTypes, exportSchemeBtn;
let tempConnectionLayer, tempConnectionLine, workspaceInner;

let draggedBlock = null;
let isDragging = false;
let dragStartX = 0;
let dragStartY = 0;
let initialBlockX = 0;
let initialBlockY = 0;

let isCreatingConnection = false;
let connectionStartPoint = null;
let connectionStartBlockId = null;
let connectionStartType = null;

let isPanning = false;
let panStartX = 0;
let panStartY = 0;

function initElements() {
    workspace = document.getElementById('workspace');
    blocksContainer = document.getElementById('blocks-container');
    connectionsSvg = document.getElementById('connections');
    sidebar = document.getElementById('sidebar');
    toggleSidebarBtn = document.getElementById('toggle-sidebar');
    closeSidebarBtn = document.getElementById('close-sidebar');
    clearSchemeBtn = document.getElementById('clear-scheme');
    blockTypes = document.querySelectorAll('.block-type');
    tempConnectionLayer = document.getElementById('temp-connection-layer');
    tempConnectionLine = document.getElementById('temp-connection');
    workspaceInner = document.querySelector('.workspace-inner');
    
    if (!workspace) {
        console.error('Элемент workspace не найден!');
        return false;
    }
    
    console.log('Элементы DOM инициализированы');
    return true;
}

function centerWorkspace() {
    if (!workspace || !workspaceInner) return;
    
    const workspaceWidth = workspace.clientWidth;
    const workspaceHeight = workspace.clientHeight;
    const innerWidth = 3000;
    const innerHeight = 2000;
    
    const scrollLeft = (innerWidth - workspaceWidth) / 2;
    const scrollTop = (innerHeight - workspaceHeight) / 2;
    
    workspace.scrollLeft = scrollLeft;
    workspace.scrollTop = scrollTop;
    
    console.log('Рабочая область центрирована:', { scrollLeft, scrollTop });
}

function setupEventListeners() {
    if (toggleSidebarBtn) {
        toggleSidebarBtn.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });
    }
    
    if (closeSidebarBtn) {
        closeSidebarBtn.addEventListener('click', () => {
            sidebar.classList.remove('open');
        });
    }
    
    if (clearSchemeBtn) {
        clearSchemeBtn.addEventListener('click', async () => {
            if (!confirm('Вы уверены, что хотите очистить всю схему? Это действие нельзя отменить.')) {
                return;
            }
            
            const result = await sendRequest('clear_scheme');
            if (result.success) {
                window.blocks = [];
                window.connections = {};
                window.nextId = 1;
                window.selectedBlockId = null;
                
                if (blocksContainer) blocksContainer.innerHTML = '';
                if (connectionsSvg) connectionsSvg.innerHTML = '';
                
                if (typeof SchemeRenderer !== 'undefined') {
                    SchemeRenderer.showEmptyState();
                    SchemeRenderer.updateSidebarButtons([]);
                }
                
                setTimeout(centerWorkspace, 100);
                console.log('Схема очищена');
            } else {
                alert('Ошибка при очистке схемы: ' + (result.message || 'Неизвестная ошибка'));
            }
        });
    }
    
    if (blockTypes) {
        blockTypes.forEach(type => {
            type.addEventListener('click', async (e) => {
                if (type.classList.contains('disabled')) {
                    return;
                }
                
                const blockType = type.dataset.type;
                
                if (blockType === 'start' || blockType === 'end') {
                    const exists = window.blocks.some(b => b.type === blockType);
                    if (exists) {
                        alert(`Блок "${blockType === 'start' ? 'Начало' : 'Конец'}" уже существует. Может быть только один такой блок.`);
                        return;
                    }
                }
                
                const rect = workspace.getBoundingClientRect();
                const x = rect.width / 2 - 80 + workspace.scrollLeft;
                const y = rect.height / 2 - 40 + workspace.scrollTop;
                
                const result = await sendRequest('add_block', {
                    type: blockType,
                    x: Math.round(Math.max(50, x)),
                    y: Math.round(Math.max(50, y))
                });
                
                if (result.success) {
                    if (typeof SchemeRenderer !== 'undefined') {
                        SchemeRenderer.addBlock(result.block);
                    }
                    window.nextId = result.block.id + 1;
                    console.log('Блок добавлен:', result.block);
                } else if (result.message) {
                    alert(result.message);
                }
            });
        });
    }
    
    if (workspace) {
        workspace.addEventListener('mousedown', (e) => {
            if (!e.target.closest('.block') && !e.target.classList.contains('connection-point')) {
                document.querySelectorAll('.block.selected').forEach(b => {
                    b.classList.remove('selected');
                });
                window.selectedBlockId = null;
            }
        });
    }
    
    document.addEventListener('click', (e) => {
        if (sidebar && !sidebar.contains(e.target) && toggleSidebarBtn && !toggleSidebarBtn.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    });
    
    document.addEventListener('contextmenu', (e) => {
        if (e.target.closest('.block') || e.target.closest('.connection-line') || e.target.closest('.connection-arrow')) {
            e.preventDefault();
        }
    });
    
    document.addEventListener('keydown', async (e) => {
        if (e.key === 'Delete' && window.selectedBlockId) {
            const block = window.blocks.find(b => b.id === window.selectedBlockId);
            
            if (hasDependentBlocks(window.selectedBlockId)) {
                alert('Невозможно удалить блок, так как от него зависят другие блоки. Удалите сначала соединения.');
                return;
            }
            
            const result = await sendRequest('delete_block', {
                block_id: window.selectedBlockId
            });
            
            if (result.success) {
                if (typeof SchemeRenderer !== 'undefined') {
                    SchemeRenderer.removeBlock(window.selectedBlockId);
                }
                window.selectedBlockId = null;
                console.log('Блок удален:', window.selectedBlockId);
            } else {
                alert('Ошибка удаления блока: ' + (result.message || 'Неизвестная ошибка'));
            }
            e.preventDefault();
        }
    });
    
    document.addEventListener('click', (e) => {
        const target = e.target;
        if (target.classList.contains('connection-line') || target.classList.contains('connection-arrow')) {
            const from = target.getAttribute('data-from');
            const to = target.getAttribute('data-to');
            if (from && to) {
                if (confirm('Удалить это соединение?')) {
                    deleteConnection(parseInt(from), parseInt(to));
                }
            }
        }
    });
    
    if (workspace) {
        workspace.addEventListener('mousedown', startPan);
        workspace.addEventListener('wheel', handleWheel, { passive: false });
    }
    
    workspace.addEventListener('contextmenu', (e) => {
        if (isPanning && e.button === 1) {
            e.preventDefault();
        }
    });
    
    window.addEventListener('resize', () => {
        setTimeout(centerWorkspace, 100);
    });
}

function startPan(e) {
    if (e.target.closest('.block') || 
        e.target.classList.contains('connection-point') ||
        e.target.classList.contains('connection-line') ||
        e.target.classList.contains('connection-arrow')) {
        return;
    }
    
    if (e.button === 1) {
        e.preventDefault();
        isPanning = true;
        panStartX = e.clientX + workspace.scrollLeft;
        panStartY = e.clientY + workspace.scrollTop;
        
        workspace.style.cursor = 'grabbing';
        
        document.addEventListener('mousemove', doPan);
        document.addEventListener('mouseup', stopPan);
    }
}

function doPan(e) {
    if (!isPanning) return;
    
    const deltaX = panStartX - e.clientX;
    const deltaY = panStartY - e.clientY;
    
    workspace.scrollLeft = deltaX;
    workspace.scrollTop = deltaY;
}

function stopPan() {
    if (!isPanning) return;
    
    isPanning = false;
    workspace.style.cursor = 'grab';
    
    document.removeEventListener('mousemove', doPan);
    document.removeEventListener('mouseup', stopPan);
}

function handleWheel(e) {
    e.preventDefault();
}

function startDrag(e) {
    if (e.target.classList.contains('connection-point')) {
        return;
    }
    
    e.preventDefault();
    e.stopPropagation();
    
    const blockEl = e.target.closest('.block');
    if (!blockEl) return;
    
    const blockId = parseInt(blockEl.dataset.id);
    const block = window.blocks.find(b => b.id == blockId);
    if (!block) return;
    
    draggedBlock = block;
    isDragging = true;
    
    dragStartX = e.clientX;
    dragStartY = e.clientY;
    initialBlockX = block.x;
    initialBlockY = block.y;
    
    blockEl.classList.add('dragging');
    
    document.addEventListener('mousemove', drag);
    document.addEventListener('mouseup', stopDrag);
}

function drag(e) {
    if (!isDragging || !draggedBlock) return;
    
    const blockEl = document.querySelector(`.block[data-id="${draggedBlock.id}"]`);
    
    const deltaX = e.clientX - dragStartX;
    const deltaY = e.clientY - dragStartY;
    
    const newX = initialBlockX + deltaX;
    const newY = initialBlockY + deltaY;
    
    const minX = 0;
    const minY = 0;
    const maxX = 3000 - (draggedBlock.type === 'start' || draggedBlock.type === 'end' ? 120 : 160);
    const maxY = 2000 - (draggedBlock.type === 'start' || draggedBlock.type === 'end' ? 120 : 80);
    
    const clampedX = Math.max(minX, Math.min(maxX, newX));
    const clampedY = Math.max(minY, Math.min(maxY, newY));
    
    if (typeof SchemeRenderer !== 'undefined') {
        SchemeRenderer.updateBlockPosition(draggedBlock.id, clampedX, clampedY);
    }
}

async function stopDrag() {
    if (!isDragging) return;
    
    isDragging = false;
    
    if (draggedBlock) {
        const blockEl = document.querySelector(`.block[data-id="${draggedBlock.id}"]`);
        if (blockEl) {
            blockEl.classList.remove('dragging');
        }
        
        await sendRequest('update_position', {
            block_id: draggedBlock.id,
            x: Math.round(draggedBlock.x),
            y: Math.round(draggedBlock.y)
        });
    }
    
    draggedBlock = null;
    document.removeEventListener('mousemove', drag);
    document.removeEventListener('mouseup', stopDrag);
}

function startConnection(e) {
    e.preventDefault();
    e.stopPropagation();
    
    const point = e.target;
    const blockId = parseInt(point.dataset.blockId);
    const pointType = point.dataset.pointType;
    
    const block = window.blocks.find(b => b.id == blockId);
    if (!block) return;
    
    if (pointType === 'from' || pointType === 'bottom') {
        if (block.type !== 'question' && block.type !== 'condition') {
            let outgoingCount = 0;
            
            const connectionsArray = Array.isArray(window.connections) ? window.connections : Object.values(window.connections);
            connectionsArray.forEach(conn => {
                if (conn.from == blockId) {
                    outgoingCount++;
                }
            });
            
            const maxOutgoing = 1;
            
            if (outgoingCount >= maxOutgoing) {
                alert('Этот блок может иметь только одно исходящее соединение');
                return;
            }
        }
    }
    
    isCreatingConnection = true;
    connectionStartBlockId = blockId;
    connectionStartType = pointType;
    
    const blockEl = point.closest('.block');
    
    let x, y;
    let blockWidth, blockHeight;
    
    switch(block.type) {
        case 'start':
        case 'end':
            blockWidth = 120;
            blockHeight = 120;
            break;
        default:
            blockWidth = 160;
            blockHeight = 80;
    }
    
    const blockX = block.x;
    const blockY = block.y;
    
    if (pointType === 'top' || pointType === 'to') {
        x = blockX + blockWidth / 2;
        y = blockY;
    } else if (pointType === 'bottom' || pointType === 'from') {
        x = blockX + blockWidth / 2;
        y = blockY + blockHeight;
    }
    
    const screenX = x + workspace.offsetLeft - workspace.scrollLeft;
    const screenY = y + workspace.offsetTop - workspace.scrollTop;
    
    connectionStartPoint = {x: screenX, y: screenY, absX: x, absY: y};
    
    tempConnectionLayer.style.display = 'block';
    tempConnectionLine.setAttribute('x1', screenX);
    tempConnectionLine.setAttribute('y1', screenY);
    tempConnectionLine.setAttribute('x2', screenX);
    tempConnectionLine.setAttribute('y2', screenY);
    
    document.addEventListener('mousemove', updateTempConnection);
    document.addEventListener('mouseup', finishConnection);
}

function updateTempConnection(e) {
    if (!isCreatingConnection) return;
    
    const x = e.clientX;
    const y = e.clientY;
    
    tempConnectionLine.setAttribute('x2', x);
    tempConnectionLine.setAttribute('y2', y);
}

async function finishConnection(e) {
    if (!isCreatingConnection) return;
    
    isCreatingConnection = false;
    tempConnectionLayer.style.display = 'none';
    
    document.removeEventListener('mousemove', updateTempConnection);
    document.removeEventListener('mouseup', finishConnection);
    
    const target = e.target;
    if (target.classList.contains('connection-point')) {
        const endBlockId = parseInt(target.dataset.blockId);
        const endPointType = target.dataset.pointType;
        
        if (connectionStartBlockId === endBlockId) return;
        
        const startBlock = window.blocks.find(b => b.id == connectionStartBlockId);
        const endBlock = window.blocks.find(b => b.id == endBlockId);
        
        if (!startBlock || !endBlock) return;
        
        const isOutgoing = connectionStartType === 'from' || connectionStartType === 'bottom';
        const isIncoming = endPointType === 'to' || endPointType === 'top';
        
        if (!isOutgoing || !isIncoming) {
            alert('Соединение должно идти от выхода одного блока ко входу другого');
            return;
        }
        
        if (hasCircularConnection(connectionStartBlockId, endBlockId)) {
            alert('Обнаружена циклическая связь. Это может привести к бесконечному циклу.');
            return;
        }
        
        const result = await sendRequest('add_connection', {
            from: connectionStartBlockId,
            to: endBlockId,
            point_type: connectionStartType
        });
        
        if (result.success) {
            const conn = {
                from: connectionStartBlockId,
                to: endBlockId,
                point_type: connectionStartType
            };
            
            if (Array.isArray(window.connections)) {
                window.connections.push(conn);
            } else {
                window.connections[`${connectionStartBlockId}_${endBlockId}`] = conn;
            }
            
            const fromBlock = window.blocks.find(b => b.id == connectionStartBlockId);
            if (fromBlock && fromBlock.type !== 'question' && fromBlock.type !== 'condition') {
                if (!fromBlock.data) fromBlock.data = {};
                fromBlock.data.next_block = endBlockId;
            }
            
            if (fromBlock && fromBlock.type === 'question') {
                if (!fromBlock.data) fromBlock.data = {};
                if (!fromBlock.data.options) fromBlock.data.options = [];
                
                const exists = fromBlock.data.options.some(opt => opt.next_block === endBlockId);
                if (!exists) {
                    const optionNumber = fromBlock.data.options.length + 1;
                    fromBlock.data.options.push({
                        text: `Вариант ${optionNumber}`,
                        next_block: endBlockId
                    });
                    console.log(`Автоматически добавлен вариант в блок вопроса ${connectionStartBlockId}: Вариант ${optionNumber} -> ${endBlockId}`);
                }
            }
            
            if (typeof SchemeRenderer !== 'undefined') {
                SchemeRenderer.addConnection(conn);
            }
            
            console.log('Соединение создано:', conn);
        } else if (result.message) {
            alert(result.message);
        }
    }
}

function hasCircularConnection(fromId, toId) {
    const visited = new Set();
    const queue = [toId];
    
    while (queue.length > 0) {
        const current = queue.shift();
        
        if (current === fromId) {
            return true;
        }
        
        if (visited.has(current)) {
            continue;
        }
        
        visited.add(current);
        
        const connectionsArray = Array.isArray(window.connections) ? window.connections : Object.values(window.connections);
        connectionsArray.forEach(conn => {
            if (conn.from === current) {
                queue.push(conn.to);
            }
        });
    }
    
    return false;
}

function hasDependentBlocks(blockId) {
    const connectionsArray = Array.isArray(window.connections) ? window.connections : Object.values(window.connections);
    return connectionsArray.some(conn => conn.from === blockId);
}

async function deleteConnection(fromId, toId) {
    const result = await sendRequest('delete_connection', {
        from: fromId,
        to: toId
    });
    
    if (result.success) {
        const connKey = `${fromId}_${toId}`;
        if (Array.isArray(window.connections)) {
            window.connections = window.connections.filter(conn => !(conn.from == fromId && conn.to == toId));
        } else {
            delete window.connections[connKey];
        }
        
        if (typeof SchemeRenderer !== 'undefined') {
            SchemeRenderer.removeConnection(fromId, toId);
        }
        
        console.log('Соединение удалено:', fromId, '->', toId);
    } else {
        alert('Ошибка удаления соединения: ' + (result.message || 'Неизвестная ошибка'));
    }
}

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

window.getNextBlockFromConnections = function(blockId) {
    const connectionsArray = Array.isArray(window.connections) ? window.connections : Object.values(window.connections);
    
    for (const conn of connectionsArray) {
        if (conn.from === blockId) {
            return conn.to;
        }
    }
    return null;
}

window.getAllNextBlocksFromConnections = function(blockId) {
    const nextBlocks = [];
    const connectionsArray = Array.isArray(window.connections) ? window.connections : Object.values(window.connections);
    
    for (const conn of connectionsArray) {
        if (conn.from === blockId) {
            nextBlocks.push({
                blockId: conn.to,
                pointType: conn.point_type
            });
        }
    }
    return nextBlocks;
}

window.startDrag = startDrag;
window.startConnection = startConnection;
window.updateConnections = function() {
    if (typeof SchemeRenderer !== 'undefined') {
        const connectionsArray = Array.isArray(window.connections) ? window.connections : Object.values(window.connections);
        const connectionsSvg = document.getElementById('connections');
        if (connectionsSvg) connectionsSvg.innerHTML = '';
        
        connectionsArray.forEach(conn => {
            SchemeRenderer.addConnection(conn);
        });
    }
};
window.centerWorkspace = centerWorkspace;

function init() {
    console.log('Инициализация конструктора...');
    
    if (!initElements()) {
        console.error('Не удалось инициализировать элементы DOM');
        return;
    }
    
    console.log('Элементы DOM загружены, настройка обработчиков...');
    
    setupEventListeners();
    
    if (workspace) {
        workspace.style.cursor = 'grab';
    }
    
    console.log('Конструктор инициализирован');
}

function waitForAllScripts() {
    if (typeof SchemeRenderer === 'undefined' || typeof DialogEditor === 'undefined') {
        setTimeout(waitForAllScripts, 100);
        return;
    }
    
    init();
}

document.addEventListener('DOMContentLoaded', waitForAllScripts);

console.log('script.js загружен, ждем DOM...');