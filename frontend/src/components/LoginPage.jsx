import React, { useState } from 'react';
import {
  ShieldCheck,
  SlidersHorizontal,
  Bot,
  Eye,
  EyeOff,
  LogIn,
  UserPlus,
  AlertCircle,
} from 'lucide-react';
import { api } from '../services/api';

export default function LoginPage({ onAuthenticated }) {
  const [mode, setMode] = useState('login'); // login | register
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [role, setRole] = useState('recruiter');
  const [headline, setHeadline] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const fillDemo = () => {
    setMode('login');
    setEmail('admin@halfway2.com.br');
    setPassword('HalfWay@2026');
    setError('');
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const result =
        mode === 'login'
          ? await api.login({ email, password })
          : await api.register({ name, email, password, role, headline });
      onAuthenticated(result.token, result.user);
    } catch (err) {
      setError(err.message || 'Nao foi possivel autenticar.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <main className="auth-page" id="auth-page">
      <section className="auth-hero" aria-label="Apresentacao da plataforma HalfWay2">
        <div className="auth-hero-content">
          <div className="brand-mark">
            <span className="brand-badge">H2</span>
            <span>HalfWay2</span>
          </div>

          <h1>Divulgacao de vagas corporativas, sem ruido nem spam.</h1>
          <p className="auth-hero-lead">
            Uma rede profissional melhorada e filtrada para empresas verificadas publicarem vagas
            com transparencia salarial, oferecerem servicos de recrutamento e automatizarem a
            curadoria com IA + RPA.
          </p>

          <div className="auth-pillars">
            <div className="auth-pillar">
              <div className="auth-pillar-icon">
                <ShieldCheck size={18} />
              </div>
              <div>
                <h3>Empresas verificadas e filtro anti-spam</h3>
                <p>
                  Cada vaga recebe pontuacao cognitiva de qualidade baseada em transparencia
                  salarial, skills claras e validacao de CNPJ.
                </p>
              </div>
            </div>

            <div className="auth-pillar">
              <div className="auth-pillar-icon">
                <SlidersHorizontal size={18} />
              </div>
              <div>
                <h3>Gestao unificada de Vagas (Itens) e Servicos</h3>
                <p>
                  CRUD completo para oportunidades de carreira, empresas parceiras e catalogo de
                  servicos de recrutamento e mentoria.
                </p>
              </div>
            </div>

            <div className="auth-pillar">
              <div className="auth-pillar-icon">
                <Bot size={18} />
              </div>
              <div>
                <h3>Controle por Chatbot IA + Integracao RPA</h3>
                <p>
                  Busque, publique e audite vagas por linguagem natural com motor PLN em PHP,
                  gerenciamento de dialogo multi-turno e robos RPA.
                </p>
              </div>
            </div>
          </div>
        </div>

        <footer className="auth-hero-footer">
          <span>Backend PHP 8 + PDO (SQLite/MySQL)</span>
          <span>Frontend React + JS + HTML</span>
          <span>Suite E2E Selenium WebDriver</span>
        </footer>
      </section>

      <section className="auth-form-panel">
        <div className="auth-card">
          <div className="auth-tabs" role="tablist">
            <button
              type="button"
              id="tab-login"
              role="tab"
              aria-selected={mode === 'login'}
              className={`auth-tab ${mode === 'login' ? 'active' : ''}`}
              onClick={() => {
                setMode('login');
                setError('');
              }}
            >
              Entrar
            </button>
            <button
              type="button"
              id="tab-register"
              role="tab"
              aria-selected={mode === 'register'}
              className={`auth-tab ${mode === 'register' ? 'active' : ''}`}
              onClick={() => {
                setMode('register');
                setError('');
              }}
            >
              Criar Conta
            </button>
          </div>

          <h2>{mode === 'login' ? 'Acesse sua conta HalfWay2' : 'Cadastre-se no HalfWay2'}</h2>
          <p className="auth-subtitle">
            {mode === 'login'
              ? 'Entre com seu e-mail e senha para gerenciar empresas, vagas, servicos e o assistente IA.'
              : 'Crie seu acesso como recrutador ou profissional em segundos.'}
          </p>

          {error && (
            <div className="alert alert-error" id="auth-error" role="alert">
              <AlertCircle size={16} />
              <span>{error}</span>
            </div>
          )}

          <form onSubmit={handleSubmit} id="auth-form" noValidate>
            {mode === 'register' && (
              <>
                <div className="form-group">
                  <label className="form-label" htmlFor="register-name">
                    Nome completo
                  </label>
                  <input
                    id="register-name"
                    type="text"
                    className="input-control"
                    placeholder="Ex.: Joao Pedro Silva"
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    required
                  />
                </div>

                <div className="form-row">
                  <div className="form-group">
                    <label className="form-label" htmlFor="register-role">
                      Perfil
                    </label>
                    <select
                      id="register-role"
                      className="select-control"
                      value={role}
                      onChange={(e) => setRole(e.target.value)}
                    >
                      <option value="recruiter">Empresa / Recrutador</option>
                      <option value="candidate">Profissional / Candidato</option>
                    </select>
                  </div>

                  <div className="form-group">
                    <label className="form-label" htmlFor="register-headline">
                      Cargo / Titulo
                    </label>
                    <input
                      id="register-headline"
                      type="text"
                      className="input-control"
                      placeholder="Ex.: Tech Recruiter"
                      value={headline}
                      onChange={(e) => setHeadline(e.target.value)}
                    />
                  </div>
                </div>
              </>
            )}

            <div className="form-group">
              <label className="form-label" htmlFor="login-email">
                E-mail corporativo ou pessoal
              </label>
              <input
                id="login-email"
                type="email"
                className="input-control"
                placeholder="nome@empresa.com.br"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                autoComplete="email"
                required
              />
            </div>

            <div className="form-group">
              <label className="form-label" htmlFor="login-password">
                Senha
              </label>
              <div className="password-field">
                <input
                  id="login-password"
                  type={showPassword ? 'text' : 'password'}
                  className="input-control"
                  placeholder="Digite sua senha"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
                  required
                />
                <button
                  type="button"
                  id="toggle-password-visibility"
                  className="password-toggle"
                  onClick={() => setShowPassword((prev) => !prev)}
                  aria-label={showPassword ? 'Ocultar senha' : 'Mostrar senha'}
                >
                  {showPassword ? <EyeOff size={17} /> : <Eye size={17} />}
                </button>
              </div>
            </div>

            <button
              type="submit"
              id="login-submit"
              className="btn btn-primary btn-full"
              disabled={loading}
            >
              {mode === 'login' ? <LogIn size={17} /> : <UserPlus size={17} />}
              <span>
                {loading
                  ? 'Autenticando...'
                  : mode === 'login'
                    ? 'Entrar na Plataforma'
                    : 'Criar Conta e Entrar'}
              </span>
            </button>
          </form>

          <div className="demo-credentials">
            <div className="demo-credentials-header">
              <span>Credenciais de demonstracao</span>
              <button
                type="button"
                id="btn-fill-demo"
                className="demo-fill-btn"
                onClick={fillDemo}
              >
                Preencher rapido
              </button>
            </div>
            <div>
              <strong>E-mail:</strong> admin@halfway2.com.br &nbsp;|&nbsp; <strong>Senha:</strong>{' '}
              HalfWay@2026
            </div>
          </div>
        </div>
      </section>
    </main>
  );
}
