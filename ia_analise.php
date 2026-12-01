<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config.php';

$GEMINI_API_KEY = trim(GEMINI_API_KEY);

$input = json_decode(file_get_contents('php://input'), true);
$pergunta = trim($input['pergunta'] ?? '');

if ($pergunta === '') {
    echo json_encode(['resposta' => 'Digite uma pergunta para analisar os dados.']);
    exit;
}

// 1. Busca contexto real do MariaDB (iot_corechip)
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    echo json_encode(['resposta' => 'Erro ao conectar no banco MariaDB.']);
    exit;
}

$resumo = $conn->query("
    SELECT 
        COUNT(*) AS total,
        ROUND(MIN(temperatura), 2) AS temp_min,
        ROUND(MAX(temperatura), 2) AS temp_max,
        ROUND(AVG(temperatura), 2) AS temp_med,
        ROUND(MIN(umidade), 2) AS hum_min,
        ROUND(MAX(umidade), 2) AS hum_max,
        ROUND(AVG(umidade), 2) AS hum_med
    FROM telemetria
")->fetch_assoc();

$ultimas = [];
$q = $conn->query("SELECT topico, temperatura, umidade, data_hora FROM telemetria ORDER BY id DESC LIMIT 20");
if ($q && $q->num_rows > 0) {
    while ($row = $q->fetch_assoc()) {
        $ultimas[] = "Tópico: {$row['topico']} | Temp: {$row['temperatura']}°C | Umidade: {$row['umidade']}% | Data/Hora: {$row['data_hora']}";
    }
}
$conn->close();

$dadosTexto = count($ultimas) > 0
    ? implode("\n", $ultimas)
    : "Sem leituras recentes encontradas no banco de dados.";

// 2. Instrução de sistema
$systemInstruction = "Você é o assistente inteligente da CoreChip IoT Cloud (AWS EC2). "
    . "Você tem acesso direto aos dados em tempo real da rede de sensores ESP32 gravados no banco MariaDB.\n\n"
    . "=== RESUMO GERAL ===\n"
    . "Total de registros: {$resumo['total']} | Temp (Min: {$resumo['temp_min']}°C, Méd: {$resumo['temp_med']}°C, Máx: {$resumo['temp_max']}°C) | "
    . "Umidade (Min: {$resumo['hum_min']}%, Méd: {$resumo['hum_med']}%, Máx: {$resumo['hum_max']}%)\n\n"
    . "=== ÚLTIMAS 20 LEITURAS DO ESP32 (Tabela telemetria) ===\n"
    . $dadosTexto . "\n"
    . "=========================================================\n\n"
    . "Use estritamente os dados acima para responder perguntas sobre médias de temperatura, umidade, tendências, valores mínimos/máximos e status da rede. Responda de forma direta, clara e concisa em português.";

$payload = json_encode([
    "systemInstruction" => [
        "parts" => [["text" => $systemInstruction]]
    ],
    "contents" => [
        ["parts" => [["text" => $pergunta]]]
    ]
]);

// 3. Modelos com fallback automático
$modelos = ["gemini-3.5-flash-lite", "gemini-3.8-flash"];
$httpCode = 0;
$response = null;
$curlErr  = '';

foreach ($modelos as $modelo) {
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$modelo}:generateContent?key=" . urlencode($GEMINI_API_KEY);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($httpCode === 200 && $response) {
        break;
    }
}

if ($httpCode !== 200 || !$response) {
    $errData = json_decode($response, true);
    $errMsg  = $errData['error']['message'] ?? $curlErr ?: 'Sem resposta da API.';
    echo json_encode(['resposta' => "Erro HTTP $httpCode: $errMsg"]);
    exit;
}

$data = json_decode($response, true);
$texto = $data['candidates'][0]['content']['parts'][0]['text'] ?? 'Sem resposta gerada.';

echo json_encode(['resposta' => $texto]);