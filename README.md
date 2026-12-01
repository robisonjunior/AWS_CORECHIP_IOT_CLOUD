☁️ CoreChip IoT Cloud — AWS Telemetry & AI AnalyticsPlataforma completa de telemetria IoT em tempo real e análise preditiva rodando em AWS EC2, integrando nós sensores ESP32 + SHT31, Broker MQTT (TCP/WSS), persistência em MariaDB, visualização dual-axis e inteligência artificial via Google Gemini.Dashboard em Produção • Arquitetura • Instalação • Funcionalidades📋 Visão Geral do ProjetoO CoreChip IoT Cloud é uma infraestrutura de ponta a ponta (Edge-to-Cloud) projetada para monitoramento ambiental de alta autonomia energética e baixa latência.O nó sensor baseado em ESP32-WROOM-32 e sensor digital de precisão Sensirion SHT31 opera em ciclos de Deep Sleep de 20 minutos alimentado por célula Li-Ion 18650, enviando pacotes JSON via MQTT para uma instância AWS EC2. No servidor em nuvem, um worker assíncrono persiste os dados no MariaDB, enquanto a aplicação web exposta via Cloudflare Tunnel entrega atualização ao vivo via WebSockets Seguros (WSS), gráficos de eixo duplo, exportação de relatórios CSV e diagnóstico inteligente em linguagem natural com a API do Google Gemini.🏗️ Arquitetura do SistemaO diagrama abaixo ilustra o fluxo completo de dados, desde a aquisição física no sensor até a camada de visualização e inteligência artificial:flowchart LR
    subgraph EDGE ["🔌 Camada Edge (Campo)"]
        SHT["🌡️ Sensor SHT31<br/>(I2C: Temp & Umidade)"]
        ESP["📟 ESP32-WROOM-32<br/>(Bateria 18650 | Deep Sleep 20m)"]
        SHT <-->|I2C| ESP
    end

    subgraph AWS ["☁️ Instância AWS EC2 (Ubuntu Server)"]
        MOSQ["📡 Eclipse Mosquitto<br/>(TCP :1883 | WSS)"]
        PY["🐍 Worker Python<br/>(Ingestão Assíncrona)"]
        DB[("🗄️ MariaDB<br/>iot_corechip.telemetria")]
        WEB["🌐 Servidor Web<br/>(PHP 8 + Chart.js + MQTT.js)"]
        
        MOSQ -->|Subscribe #| PY
        PY -->|INSERT| DB
        DB <-->|SELECT / Analytics| WEB
    end

    subgraph CLOUD ["🌍 Acesso Externo & IA"]
        CF["🛡️ Cloudflare Tunnel<br/>(HTTPS / WSS TLS)"]
        GEMINI["✨ Google Gemini API<br/>(gemini-3.5-flash-lite)"]
        USER["💻 Navegador / Excel / Sheets<br/>(aws.corechip.com.br)"]
        
        WEB <--> CF
        MOSQ <--> CF
        WEB <-->|REST JSON| GEMINI
        CF <--> USER
    end

    ESP ==>|MQTT TCP :1883| MOSQ

    style EDGE fill:#111827,stroke:#f43f5e,stroke-width:2px,color:#f1f5f9
    style AWS fill:#0f172a,stroke:#06b6d4,stroke-width:2px,color:#f1f5f9
    style CLOUD fill:#111827,stroke:#8b5cf6,stroke-width:2px,color:#f1f5f9
🚀 Funcionalidades PrincipaisTelemetria em Tempo Real (MQTT over WSS): Conexão WebSocket segura diretamente do navegador ao broker Mosquitto, atualizando cards, tabelas e gráficos instantaneamente sem recarregar a página.Gráfico de Eixo Duplo (Dual-Axis Chart.js): Escalas independentes para Temperatura ($^\circ\text{C}$) à esquerda e Umidade Relativa ($\%$) à direita, garantindo alta resolução visual mesmo para variações decimais sutis.Assistente IA CoreChip (Gemini API + MariaDB): Módulo de análise contextual (ia_analise.php) que consulta estatísticas agregadas ($\min$, $\text{méd}$, $\max$) e as últimas 20 leituras reais do banco para responder perguntas técnicas sobre tendências e anomalias, com fallback automático entre modelos.Exportação CSV Otimizada (exportar_csv.php): Geração dinâmica de relatórios filtráveis (Últimas 24h, Últimos 7 dias ou Todo o histórico) formatados com BOM UTF-8, separador ; e vírgula decimal para abertura nativa no Microsoft Excel e integração via =IMPORTDATA() no Google Planilhas.Publicador MQTT Integrado: Console de envio direto no dashboard para testes de tópicos e simulação de payloads JSON.Gestão Segura de Credenciais: Separação estrita entre código versionado e segredos locais através de config.php (ignorado via .gitignore) e modelo config.example.php.🛠️ Stack TecnológicaCamadaTecnologia / ComponenteFunção no EcossistemaMicrocontroladorESP32-WROOM-32 + SHT31Leitura I2C e transmissão Wi-Fi/MQTT com Deep Sleep de 20 minCloud & SOAWS EC2 (Ubuntu Linux)Hospedagem do broker, banco de dados e servidor web (America/Sao_Paulo)Broker IoTEclipse MosquittoRoteamento de mensagens MQTT (porta 1883) e WebSockets (WSS)PersistênciaMariaDB (iot_corechip)Armazenamento histórico com timestamp local sincronizadoBackend WebPHP 8 + cURL + MySQLiAPIs de telemetria, exportação CSV e integração com GeminiFrontendHTML5, CSS3, Chart.js, MQTT.jsInterface responsiva dark-mode com telemetria ao vivoInteligência ArtificialGoogle Gemini APIAnálise de séries temporais e diagnóstico em portuguêsSegurança & RedeCloudflare Tunnel + SSH Ed25519Exposição HTTPS/WSS sem abrir portas HTTP diretas e deploy seguro📂 Estrutura do RepositórioAWS_CORECHIP_IOT_CLOUD/
├── .gitignore               # Bloqueia config.php, logs e arquivos temporários
├── README.md                # Documentação técnica e arquitetura do projeto
├── config.example.php       # Modelo de configuração de credenciais (versionado)
├── config.php               # Credenciais reais de produção (local/não versionado)
├── index.php                # Dashboard principal (WSS, Gráfico Dual-Axis, Feed & IA)
├── ia_analise.php           # Endpoint backend de integração MariaDB + Gemini API
└── exportar_csv.php         # Gerador de relatórios CSV para Excel e Google Planilhas
⚙️ Instalação e Configuração1. Clonar o Repositóriogit clone git@github.com:robisonjunior/AWS_CORECHIP_IOT_CLOUD.git /var/www/html
cd /var/www/html
2. Configurar CredenciaisCopie o arquivo de exemplo e preencha com os dados do seu ambiente:cp config.example.php config.php
nano config.php
<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'seu_usuario_db');
define('DB_PASS', 'sua_senha_db');
define('DB_NAME', 'iot_corechip');

define('MQTT_WSS_URL', 'wss://wss-mqtt.seu-dominio.com.br');
define('MQTT_USER', 'seu_usuario_mqtt');
define('MQTT_PASS', 'sua_senha_mqtt');

define('GEMINI_API_KEY', 'SUA_CHAVE_API_GEMINI');
3. Estrutura da Tabela no MariaDBCREATE DATABASE IF NOT EXISTS iot_corechip CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE iot_corechip;

CREATE TABLE IF NOT EXISTS telemetria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topico VARCHAR(150) NOT NULL,
    temperatura DECIMAL(5,2) NULL,
    umidade DECIMAL(5,2) NULL,
    payload_bruto TEXT NULL,
    data_hora DATETIME DEFAULT CURRENT_TIMESTAMP
);
4. Requisitos do Servidor PHPCertifique-se de que as extensões mysqli e curl estejam ativas no PHP:sudo apt update && sudo apt install -y php-mysql php-curl
sudo systemctl restart apache2
📊 Integração com Planilhas (Google Sheets)Além do download direto pelo botão Exportar CSV no painel web, você pode manter uma planilha sincronizada automaticamente na nuvem utilizando:=IMPORTDATA("https://aws.corechip.com.br/exportar_csv.php?periodo=7d"; ";")
Desenvolvido por Robison Junior • CoreChip IoTEngenharia Embarcada, Telemetria Industrial e Sistemas em Nuvem