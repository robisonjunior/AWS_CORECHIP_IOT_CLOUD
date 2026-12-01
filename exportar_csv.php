<?php
require_once __DIR__ . '/config.php';

$periodo = $_GET['periodo'] ?? 'tudo';
$where = "";
$sufixo = "completo";

if ($periodo === '24h') {
    $where = "WHERE data_hora >= NOW() - INTERVAL 24 HOUR";
    $sufixo = "ultimas_24h";
} elseif ($periodo === '7d') {
    $where = "WHERE data_hora >= NOW() - INTERVAL 7 DAY";
    $sufixo = "ultimos_7d";
}

$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    die("Erro ao conectar no MariaDB.");
}

$filename = "corechip_telemetria_{$sufixo}_" . date('Y-m-d_Hi') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['ID', 'Topico', 'Temperatura (C)', 'Umidade (%)', 'Data', 'Hora', 'Data_Hora_Completa'], ';');

$sql = "SELECT id, topico, temperatura, umidade,
               DATE_FORMAT(data_hora, '%d/%m/%Y') AS data_br,
               DATE_FORMAT(data_hora, '%H:%i:%s') AS hora_br,
               DATE_FORMAT(data_hora, '%Y-%m-%d %H:%i:%s') AS dt_full
        FROM telemetria
        {$where}
        ORDER BY id DESC";

$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $temp = $row['temperatura'] !== null ? number_format((float)$row['temperatura'], 2, ',', '') : '';
        $hum  = $row['umidade'] !== null ? number_format((float)$row['umidade'], 2, ',', '') : '';

        fputcsv($output, [
            $row['id'],
            $row['topico'],
            $temp,
            $hum,
            $row['data_br'],
            $row['hora_br'],
            $row['dt_full']
        ], ';');
    }
}

fclose($output);
$conn->close();
exit;