<script>
    // Передаем данные из PHP в JavaScript
    window.schemeData = <?php echo json_encode(loadSchemeData(), JSON_UNESCAPED_UNICODE); ?>;
    
    console.log('Данные схемы загружены:', {
        blocks: window.schemeData.blocks ? window.schemeData.blocks.length : 0,
        connections: window.schemeData.connections ? (Array.isArray(window.schemeData.connections) ? window.schemeData.connections.length : Object.keys(window.schemeData.connections).length) : 0,
        nextId: window.schemeData.nextId || 1
    });
    
    // Инициализация глобальных переменных
    window.blocks = window.schemeData.blocks || [];
    window.connections = window.schemeData.connections || {};
    window.nextId = window.schemeData.nextId || 1;
    window.selectedBlockId = null;
    
    // Инициализация после загрузки DOM
    document.addEventListener('DOMContentLoaded', function() {
        // Даем время другим скриптам загрузиться
        setTimeout(() => {
            if (typeof SchemeRenderer !== 'undefined') {
                console.log('Запускаем рендеринг схемы...');
                SchemeRenderer.renderFullScheme();
                
                // Центрируем рабочую область
                if (typeof centerWorkspace !== 'undefined') {
                    setTimeout(centerWorkspace, 100);
                }
            } else {
                console.error('SchemeRenderer не загружен');
            }
        }, 200);
    });
</script>