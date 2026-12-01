<?php
require_once __DIR__ . '/config.php';

$historico = [];
$ultima_temp = "-- °C";
$ultima_hum  = "-- %";
$total_msgs  = 0;
$ultimo_topico = "Aguardando pacotes...";

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn->connect_error) {
    $res_count = $conn->query("SELECT COUNT(*) AS total FROM telemetria");
    if ($res_count && $row_c = $res_count->fetch_assoc()) {
        $total_msgs = (int)$row_c['total'];
    }

    $sql = "SELECT id, topico, temperatura, umidade, payload_bruto, 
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

    if (count($historico) > 0) {
        if ($historico[0]['temperatura'] !== null) $ultima_temp = number_format((float)$historico[0]['temperatura'], 1) . " °C";
        if ($historico[0]['umidade'] !== null)     $ultima_hum  = number_format((float)$historico[0]['umidade'], 1) . " %";
        $ultimo_topico = "Último: " . $historico[0]['topico'];
    }
}
$historico_grafico = array_reverse($historico);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CoreChip IoT Cloud | AWS Telemetry</title>
  <script src="https://unpkg.com/mqtt/dist/mqtt.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    :root {
      --bg: #090d16;
      --card: rgba(17, 24, 39, 0.82);
      --border: rgba(255, 255, 255, 0.08);
      --cyan: #06b6d4;
      --blue: #3b82f6;
      --purple: #8b5cf6;
      --emerald: #10b981;
      --amber: #f59e0b;
      --rose: #f43f5e;
      --text: #f1f5f9;
      --muted: #94a3b8;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, sans-serif; }
    body {
      background: radial-gradient(circle at 15% 15%, rgba(139, 92, 246, 0.16), transparent 40%),
                  radial-gradient(circle at 85% 80%, rgba(6, 182, 212, 0.16), transparent 40%),
                  var(--bg);
      color: var(--text);
      min-height: 100vh;
      padding: 24px;
    }
    .container { max-width: 1200px; margin: 0 auto; }
    header {
      display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
      gap: 16px; padding: 20px 24px; background: var(--card); backdrop-filter: blur(12px);
      border: 1px solid var(--border); border-radius: 16px; margin-bottom: 24px;
    }
    .brand h1 {
      font-size: 1.6rem;
      background: linear-gradient(90deg, var(--cyan), var(--purple), var(--emerald));
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    }
    .brand p { color: var(--muted); font-size: 0.88rem; margin-top: 4px; }
    .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .badge {
      display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px;
      border-radius: 999px; font-size: 0.85rem; font-weight: 600;
      background: rgba(244, 63, 94, 0.15); color: var(--rose); border: 1px solid rgba(244, 63, 94, 0.3);
    }
    .badge.online {
      background: rgba(16, 185, 129, 0.15); color: var(--emerald); border-color: rgba(16, 185, 129, 0.3);
    }
    .dot { width: 9px; height: 9px; border-radius: 50%; background: currentColor; box-shadow: 0 0 8px currentColor; }
    .select-periodo {
      background: rgba(15, 23, 42, 0.9); border: 1px solid var(--border); color: var(--text);
      padding: 8px 12px; border-radius: 10px; font-size: 0.85rem; cursor: pointer;
    }
    .select-periodo:focus { outline: none; border-color: var(--cyan); }
    .btn-db {
      text-decoration: none; color: #fff; font-weight: 600; font-size: 0.85rem;
      padding: 9px 16px; border-radius: 10px;
      background: linear-gradient(135deg, var(--purple), var(--cyan));
      transition: transform 0.15s ease, opacity 0.15s ease;
    }
    .btn-csv {
      background: linear-gradient(135deg, var(--emerald), var(--cyan));
      color: #061018;
      font-weight: 700;
    }
    .btn-db:hover { transform: translateY(-1px); opacity: 0.92; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px; margin-bottom: 24px; }
    .card {
      background: var(--card); backdrop-filter: blur(12px); border: 1px solid var(--border);
      border-radius: 16px; padding: 20px; position: relative; overflow: hidden; margin-bottom: 24px;
    }
    .grid .card { margin-bottom: 0; }
    .card::before {
      content: ""; position: absolute; top: 0; left: 0; right: 0; height: 3px;
      background: linear-gradient(90deg, var(--cyan), var(--purple));
    }
    .card.rose::before { background: linear-gradient(90deg, var(--rose), var(--amber)); }
    .card.blue::before { background: linear-gradient(90deg, var(--blue), var(--cyan)); }
    .card-title { color: var(--muted); font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.06em; }
    .card-val { font-size: 2rem; font-weight: 700; margin: 10px 0 4px; }
    .card-sub { color: var(--muted); font-size: 0.8rem; }
    .panel-title {
      font-size: 1.05rem; font-weight: 600; margin-bottom: 16px;
      display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
    }
    .term-title { font-family: 'Cascadia Code', monospace; color: var(--purple); font-size: 1rem; }
    .term-title.cyan { color: var(--cyan); }
    .pub-row { display: flex; gap: 10px; margin-bottom: 12px; }
    @media (max-width: 680px) { .pub-row { flex-direction: column; } }
    input {
      background: rgba(15, 23, 42, 0.9); border: 1px solid var(--border); color: var(--text);
      padding: 10px 12px; border-radius: 10px; font-size: 0.9rem; width: 100%;
    }
    input:focus { outline: none; border-color: var(--cyan); }
    button.send {
      background: linear-gradient(135deg, var(--cyan), var(--emerald)); border: none; color: #061018;
      font-weight: 700; padding: 10px 18px; border-radius: 10px; cursor: pointer; white-space: nowrap;
    }
    button.ai-btn {
      background: linear-gradient(135deg, var(--purple), var(--cyan)); border: none; color: #fff;
      font-weight: 700; padding: 10px 20px; border-radius: 10px; cursor: pointer; white-space: nowrap;
    }
    .table-wrap { overflow-x: auto; max-height: 360px; overflow-y: auto; }
    table.feed-table {
      width: 100%; border-collapse: collapse; font-size: 0.9rem; text-align: left;
    }
    .feed-table th {
      color: var(--muted); font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.05em;
      padding: 12px 14px; border-bottom: 1px solid var(--border); position: sticky; top: 0;
      background: #0d1322;
    }
    .feed-table td {
      padding: 11px 14px; border-bottom: 1px solid rgba(255, 255, 255, 0.05);
      font-family: 'Cascadia Code', 'Segoe UI', monospace;
    }
    .feed-table tr:hover { background: rgba(255, 255, 255, 0.02); }
    .col-id { color: var(--amber); font-weight: 700; }
    .col-temp { color: var(--rose); font-weight: 700; }
    .col-hum { color: var(--blue); font-weight: 700; }
    .col-date { color: #cbd5e1; }
    .ai-box {
      background: #05080f; border: 1px solid var(--border); border-radius: 12px;
      padding: 16px; min-height: 85px; margin-bottom: 12px; white-space: pre-wrap;
      line-height: 1.55; font-size: 0.92rem; color: #e2e8f0;
    }
  </style>
</head>
<body>
  <div class="container">
    <header>
      <div class="brand">
        <h1>CoreChip IoT Cloud</h1>
        <p>AWS EC2 &bull; Mosquitto WSS &bull; MariaDB Persistente &bull; Cloudflare</p>
      </div>
      <div class="actions">
        <div id="statusBadge" class="badge"><span class="dot"></span><span id="statusText">Conectando WSS...</span></div>
        <select id="csvPeriodo" class="select-periodo" title="Período do relatório CSV">
          <option value="24h">Últimas 24h</option>
          <option value="7d">Últimos 7 dias</option>
          <option value="tudo" selected>Todo histórico</option>
        </select>
        <a href="#" onclick="baixarCSV(); return false;" class="btn-db btn-csv">Exportar CSV</a>
        <a href="/phpmyadmin" target="_blank" class="btn-db">phpMyAdmin</a>
      </div>
    </header>

    <div class="grid">
      <div class="card rose">
        <div class="card-title">Temperatura (Última)</div>
        <div class="card-val" id="valTemp" style="color:var(--rose);"><?= htmlspecialchars($ultima_temp) ?></div>
        <div class="card-sub">Escala esquerda do gráfico (°C)</div>
      </div>
      <div class="card blue">
        <div class="card-title">Umidade Relativa</div>
        <div class="card-val" id="valHum" style="color:var(--blue);"><?= htmlspecialchars($ultima_hum) ?></div>
        <div class="card-sub">Escala direita do gráfico (%)</div>
      </div>
      <div class="card">
        <div class="card-title">Registros Salvos (DB)</div>
        <div class="card-val" id="valCount"><?= $total_msgs ?></div>
        <div class="card-sub" id="lastTopic"><?= htmlspecialchars($ultimo_topico) ?></div>
      </div>
    </div>

    <!-- GRÁFICO COM EIXO DUPLO (ESQUERDA TEMP / DIREITA UMIDADE) -->
    <div class="card">
      <div class="panel-title">
        <span class="term-title">&gt; esp32_telemetry --iot_corechip.telemetria</span>
        <span style="color:var(--muted);font-size:0.82rem;">Eixo Esq: Temp °C &bull; Eixo Dir: Umidade %</span>
      </div>
      <div style="height: 310px;">
        <canvas id="liveChart"></canvas>
      </div>
    </div>

    <!-- TABELA DE FEED DO MARIADB + PUBLICADOR MQTT -->
    <div class="card">
      <div class="panel-title">
        <span class="term-title cyan">&gt; mariadb_feed --iot_corechip.telemetria</span>
        <span style="color:var(--muted);font-size:0.82rem;">Auto-Sync DB (15s) + Ao Vivo (WSS)</span>
      </div>

      <div class="pub-row">
        <input type="text" id="pubTopic" value="sensores/esp32_01/telemetria" placeholder="Tópico MQTT" style="max-width: 300px;">
        <input type="text" id="pubPayload" value='{"temperatura": 25.0, "umidade": 60.0}' placeholder="Payload JSON">
        <button class="send" onclick="publishMsg()">Publicar MQTT</button>
      </div>

      <div class="table-wrap">
        <table class="feed-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>TÓPICO / DISPOSITIVO</th>
              <th>TEMPERATURA (°C)</th>
              <th>UMIDADE (%)</th>
              <th>DATA / HORA DO REGISTRO</th>
            </tr>
          </thead>
          <tbody id="feedBody">
            <?php foreach ($historico as $r): ?>
              <tr>
                <td class="col-id">#<?= (int)$r['id'] ?></td>
                <td><?= htmlspecialchars($r['topico']) ?></td>
                <td class="col-temp"><?= $r['temperatura'] !== null ? number_format((float)$r['temperatura'], 1) . ' °C' : '--' ?></td>
                <td class="col-hum"><?= $r['umidade'] !== null ? number_format((float)$r['umidade'], 1) . ' %' : '--' ?></td>
                <td class="col-date"><?= htmlspecialchars($r['data_completa']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ASSISTENTE IA CORECHIP -->
    <div class="card">
      <div class="panel-title">
        <span>Assistente IA CoreChip — Análise de Telemetria</span>
        <span style="color:var(--purple);font-size:0.82rem;">Gemini API + MariaDB</span>
      </div>
      <div class="ai-box" id="ia-resposta">Pergunte algo sobre os dados coletados pelo ESP32 + SHT31 (ex.: tendência de temperatura, mínima/máxima ou status dos envios)...</div>
      <div class="pub-row" style="margin-bottom:0;">
        <input type="text" id="ia-pergunta" placeholder="Digite sua pergunta sobre a telemetria..." onkeydown="if(event.key==='Enter') perguntarIA()">
        <button class="ai-btn" onclick="perguntarIA()">Analisar com IA</button>
      </div>
    </div>
  </div>

  <script>
    const historicoGrafico = <?= json_encode($historico_grafico) ?>;
    let msgCounter = <?= $total_msgs ?>;
    let ultimoIdBanco = <?= count($historico) > 0 ? (int)$historico[0]['id'] : 0 ?>;

    const initLabels = historicoGrafico.map(r => r.label_grafico);
    const initTemps  = historicoGrafico.map(r => r.temperatura !== null ? parseFloat(r.temperatura) : null);
    const initHums   = historicoGrafico.map(r => r.umidade !== null ? parseFloat(r.umidade) : null);

    const ctx = document.getElementById('liveChart').getContext('2d');
    const liveChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: initLabels,
        datasets: [
          {
            label: 'Temperatura (°C)',
            data: initTemps,
            yAxisID: 'y',
            borderColor: '#f43f5e',
            backgroundColor: 'rgba(244, 63, 94, 0.14)',
            pointBackgroundColor: '#f43f5e',
            pointRadius: 4,
            borderWidth: 2.5,
            tension: 0.35,
            fill: true
          },
          {
            label: 'Umidade (%)',
            data: initHums,
            yAxisID: 'y1',
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.14)',
            pointBackgroundColor: '#3b82f6',
            pointRadius: 4,
            borderWidth: 2.5,
            tension: 0.35,
            fill: true
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { labels: { color: '#e2e8f0', usePointStyle: false, boxWidth: 32 } }
        },
        scales: {
          x: {
            ticks: { color: '#94a3b8', maxRotation: 35, minRotation: 35 },
            grid: { color: 'rgba(255, 255, 255, 0.05)' }
          },
          y: {
            type: 'linear',
            display: true,
            position: 'left',
            title: { display: true, text: 'Temp °C', color: '#f43f5e', font: { weight: 'bold' } },
            ticks: { color: '#f43f5e' },
            grid: { color: 'rgba(255, 255, 255, 0.06)' }
          },
          y1: {
            type: 'linear',
            display: true,
            position: 'right',
            title: { display: true, text: 'Umidade %', color: '#3b82f6', font: { weight: 'bold' } },
            ticks: { color: '#3b82f6' },
            grid: { drawOnChartArea: false }
          }
        }
      }
    });

    function renderizarDoBanco(data) {
      if (!data.ok || !Array.isArray(data.historico) || data.historico.length === 0) return;

      const maisRecente = data.historico[0];
      const novoId = parseInt(maisRecente.id, 10);

      // Atualiza apenas se houver novo registro no MariaDB
      if (novoId === ultimoIdBanco && data.total === msgCounter) return;

      ultimoIdBanco = novoId;
      msgCounter = data.total;

      document.getElementById('valCount').innerText = msgCounter;
      document.getElementById('lastTopic').innerText = 'Último: ' + maisRecente.topico;

      if (maisRecente.temperatura !== null) {
        document.getElementById('valTemp').innerText = parseFloat(maisRecente.temperatura).toFixed(1) + ' °C';
      }
      if (maisRecente.umidade !== null) {
        document.getElementById('valHum').innerText = parseFloat(maisRecente.umidade).toFixed(1) + ' %';
      }

      // Reconstrói a tabela com os IDs e timestamps exatos do MariaDB
      const tbody = document.getElementById('feedBody');
      tbody.innerHTML = data.historico.map(r => {
        const tFmt = r.temperatura !== null ? parseFloat(r.temperatura).toFixed(1) + ' °C' : '--';
        const hFmt = r.umidade !== null ? parseFloat(r.umidade).toFixed(1) + ' %' : '--';
        return `
          <tr>
            <td class="col-id">#${r.id}</td>
            <td>${r.topico}</td>
            <td class="col-temp">${tFmt}</td>
            <td class="col-hum">${hFmt}</td>
            <td class="col-date">${r.data_completa}</td>
          </tr>
        `;
      }).join('');

      // Reconstrói o gráfico em ordem cronológica
      const ordenado = [...data.historico].reverse();
      liveChart.data.labels = ordenado.map(r => r.label_grafico);
      liveChart.data.datasets[0].data = ordenado.map(r => r.temperatura !== null ? parseFloat(r.temperatura) : null);
      liveChart.data.datasets[1].data = ordenado.map(r => r.umidade !== null ? parseFloat(r.umidade) : null);
      liveChart.update();
    }

    async function sincronizarBanco() {
      try {
        const res = await fetch('dados_recentes.php?t=' + Date.now(), { cache: 'no-store' });
        const data = await res.json();
        renderizarDoBanco(data);
      } catch (e) {}
    }

    // Sincroniza periodicamente (mesmo se a aba ficou minimizada) e ao voltar o foco para a aba
    setInterval(sincronizarBanco, 15000);
    document.addEventListener('visibilitychange', () => {
      if (!document.hidden) sincronizarBanco();
    });

    function formatarDataHoraAtual() {
      const now = new Date();
      const pad = n => String(n).padStart(2, '0');
      const dataCompleta = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
      const labelGrafico = `${pad(now.getDate())}/${pad(now.getMonth() + 1)} ${pad(now.getHours())}:${pad(now.getMinutes())}`;
      return { dataCompleta, labelGrafico };
    }

    const client = mqtt.connect('<?= MQTT_WSS_URL ?>', {
      username: '<?= MQTT_USER ?>',
      password: '<?= MQTT_PASS ?>',
      clientId: 'web_dash_' + Math.random().toString(16).slice(2, 8),
      reconnectPeriod: 3000
    });

    client.on('connect', () => {
      document.getElementById('statusBadge').classList.add('online');
      document.getElementById('statusText').innerText = 'Broker WSS Online';
      client.subscribe('#');
      sincronizarBanco();
    });

    client.on('offline', () => {
      document.getElementById('statusBadge').classList.remove('online');
      document.getElementById('statusText').innerText = 'Reconectando WSS...';
    });

    client.on('message', (topic, message) => {
      const payload = message.toString();
      const { dataCompleta, labelGrafico } = formatarDataHoraAtual();

      try {
        const data = JSON.parse(payload);
        const t = data.temperatura ?? data.temp ?? data.t;
        const h = data.umidade ?? data.hum ?? data.u;

        if (t !== undefined || h !== undefined) {
          const tFmt = t !== undefined ? parseFloat(t).toFixed(1) + ' °C' : '--';
          const hFmt = h !== undefined ? parseFloat(h).toFixed(1) + ' %' : '--';

          if (t !== undefined) document.getElementById('valTemp').innerText = tFmt;
          if (h !== undefined) document.getElementById('valHum').innerText = hFmt;
          document.getElementById('lastTopic').innerText = 'Último: ' + topic;

          const tbody = document.getElementById('feedBody');
          const tr = document.createElement('tr');
          tr.innerHTML = `
            <td class="col-id">#${ultimoIdBanco + 1}</td>
            <td>${topic}</td>
            <td class="col-temp">${tFmt}</td>
            <td class="col-hum">${hFmt}</td>
            <td class="col-date">${dataCompleta}</td>
          `;
          tbody.insertBefore(tr, tbody.firstChild);

          liveChart.data.labels.push(labelGrafico);
          liveChart.data.datasets[0].data.push(t !== undefined ? parseFloat(t) : null);
          liveChart.data.datasets[1].data.push(h !== undefined ? parseFloat(h) : null);
          if (liveChart.data.labels.length > 20) {
            liveChart.data.labels.shift();
            liveChart.data.datasets[0].data.shift();
            liveChart.data.datasets[1].data.shift();
          }
          liveChart.update();

          // Sincroniza com o banco 1,5s depois para confirmar o ID gravado pelo worker Python
          setTimeout(sincronizarBanco, 1500);
        }
      } catch (e) {}
    });

    function publishMsg() {
      const t = document.getElementById('pubTopic').value.trim();
      const m = document.getElementById('pubPayload').value;
      if (t) client.publish(t, m);
    }

    function baixarCSV() {
      const p = document.getElementById('csvPeriodo').value;
      window.location.href = `exportar_csv.php?periodo=${p}`;
    }

    async function perguntarIA() {
      const input = document.getElementById('ia-pergunta');
      const respBox = document.getElementById('ia-resposta');
      const pergunta = input.value.trim();
      if (!pergunta) return;

      respBox.textContent = 'Consultando MariaDB e analisando com IA...';
      input.value = '';

      try {
        const res = await fetch('ia_analise.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ pergunta })
        });
        const data = await res.json();
        respBox.textContent = data.resposta;
      } catch (e) {
        respBox.textContent = 'Erro de comunicação com ia_analise.php.';
      }
    }
  </script>
</body>
</html>
