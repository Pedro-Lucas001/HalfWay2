# HalfWay2 — Plataforma Filtrada de Empresas, Vagas, Servicos e Chatbot IA

O **HalfWay2** e uma plataforma web inspirada no LinkedIn — **melhorada, limpa e filtrada contra spam** — voltada ao cadastro de empresas verificadas para divulgacao transparente de vagas (**CRUD de Itens**), catalogo de servicos de recrutamento e carreira (**CRUD de Servicos**) e controle operacional por **Chatbot de I.A. + RPA**.

---

## Stack Tecnologica

- **Back-End**: PHP 8+ (API REST, autenticacao HMAC-SHA256 + bcrypt, PDO multi-driver, motor PLN nativo, Orquestrador de Agente IA, Servicos Cognitivos e RPA).
- **Banco de Dados**: **SQLite** por padrao via PDO (zero configuracao, auto-migracao e seed na primeira execucao) + suporte completo e script `database/schema_mysql.sql` para **MySQL / MariaDB (XAMPP/WAMP)**.
- **Front-End**: React 18, JavaScript (ES Modules), HTML5 semantico e CSS puro (Vanilla CSS responsivo com sistema de design proprio).
- **Testes Automatizados**: Python + **Selenium WebDriver** (Chrome Headless / Interativo) com 10 casos de teste ponta a ponta.

---

## Estrutura do Repositorio

```text
HalfWay2/
├── backend/
│   ├── .env.example                 # Configuracao SQLite/MySQL e provedor LLM opcional
│   ├── router.php                   # Roteador para servidor embutido PHP
│   ├── public/
│   │   ├── index.php                # Front Controller REST API
│   │   └── .htaccess                # Rewrite para Apache / XAMPP
│   └── src/
│       ├── Config/                  # Env.php e Database.php (PDO + seed)
│       ├── Security/                # Auth.php (JWT HMAC-SHA256 + bcrypt)
│       ├── Controllers/             # Auth, Company, Item (Vagas), Service, Chatbot, Metrics
│       └── Chatbot/                 # InputValidator, MessageBroker, NlpEngine, CognitiveServices,
│                                    # DialogueManager, AgentOrchestrator, TaskExecutor,
│                                    # RpaEngine, NlgEngine, BotController
├── database/
│   ├── schema_sqlite.sql            # Schema SQLite (auto-aplicado)
│   └── schema_mysql.sql             # Schema MySQL/MariaDB pronto para XAMPP
├── frontend/
│   ├── index.html                   # HTML5 com SEO e Google Fonts
│   ├── vite.config.js               # Proxy /api -> PHP :8000
│   └── src/
│       ├── styles/index.css         # Design System Vanilla CSS responsivo
│       ├── services/api.js          # Cliente HTTP da API PHP
│       └── components/              # LoginPage, Navbar, FeedVagas, ServicesManager,
│                                    # CompaniesManager, ArchitecturePanel, ChatbotWidget
├── tests/selenium/
│   ├── requirements.txt
│   ├── test_halfway2.py             # Suite E2E completa (CT01 a CT10)
│   └── run_tests.sh
└── docs/
    ├── TESTE_SELENIUM.md            # Documentacao completa do Teste Selenium
    └── ARQUITETURA_IA_CHATBOT.md    # Documentacao das 3 camadas de IA & Chatbot
```

---

## Como Executar Localmente (Modo Rapido com SQLite)

### 1. Subir o Back-End PHP (porta `8000`)
```bash
cd backend
cp .env.example .env   # opcional: ja funciona sem .env usando SQLite
php -S 127.0.0.1:8000 router.php
```
Na primeira requisicao, o banco SQLite (`database/halfway2.sqlite`) e criado e populado automaticamente com empresas verificadas, vagas, servicos e usuarios demonstrativos.

### 2. Subir o Front-End React (porta `5173`)
```bash
cd frontend
npm install
npm run dev
```
Acesse `http://127.0.0.1:5173`.

### Credenciais de Demonstracao
| Perfil | E-mail | Senha |
| :--- | :--- | :--- |
| Administrador / Curadoria | `admin@halfway2.com.br` | `HalfWay@2026` |
| Recrutador (NorteCloud) | `rh@nortecloud.com.br` | `Empresa@2026` |
| Candidato | `candidato@halfway2.com.br` | `Carreira@2026` |

---

## Como Usar com MySQL / XAMPP (Opcional)

1. Importe `database/schema_mysql.sql` no **phpMyAdmin** ou via CLI:
   ```bash
   mysql -u root -p < database/schema_mysql.sql
   ```
2. Copie `backend/.env.example` para `backend/.env` e ajuste:
   ```env
   DB_DRIVER=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=halfway2
   DB_USER=root
   DB_PASS=
   ```
3. O sistema fara o seed inicial automaticamente se a tabela `users` estiver vazia.

---

## Ativacao Opcional de LLM no Chatbot (Gemini ou OpenAI)

Por padrao, o motor PLN nativo em PHP funciona **100% offline** sem chaves externas. Para enriquecer perguntas abertas com um LLM via `AgentOrchestrator.php`, configure no `backend/.env`:
```env
LLM_PROVIDER=gemini
GEMINI_API_KEY=sua_chave_aqui
```
*(ou `LLM_PROVIDER=openai` com `OPENAI_API_KEY`)*.

---

## Executar os Testes Automatizados Selenium

Com o back-end (`8000`) e o front-end (`5173`) em execucao:
```bash
pip install -r tests/selenium/requirements.txt
bash tests/selenium/run_tests.sh
```
Consulte a documentacao completa de casos de teste, evidencias e rastreabilidade em [`docs/TESTE_SELENIUM.md`](docs/TESTE_SELENIUM.md) e a documentacao da arquitetura de IA em [`docs/ARQUITETURA_IA_CHATBOT.md`](docs/ARQUITETURA_IA_CHATBOT.md).