-- HalfWay2 - Schema SQLite
-- Plataforma filtrada de cadastro de empresas, divulgação de vagas (Itens),
-- serviços de recrutamento/carreira (Serviços) e Chatbot IA + RPA.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'recruiter', -- admin | recruiter | candidate
    headline TEXT DEFAULT '',
    company_id INTEGER NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS companies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    cnpj TEXT NOT NULL UNIQUE,
    sector TEXT NOT NULL,
    size TEXT NOT NULL DEFAULT 'Media', -- Startup | Pequena | Media | Grande
    city TEXT NOT NULL,
    state TEXT NOT NULL,
    website TEXT DEFAULT '',
    description TEXT NOT NULL,
    verified INTEGER NOT NULL DEFAULT 1, -- 1 = empresa verificada (filtro anti-spam)
    created_by INTEGER NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- CRUD (Itens): Vagas de Emprego divulgadas por empresas verificadas
CREATE TABLE IF NOT EXISTS items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    category TEXT NOT NULL, -- Engenharia | Produto | Dados | Design | Comercial | Operacoes
    work_model TEXT NOT NULL DEFAULT 'Remoto', -- Remoto | Hibrido | Presencial
    seniority TEXT NOT NULL DEFAULT 'Pleno', -- Estagio | Junior | Pleno | Senior | Especialista
    contract_type TEXT NOT NULL DEFAULT 'CLT', -- CLT | PJ | Estagio | Temporario
    salary_min REAL NOT NULL DEFAULT 0,
    salary_max REAL NOT NULL DEFAULT 0,
    location TEXT NOT NULL DEFAULT 'Brasil (Remoto)',
    skills TEXT NOT NULL DEFAULT '', -- lista separada por virgula
    description TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'aberta', -- aberta | pausada | encerrada
    quality_score INTEGER NOT NULL DEFAULT 90, -- pontuacao cognitiva anti-spam (0-100)
    created_by INTEGER NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- CRUD (Servicos): Servicos de Recrutamento, Divulgacao e Carreira
CREATE TABLE IF NOT EXISTS services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    company_id INTEGER NULL,
    name TEXT NOT NULL,
    category TEXT NOT NULL, -- Divulgacao | Triagem | Carreira | Verificacao | Headhunting
    provider_name TEXT NOT NULL,
    delivery_mode TEXT NOT NULL DEFAULT 'Online', -- Online | Hibrido | Presencial
    price REAL NOT NULL DEFAULT 0,
    duration_days INTEGER NOT NULL DEFAULT 7,
    sla_hours INTEGER NOT NULL DEFAULT 24,
    description TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'ativo', -- ativo | pausado | inativo
    created_by INTEGER NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Camada 2 (Banco de Dados e Registro): Sessoes e Historico do Chatbot IA
CREATE TABLE IF NOT EXISTS chat_sessions (
    id TEXT PRIMARY KEY,
    user_id INTEGER NULL,
    context_json TEXT NOT NULL DEFAULT '{}',
    active_flow TEXT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS chat_messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    session_id TEXT NOT NULL,
    correlation_id TEXT NOT NULL,
    sender TEXT NOT NULL, -- user | bot
    message TEXT NOT NULL,
    intent TEXT NULL,
    confidence REAL NULL,
    sentiment TEXT NULL,
    entities_json TEXT NOT NULL DEFAULT '{}',
    pipeline_trace_json TEXT NOT NULL DEFAULT '{}',
    latency_ms INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE
);

-- Camada 3 (Integracao RPA): Registro de execucoes de automacoes RPA
CREATE TABLE IF NOT EXISTS rpa_jobs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    workflow_key TEXT NOT NULL,
    workflow_name TEXT NOT NULL,
    triggered_by TEXT NOT NULL DEFAULT 'chatbot', -- chatbot | panel | api
    user_id INTEGER NULL,
    status TEXT NOT NULL DEFAULT 'concluido', -- pendente | executando | concluido | erro
    items_processed INTEGER NOT NULL DEFAULT 0,
    summary TEXT NOT NULL,
    result_json TEXT NOT NULL DEFAULT '{}',
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_items_company ON items(company_id);
CREATE INDEX IF NOT EXISTS idx_items_status ON items(status);
CREATE INDEX IF NOT EXISTS idx_services_category ON services(category);
CREATE INDEX IF NOT EXISTS idx_chat_messages_session ON chat_messages(session_id);
