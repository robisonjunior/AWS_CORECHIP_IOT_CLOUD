<div align="center">

# ☁️ CoreChip IoT Cloud — AWS Telemetry & AI Analytics

**Plataforma completa de telemetria IoT em tempo real e análise preditiva rodando em AWS EC2, integrando nós sensores ESP32 + SHT31, Broker MQTT (TCP/WSS), persistência em MariaDB, visualização dual-axis e inteligência artificial via Google Gemini.**

[![AWS EC2](https://img.shields.io/badge/AWS-EC2_Ubuntu-FF9900?style=for-the-badge&logo=amazon-aws&logoColor=white)](https://aws.amazon.com/)
[![ESP32](https://img.shields.io/badge/Hardware-ESP32_%2B_SHT31-E7352C?style=for-the-badge&logo=espressif&logoColor=white)](https://www.espressif.com/)
[![MQTT](https://img.shields.io/badge/Protocolo-MQTT_%2F_WSS-660066?style=for-the-badge&logo=eclipse-mosquitto&logoColor=white)](https://mosquitto.org/)
[![MariaDB](https://img.shields.io/badge/Database-MariaDB-003545?style=for-the-badge&logo=mariadb&logoColor=white)](https://mariadb.org/)
[![PHP 8](https://img.shields.io/badge/Backend-PHP_8_%2B_Python-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![Gemini AI](https://img.shields.io/badge/AI-Google_Gemini_3.5-8E75B2?style=for-the-badge&logo=google-gemini&logoColor=white)](https://ai.google.dev/)
[![Cloudflare](https://img.shields.io/badge/Tunnel-Cloudflare_Zero_Trust-F38020?style=for-the-badge&logo=cloudflare&logoColor=white)](https://www.cloudflare.com/)

[Dashboard em Produção](https://aws.corechip.com.br) • [Arquitetura](#-arquitetura-do-sistema) • [Instalação](#-instalação-e-configuração) • [Funcionalidades](#-funcionalidades-principais)

</div>

---

## 📋 Visão Geral do Projeto

O **CoreChip IoT Cloud** é uma infraestrutura de ponta a ponta (*Edge-to-Cloud*) projetada para monitoramento ambiental de alta autonomia energética e baixa latência. 

O nó sensor baseado em **ESP32-WROOM-32** e sensor digital de precisão **Sensirion SHT31** opera em ciclos de **Deep Sleep de 20 minutos** alimentado por célula Li-Ion 18650, enviando pacotes JSON via MQTT para uma instância **AWS EC2**. No servidor em nuvem, um worker assíncrono persiste os dados no **MariaDB**, enquanto a aplicação web exposta via **Cloudflare Tunnel** entrega atualização ao vivo via WebSockets Seguros (WSS), gráficos de eixo duplo, exportação de relatórios CSV e diagnóstico inteligente em linguagem natural com a API do **Google Gemini**.

---

## 🏗️ Arquitetura do Sistema

O diagrama abaixo ilustra o fluxo completo de dados, desde a aquisição física no sensor até a camada de visualização e inteligência artificial:

```mermaid
flowchart LR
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
```

---

## 🚀 Funcionalidades Principais

* **Telemetria em Tempo Real (MQTT over WSS):** Conexão WebSocket segura diretamente do navegador ao broker Mosquitto, atualizando cards, tabelas e gráficos instantaneamente sem recarregar a página.
* **Gráfico de Eixo Duplo (Dual-Axis Chart.js):** Escalas independentes para **Temperatura ($^\circ\text{C}$)** à esquerda e **Umidade Relativa ($\%$)** à direita, garantindo alta resolução visual mesmo para variações decimais sutis.
* **Assistente IA CoreChip (Gemini API + MariaDB):** Módulo de análise contextual (`ia_analise.php`) que consulta estatísticas agregadas ($\min$, $\text{méd}$, $\max$) e as últimas 20 leituras reais do banco para responder perguntas técnicas sobre tendências e anomalias, com fallback automático entre modelos.
* **Exportação CSV Otimizada (`exportar_csv.php`):** Geração dinâmica de relatórios filtráveis (**Últimas 24h**, **Últimos 7 dias** ou **Todo o histórico**) formatados com BOM UTF-8, separador `;` e vírgula decimal para abertura nativa no **Microsoft Excel** e integração via `=IMPORTDATA()` no **Google Planilhas**.
* **Publicador MQTT Integrado:** Console de envio direto no dashboard para testes de tópicos e simulação de payloads JSON.
* **Gestão Segura de Credenciais:** Separação estrita entre código versionado e segredos locais através de `config.php` (ignorado via `.gitignore`) e modelo `config.example.php`.

---

## 🛠️ Stack Tecnológica

| Camada | Tecnologia / Componente | Função no Ecossistema |
| :--- | :--- | :--- |
| **Microcontrolador** | ESP32-WROOM-32 + SHT31 | Leitura I2C e transmissão Wi-Fi/MQTT com Deep Sleep de 20 min |
| **Cloud & SO** | AWS EC2 (Ubuntu Linux) | Hospedagem do broker, banco de dados e servidor web (`America/Sao_Paulo`) |
| **Broker IoT** | Eclipse Mosquitto | Roteamento de mensagens MQTT (porta `1883`) e WebSockets (`WSS`) |
| **Persistência** | MariaDB (`iot_corechip`) | Armazenamento histórico com timestamp local sincronizado |
| **Backend Web** | PHP 8 + cURL + MySQLi | APIs de telemetria, exportação CSV e integração com Gemini |
| **Frontend** | HTML5, CSS3, Chart.js, MQTT.js | Interface responsiva *dark-mode* com telemetria ao vivo |
| **Inteligência Artificial** | Google Gemini API | Análise de séries temporais e diagnóstico em português |
| **Segurança & Rede** | Cloudflare Tunnel + SSH Ed25519 | Exposição HTTPS/WSS sem abrir portas HTTP diretas e deploy seguro |

---

## 📂 Estrutura do Repositório

```text
AWS_CORECHIP_IOT_CLOUD/
├── .gitignore               # Bloqueia config.php, logs e arquivos temporários
├── README.md                # Documentação técnica e arquitetura do projeto
├── config.example.php       # Modelo de configuração de credenciais (versionado)
├── config.php               # Credenciais reais de produção (local/não versionado)
├── index.php                # Dashboard principal (WSS, Gráfico Dual-Axis, Feed & IA)
├── ia_analise.php           # Endpoint backend de integração MariaDB + Gemini API
└── exportar_csv.php         # Gerador de relatórios CSV para Excel e Google Planilhas
```

---

## ⚙️ Instalação e Configuração

### 1. Clonar o Repositório
```bash
git clone git@github.com:robisonjunior/AWS_CORECHIP_IOT_CLOUD.git /var/www/html
cd /var/www/html
```

### 2. Configurar Credenciais
Copie o arquivo de exemplo e preencha com os dados do seu ambiente:
```bash
cp config.example.php config.php
nano config.php
```

```php
<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'seu_usuario_db');
define('DB_PASS', 'sua_senha_db');
define('DB_NAME', 'iot_corechip');

define('MQTT_WSS_URL', 'wss://wss-mqtt.seu-dominio.com.br');
define('MQTT_USER', 'seu_usuario_mqtt');
define('MQTT_PASS', 'sua_senha_mqtt');

define('GEMINI_API_KEY', 'SUA_CHAVE_API_GEMINI');
```

### 3. Estrutura da Tabela no MariaDB
```sql
CREATE DATABASE IF NOT EXISTS iot_corechip CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE iot_corechip;

CREATE TABLE IF NOT EXISTS telemetria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topico VARCHAR(150) NOT NULL,
    temperatura DECIMAL(5,2) NULL,
    umidade DECIMAL(5,2) NULL,
    payload_bruto TEXT NULL,
    data_hora DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### 4. Requisitos do Servidor PHP
Certifique-se de que as extensões `mysqli` e `curl` estejam ativas no PHP:
```bash
sudo apt update && sudo apt install -y php-mysql php-curl
sudo systemctl restart apache2
```

---

## 📊 Integração com Planilhas (Google Sheets)

Além do download direto pelo botão **Exportar CSV** no painel web, você pode manter uma planilha sincronizada automaticamente na nuvem utilizando:

```excel
=IMPORTDATA("https://aws.corechip.com.br/exportar_csv.php?periodo=7d"; ";")
```

---

<div align="center">

Desenvolvido por **Robison Junior** • **CoreChip IoT**  
*Engenharia Embarcada, Telemetria Industrial e Sistemas em Nuvem*

</div>