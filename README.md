# CoreChip IoT Cloud (AWS EC2 + ESP32 + MQTT + IA)

Plataforma de telemetria IoT em nuvem rodando na AWS EC2 (Ubuntu), integrando ESP32 + SHT31 em modo Deep Sleep (20 min) via MQTT TCP/WSS, persistência em MariaDB, gráfico de eixo duplo (Chart.js), exportação CSV e análise via Gemini API.

## Instalação Rápida
1. Copie `config.example.php` para `config.php` e preencha suas credenciais do MariaDB, Broker MQTT e Gemini API.
2. Configure o servidor Apache + PHP (`php-curl`, `php-mysqli`) apontando para este diretório.
EOF

git config user.name "robisonjunior"
git config user.email "robisonjunior@gmail.com"
git branch -M main