<?php
// download_scheme.php - Скачивание текущей схемы
require_once 'includes/functions.php';

$schemeData = loadSchemeData();

// Создаем имя файла
$filename = 'scheme_export_' . date('Y-m-d_H-i-s') . '.json';

// Устанавливаем заголовки для скачивания
header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen(json_encode($schemeData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)));

// Выводим данные схемы
echo json_encode($schemeData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit;
?>