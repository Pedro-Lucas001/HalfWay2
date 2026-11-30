# Documentacao do Teste Automatizado — Selenium WebDriver (HalfWay2)

## 1. Objetivo
Validar de forma automatizada e ponta a ponta (E2E) os requisitos funcionais, nao funcionais e de integracao do sistema **HalfWay2** (Back-End PHP 8 + PDO e Front-End React/JavaScript/HTML), assegurando o correto funcionamento da autenticacao, dos CRUDs de **Itens (Vagas)**, **Servicos** e **Empresas**, do **Chatbot de I.A.** (PLN, Dialogo Multi-Turno e Integracao Back-End), das **Automacoes RPA** e da **Renderizacao Responsiva**.

---

## 2. Ambiente e Ferramentas de Teste

| Item | Especificacao |
| :--- | :--- |
| **Framework de Automacao** | Selenium WebDriver `4.53.0` (Python 3.12 + `unittest`) |
| **Navegador / Driver** | Google Chrome (modo `--headless=new`) + ChromeDriver |
| **Back-End sob Teste** | PHP `8.3.6` (API REST + PDO SQLite/MySQL) em `http://127.0.0.1:8000` |
| **Front-End sob Teste** | React 18 + Vite em `http://127.0.0.1:5173` |
| **Arquivo da Suite** | `tests/selenium/test_halfway2.py` |
| **Script de Execucao** | `tests/selenium/run_tests.sh` |
| **Estrategia de Seletores** | IDs semanticos unicos (`By.ID`) e atributos `data-*` com esperas explicitas (`WebDriverWait` + `expected_conditions`) |

---

## 3. Matriz de Rastreabilidade (Requisitos x Casos de Teste)

| Requisito do Projeto Integrador | Casos de Teste |
| :--- | :--- |
| Tela de Login e Senha (validacao de erro, acesso e logout) | CT01, CT02, CT10 |
| CRUD de Itens (Vagas) + Filtros Anti-Spam | CT03, CT04 |
| CRUD de Servicos (Recrutamento & Carreira) | CT05 |
| Cadastro de Empresas Verificadas (Dominio HalfWay2) | CT06 |
| I.A. Controle por Chatbot — PLN, Dialogo Multi-Turno e Integracao Back-End | CT07, CT08 |
| I.A. Avancada — Servicos Cognitivos, Auditoria BD e Integracao RPA | CT09 |
| Aparência do Sistema & Renderizacao Responsiva (Desktop + Mobile) | CT02, CT10 |

---

## 4. Casos de Teste Detalhados

### CT01 — Login com Credenciais Invalidas (`test_01_login_invalido`)
- **Pre-condicao**: Usuario nao autenticado na tela de login (`#auth-page`).
- **Passos**:
  1. Preencher `#login-email` com `invalido@halfway2.com.br`.
  2. Preencher `#login-password` com `SenhaErrada123`.
  3. Clicar em `#login-submit`.
- **Resultado Esperado**: API retorna HTTP `401`, alerta `#auth-error` e exibido com mensagem de credenciais invalidas e o acesso ao painel permanece bloqueado.
- **Status**: **APROVADO (OK)**

### CT02 — Login Valido e Carregamento de Indicadores (`test_02_login_valido_e_kpis`)
- **Passos**:
  1. Preencher `#login-email` com `admin@halfway2.com.br` e `#login-password` com `HalfWay@2026`.
  2. Clicar em `#login-submit`.
  3. Aguardar renderizacao de `#app-shell`, `#user-profile-chip` e `#metric-items-open`.
- **Resultado Esperado**: Sessao autenticada com token HMAC-SHA256, exibicao do perfil `Marina Azevedo` e KPIs carregados do banco de dados PHP.
- **Status**: **APROVADO (OK)**

### CT03 — Filtros Avancados Anti-Spam no Feed de Vagas (`test_03_filtros_avancados_vagas`)
- **Passos**:
  1. Ativar checkbox `#filter-verified-only` (*Apenas empresas verificadas*).
  2. Selecionar `Remoto` em `#filter-work-model`.
  3. Verificar todos os cartoes `article[data-item-id]` retornados e clicar em `#btn-reset-item-filters`.
- **Resultado Esperado**: Apenas vagas de empresas com selo `Empresa Verificada` e modalidade `Remoto` permanecem no feed.
- **Status**: **APROVADO (OK)**

### CT04 — CRUD Completo de Itens / Vagas (`test_04_crud_itens_vagas`)
- **Passos**:
  1. **Create**: Clicar em `#btn-new-item`, preencher titulo unico (`#item-title`) e descricao (`#item-description`), clicar em `#btn-save-item`.
  2. **Read**: Verificar que o novo cartao aparece no feed com seu `data-item-id`.
  3. **Update**: Clicar em `#btn-edit-item-{id}`, alterar o titulo adicionando `Atualizado`, salvar e confirmar atualizacao imediata.
  4. **Delete**: Clicar em `#btn-delete-item-{id}` e confirmar remocao do DOM e do banco.
- **Resultado Esperado**: Todas as 4 operacoes CRUD persistem no banco via API PHP e refletem instantaneamente no React.
- **Status**: **APROVADO (OK)**

### CT05 — CRUD Completo de Servicos (`test_05_crud_servicos`)
- **Passos**:
  1. Navegar para `#nav-servicos`.
  2. **Create**: Clicar em `#btn-new-service`, informar nome, preco `620` e descricao, clicar em `#btn-save-service`.
  3. **Read**: Confirmar presenca do cartao `article[data-service-id]` no catalogo.
  4. **Update**: Clicar em `#btn-edit-service-{id}`, atualizar o nome com sufixo `Pro` e salvar.
  5. **Delete**: Clicar em `#btn-delete-service-{id}` e validar remocao.
- **Resultado Esperado**: Ciclo completo Create/Read/Update/Delete de Servicos concluido sem falhas.
- **Status**: **APROVADO (OK)**

### CT06 — Cadastro, Listagem e Exclusao de Empresa (`test_06_crud_empresas`)
- **Passos**:
  1. Navegar para `#nav-empresas` e clicar em `#btn-new-company`.
  2. Preencher razao social, CNPJ unico e descricao; salvar em `#btn-save-company`.
  3. Confirmar exibicao no diretorio e excluir o registro de teste em `#btn-delete-company-{id}`.
- **Resultado Esperado**: Empresa criada, exibida com selo de verificacao e removida com integridade.
- **Status**: **APROVADO (OK)**

### CT07 & CT08 — Chatbot IA: PLN + Gerenciamento de Dialogo Multi-Turno + Back-End (`test_07_chatbot_pln_e_dialogo_multiturno`)
- **Passos**:
  1. Abrir o assistente em `#chatbot-toggle`.
  2. Enviar `"Listar vagas remotas"` em `#chatbot-input` -> validar classificacao `PLN: list_items`.
  3. Iniciar fluxo multi-turno enviando `"criar vaga"` -> responder titulo -> responder `"Remoto"` -> responder `"11500"`.
  4. Validar resposta `"publicada com sucesso"` com card estruturado e sincronizacao imediata no Feed de Vagas.
  5. Remover a vaga criada para manter a base higienizada.
- **Resultado Esperado**: O Chatbot interpreta linguagem natural, conduz slot-filling multi-turno e persiste uma vaga real no banco de dados PHP.
- **Status**: **APROVADO (OK)**

### CT09 — Central IA & RPA + Tabelas de Auditoria (`test_08_central_ia_rpa_e_auditoria`)
- **Passos**:
  1. Navegar para `#nav-ia`.
  2. Acionar o robo RPA `Auditoria Cognitiva Anti-Spam de Vagas` clicando em `#btn-rpa-audit_jobs`.
  3. Validar novo registro na tabela `#rpa-jobs-table` e auditoria PLN (`list_items`) em `#chat-audit-table`.
- **Resultado Esperado**: Rotina RPA executa sobre todas as vagas, recalcula `quality_score` e grava trilha de auditoria no banco.
- **Status**: **APROVADO (OK)**

### CT10 — Responsividade Mobile e Logout Seguro (`test_09_responsividade_mobile_e_logout`)
- **Passos**:
  1. Redimensionar viewport para `390x844` (perfil smartphone).
  2. Abrir o Chatbot (`#chatbot-toggle`) e verificar que `#chatbot-drawer` ocupa largura responsiva (>= `360px`).
  3. Fechar o drawer, restaurar viewport desktop (`1366x900`) e clicar em `#btn-logout`.
- **Resultado Esperado**: Interface e Chatbot se adaptam ao mobile sem quebra de layout e o logout limpa a sessao redirecionando para `#auth-page`.
- **Status**: **APROVADO (OK)**

---

## 5. Resultado Consolidado da Ultima Execucao

Execucao realizada em ambiente Linux com Chrome Headless + PHP 8.3.6 + React/Vite:

```text
test_01_login_invalido ... ok
test_02_login_valido_e_kpis ... ok
test_03_filtros_avancados_vagas ... ok
test_04_crud_itens_vagas ... ok
test_05_crud_servicos ... ok
test_06_crud_empresas ... ok
test_07_chatbot_pln_e_dialogo_multiturno ... ok
test_08_central_ia_rpa_e_auditoria ... ok
test_09_responsividade_mobile_e_logout ... ok

----------------------------------------------------------------------
Ran 9 tests in 32.550s

OK
```

- **Total de metodos executados**: 9 (cobrindo CT01 a CT10)
- **Aprovados**: 9 (100%)
- **Falhas / Erros**: 0

---

## 6. Como Reproduzir os Testes

1. Certifique-se de que o Back-End PHP (`127.0.0.1:8000`) e o Front-End React (`127.0.0.1:5173`) estao rodando.
2. Instale a dependencia Python:
   ```bash
   pip install -r tests/selenium/requirements.txt
   ```
3. Execute a suite em modo headless (padrao) ou com navegador visivel:
   ```bash
   # Headless (CI / terminal)
   bash tests/selenium/run_tests.sh

   # Navegador visivel para apresentacao ao vivo
   HEADLESS=0 bash tests/selenium/run_tests.sh

   # Opcional: salvar capturas de tela das evidencias
   SCREENSHOT_DIR=./evidencias bash tests/selenium/run_tests.sh
   ```
