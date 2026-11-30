-- HalfWay2 - Schema MySQL / MariaDB (XAMPP / WAMP / Producao)
-- Execute este script no phpMyAdmin ou CLI MySQL:
--   mysql -u root -p < database/schema_mysql.sql

CREATE DATABASE IF NOT EXISTS halfway2
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE halfway2;

CREATE TABLE IF NOT EXISTS companies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    cnpj VARCHAR(20) NOT NULL UNIQUE,
    sector VARCHAR(100) NOT NULL,
    size VARCHAR(30) NOT NULL DEFAULT 'Media',
    city VARCHAR(100) NOT NULL,
    state VARCHAR(10) NOT NULL,
    website VARCHAR(255) DEFAULT '',
    description TEXT NOT NULL,
    verified TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'recruiter',
    headline VARCHAR(255) DEFAULT '',
    company_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- CRUD (Itens): Vagas de Emprego
CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(80) NOT NULL,
    work_model VARCHAR(30) NOT NULL DEFAULT 'Remoto',
    seniority VARCHAR(40) NOT NULL DEFAULT 'Pleno',
    contract_type VARCHAR(30) NOT NULL DEFAULT 'CLT',
    salary_min DECIMAL(10,2) NOT NULL DEFAULT 0,
    salary_max DECIMAL(10,2) NOT NULL DEFAULT 0,
    location VARCHAR(150) NOT NULL DEFAULT 'Brasil (Remoto)',
    skills VARCHAR(500) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'aberta',
    quality_score INT NOT NULL DEFAULT 90,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_items_company (company_id),
    INDEX idx_items_status (status),
    CONSTRAINT fk_items_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_items_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- CRUD (Servicos): Servicos de Recrutamento e Carreira
CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NULL,
    name VARCHAR(180) NOT NULL,
    category VARCHAR(80) NOT NULL,
    provider_name VARCHAR(150) NOT NULL,
    delivery_mode VARCHAR(30) NOT NULL DEFAULT 'Online',
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    duration_days INT NOT NULL DEFAULT 7,
    sla_hours INT NOT NULL DEFAULT 24,
    description TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'ativo',
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_services_category (category),
    CONSTRAINT fk_services_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL,
    CONSTRAINT fk_services_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Camada 2: Registro de Conversas do Chatbot IA
CREATE TABLE IF NOT EXISTS chat_sessions (
    id VARCHAR(80) PRIMARY KEY,
    user_id INT NULL,
    context_json LONGTEXT NOT NULL,
    active_flow VARCHAR(80) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_chat_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(80) NOT NULL,
    correlation_id VARCHAR(80) NOT NULL,
    sender VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    intent VARCHAR(80) NULL,
    confidence DECIMAL(5,4) NULL,
    sentiment VARCHAR(30) NULL,
    entities_json LONGTEXT NOT NULL,
    pipeline_trace_json LONGTEXT NOT NULL,
    latency_ms INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_chat_messages_session (session_id),
    CONSTRAINT fk_chat_messages_session FOREIGN KEY (session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Camada 3: Integracao RPA
CREATE TABLE IF NOT EXISTS rpa_jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    workflow_key VARCHAR(80) NOT NULL,
    workflow_name VARCHAR(160) NOT NULL,
    triggered_by VARCHAR(40) NOT NULL DEFAULT 'chatbot',
    user_id INT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'concluido',
    items_processed INT NOT NULL DEFAULT 0,
    summary TEXT NOT NULL,
    result_json LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rpa_jobs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
