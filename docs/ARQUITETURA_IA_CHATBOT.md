# Arquitetura de I.A. — Controle por Chatbot (HalfWay2)

Este documento detalha a arquitetura completa do modulo de Inteligencia Artificial conversacional do **HalfWay2**, estruturado nas 3 camadas exigidas pelo Projeto Integrador.

## Visao Geral do Pipeline Conversacional

```mermaid
flowchart LR
    UI["Interface Front-End<br/>ChatbotWidget.jsx"] --> IV["1. Aceitacao de Input<br/>InputValidator.php"]
    IV --> MB["2. Intermediario de Mensagem<br/>MessageBroker.php"]
    MB --> BC["2. Intermediario de Bot<br/>BotController.php"]
    BC --> NLP["1. PLN<br/>NlpEngine.php"]
    BC --> COG["3. Servicos Cognitivos<br/>CognitiveServices.php"]
    NLP --> DM["1. Gerenciamento de Dialogo<br/>DialogueManager.php"]
    COG --> DM
    DM --> ORC["3. Orquestrador de Agente IA<br/>AgentOrchestrator.php"]
    ORC --> TE["1. Execucao de Tarefas<br/>TaskExecutor.php"]
    ORC --> RPA["3. Integracao RPA<br/>RpaEngine.php"]
    ORC -. "Opcional (.env)" .-> LLM["API LLM Externa<br/>Gemini / OpenAI"]
    TE --> DB[("2. Banco de Dados & Registro<br/>SQLite / MySQL PDO")]
    RPA --> DB
    BC --> DB
    TE --> NLG["1. Gerador de Linguagem Natural<br/>NlgEngine.php"]
    RPA --> NLG
    LLM -.-> NLG
    NLG --> MB
    MB --> UI
```

---

## 1. Processamento Principal & Componentes de Logica

| Componente | Implementacao | Responsabilidade |
| :--- | :--- | :--- |
| **Aceitacao de Input** | `backend/src/Chatbot/InputValidator.php` | Recebe entradas via chat web, chips rapidos ou API; remove caracteres de controle, normaliza espacos, limita tamanho (1000 chars) e garante `session_id` valido. |
| **Processamento de Linguagem Natural (PLN)** | `backend/src/Chatbot/NlpEngine.php` | Normalizacao PT-BR (remocao de acentos/minusculas), tokenizacao, classificacao de intencoes com pesos lexicais/frasais e extracao de entidades (modalidade, senioridade, categoria, salario/preco, IDs, skills, tipo de RPA). |
| **Gerenciamento de Dialogo** | `backend/src/Chatbot/DialogueManager.php` | Controla sessoes persistidas na tabela `chat_sessions`, mantendo memoria de contexto e fluxos multi-turno (*slot-filling*) como publicacao guiada de vaga (`create_item_wizard`) e cadastro guiado de servico (`create_service_wizard`). |
| **Execucao de Tarefas / Integracao com Back-End** | `backend/src/Chatbot/TaskExecutor.php` | Traduz intencoes e slots em operacoes SQL reais via PDO: busca filtrada de vagas (`items`), publicacao/exclusao de vagas, listagem/cadastro de servicos (`services`), listagem de empresas (`companies`), indicadores e disparo de RPA. |
| **Gerador de Linguagem Natural (Output)** | `backend/src/Chatbot/NlgEngine.php` | Produz respostas em portugues natural adaptadas ao sentimento/urgencia do usuario, combinando texto, cartoes estruturados (`cards`) e chips de acoes sugeridas (`suggestions`). |
| **Renderizacao Responsiva** | `frontend/src/components/ChatbotWidget.jsx` + `frontend/src/styles/index.css` | Widget flutuante no desktop, modo expandido para inspecao de cartoes/telemetria e tela cheia fluida (`100dvh`) em dispositivos moveis. Sincroniza automaticamente as telas CRUD apos mutacoes executadas pelo bot. |

---

## 2. Infraestrutura & Camadas de Interface

| Camada | Implementacao | Responsabilidade |
| :--- | :--- | :--- |
| **Interface do Usuario (Front-End)** | `ChatbotWidget.jsx` e `ArchitecturePanel.jsx` | Composer de texto, chips de sugestao rapida, renderizacao de cartoes de vagas/servicos/RPA e painel de telemetria em tempo real. |
| **Intermediario de Mensagem** | `backend/src/Chatbot/MessageBroker.php` | Padroniza envelopes de entrada (`inbound`) e saida (`outbound`) com `correlation_id`, canal, metadados de usuario e calculo exato de `latency_ms`. |
| **Intermediario de Bot / Controlador** | `backend/src/Chatbot/BotController.php` | Orquestra ponta a ponta todas as etapas do pipeline e expoe historico, reset de contexto e telemetria via `ChatbotController.php`. |
| **Banco de Dados e Registro** | `chat_sessions`, `chat_messages` e `rpa_jobs` (PDO SQLite/MySQL) | Persiste sessoes conversacionais, cada mensagem com intencao/confianca/sentimento/entidades/trace JSON e todos os protocolos de automacao RPA. |

---

## 3. Aspectos Avancados e Opcionais

### Orquestracao de Agente de IA (`AgentOrchestrator.php`)
Planeja a sequencia de passos do agente, roteando comandos operacionais para ferramentas deterministas do back-end PHP (`TaskExecutor` e `RpaEngine`). Quando `LLM_PROVIDER` e configurado no arquivo `backend/.env` como `gemini` ou `openai` (com a respectiva chave de API), consultas abertas fora do catalogo deterministico sao encaminhadas ao LLM via cURL, preservando fallback elegante 100% offline.

### Servicos Cognitivos (`CognitiveServices.php`)
- **Analise de Sentimento**: classifica entradas em `positivo`, `neutro` ou `negativo` com pontuacao `[-1.0, 1.0]`, ajustando empatia na geracao de resposta.
- **Deteccao de Urgencia**: identifica termos de prioridade alta (`urgente`, `agora`, `imediato`).
- **Extracao de Skills Tecnicas**: reconhece automaticamente tecnologias (`PHP`, `React`, `Selenium`, `SQL`, `Docker`, `Python`, etc.).
- **Pontuacao Cognitiva Anti-Spam (`scoreJobQuality`)**: avalia cada vaga de `0` a `100` considerando verificacao da empresa, transparencia salarial, qualidade da descricao e skills informadas.

### Integracao RPA (`RpaEngine.php`)
Fornece 4 rotinas RPA reais acionaveis tanto pelo Chatbot (ex.: *"auditar vagas RPA"*) quanto pelo painel **Central IA & RPA**:
1. **`audit_jobs`** — Recalcula o `quality_score` de todas as vagas e lista alertas anti-spam.
2. **`salary_transparency`** — Verifica consistencia de faixas salariais e corrige tetos ausentes/inconsistentes.
3. **`export_report`** — Compila relatorio executivo consolidado (vagas abertas, servicos ativos, empresas verificadas e media salarial).
4. **`onboarding_pack`** — Valida empresas pendentes com CNPJ e descricao completa, ativando o selo **Empresa Verificada** automaticamente.

---

## Fluxo de Dialogo Multi-Turno (Exemplo)

```mermaid
sequenceDiagram
    participant U as Usuario
    participant UI as ChatbotWidget (React)
    participant BC as BotController (PHP)
    participant DM as DialogueManager
    participant TE as TaskExecutor (PDO)

    U->>UI: "criar vaga"
    UI->>BC: POST /api/chatbot/message
    BC->>DM: resolveTurn (inicia create_item_wizard)
    DM-->>BC: prompt_slot (title)
    BC-->>UI: "Qual sera o titulo da vaga?"

    U->>UI: "Desenvolvedor Backend PHP Senior"
    UI->>BC: POST /api/chatbot/message
    BC->>DM: preenche slot title -> solicita work_model
    BC-->>UI: "Qual sera a modalidade?"

    U->>UI: "Remoto"
    UI->>BC: POST /api/chatbot/message
    BC->>DM: preenche slot work_model -> solicita salary_min
    BC-->>UI: "Qual o salario minimo mensal em R$?"

    U->>UI: "11500"
    UI->>BC: POST /api/chatbot/message
    BC->>DM: slots completos -> execute_task
    BC->>TE: INSERT INTO items (...)
    TE-->>BC: Vaga criada (#id)
    BC-->>UI: Resposta + Card da vaga + refresh_targets=["items","stats"]
```
