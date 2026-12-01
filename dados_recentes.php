<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
require_once __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['ok' => false]);
    exit;
}

$total = 0;
$res_count = $conn->query("SELECT COUNT(*) AS total FROM telemetria");
if ($res_count && $row_c = $res_count->fetch_assoc()) {
    $total = (int)$row_c['total'];
}

$historico = [];
$sql = "SELECT id, topico, temperatura, umidade, 
               DATE_FORMAT(data_hora, '%d/%m %H:%i') AS label_grafico,
               DATE_FORMAT(data_hora, '%Y-%m-%d %H:%i:%s') AS data_completa
        FROM telemetria ORDER BY id DESC LIMIT 20";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $historico[] = $row;
    }
}
$conn->close();

echo json_encode([
    'ok' => true,
    'total' => $total,
    'historico' => $historico
]);