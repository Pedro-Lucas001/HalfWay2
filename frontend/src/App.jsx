import React, { useCallback, useEffect, useState } from 'react';
import { CheckCircle2 } from 'lucide-react';
import {
  api,
  clearSession,
  getStoredToken,
  getStoredUser,
  saveSession,
} from './services/api';
import LoginPage from './components/LoginPage';
import Navbar from './components/Navbar';
import FeedVagas from './components/FeedVagas';
import ServicesManager from './components/ServicesManager';
import CompaniesManager from './components/CompaniesManager';
import ArchitecturePanel from './components/ArchitecturePanel';
import ChatbotWidget from './components/ChatbotWidget';

export default function App() {
  const [user, setUser] = useState(getStoredUser);
  const [authChecked, setAuthChecked] = useState(false);
  const [activeTab, setActiveTab] = useState('vagas');
  const [companies, setCompanies] = useState([]);
  const [stats, setStats] = useState(null);
  const [refreshKey, setRefreshKey] = useState(0);
  const [toast, setToast] = useState('');

  const notify = useCallback((message) => {
    setToast(message);
    window.clearTimeout(window.__hw2ToastTimer);
    window.__hw2ToastTimer = window.setTimeout(() => setToast(''), 3600);
  }, []);

  const loadSharedData = useCallback(async () => {
    try {
      const [compRes, statsRes] = await Promise.all([api.getCompanies(), api.getStats()]);
      setCompanies(compRes.companies || []);
      setStats(statsRes);
    } catch {
      // erro tratado nas views especificas
    }
  }, []);

  useEffect(() => {
    let active = true;
    const token = getStoredToken();
    if (!token) {
      setAuthChecked(true);
      return undefined;
    }
    api
      .me()
      .then((res) => {
        if (!active || !getStoredToken()) return;
        setUser(res.user);
        saveSession(token, res.user);
      })
      .catch(() => {
        if (!active) return;
        clearSession();
        setUser(null);
      })
      .finally(() => {
        if (active) setAuthChecked(true);
      });
    return () => {
      active = false;
    };
  }, []);

  useEffect(() => {
    if (user) {
      loadSharedData();
    }
  }, [user, refreshKey, loadSharedData]);

  const handleAuthenticated = (token, authenticatedUser) => {
    saveSession(token, authenticatedUser);
    setUser(authenticatedUser);
    setActiveTab('vagas');
    notify(`Bem-vindo(a), ${authenticatedUser.name}!`);
  };

  const handleLogout = () => {
    clearSession();
    setUser(null);
    setActiveTab('vagas');
  };

  const triggerGlobalRefresh = useCallback(() => {
    setRefreshKey((k) => k + 1);
  }, []);

  if (!authChecked) {
    return (
      <div className="empty-state" style={{ margin: '60px auto', maxWidth: 420 }}>
        Verificando sessao HalfWay2...
      </div>
    );
  }

  if (!user) {
    return <LoginPage onAuthenticated={handleAuthenticated} />;
  }

  return (
    <div className="app-shell" id="app-shell">
      <Navbar
        activeTab={activeTab}
        onChangeTab={setActiveTab}
        user={user}
        onLogout={handleLogout}
      />

      {toast && (
        <div className="toast-banner" id="toast-notification" role="status">
          <CheckCircle2 size={16} color="#34d399" />
          <span>{toast}</span>
        </div>
      )}

      <main className="main-container">
        {stats && (
          <section className="metrics-strip" aria-label="Indicadores gerais do HalfWay2">
            <div className="metric-card">
              <div className="metric-label">Vagas (Itens) Abertas</div>
              <div className="metric-value" id="metric-items-open">
                {stats.items_open} / {stats.items_total}
              </div>
              <div className="metric-sub">{stats.items_remote} vagas 100% remotas</div>
            </div>

            <div className="metric-card">
              <div className="metric-label">Empresas Verificadas</div>
              <div className="metric-value" id="metric-companies-verified">
                {stats.companies_verified} / {stats.companies_total}
              </div>
              <div className="metric-sub">Cadastro validado anti-spam</div>
            </div>

            <div className="metric-card">
              <div className="metric-label">Servicos Ativos</div>
              <div className="metric-value" id="metric-services-active">
                {stats.services_active} / {stats.services_total}
              </div>
              <div className="metric-sub">Recrutamento, triagem e carreira</div>
            </div>

            <div className="metric-card">
              <div className="metric-label">Qualidade Media (IA)</div>
              <div className="metric-value" id="metric-avg-quality">
                {stats.avg_quality_score}/100
              </div>
              <div className="metric-sub">{stats.rpa_jobs_total} execucao(oes) RPA</div>
            </div>
          </section>
        )}

        {activeTab === 'vagas' && (
          <FeedVagas
            companies={companies}
            refreshKey={refreshKey}
            onDataChanged={triggerGlobalRefresh}
            onNotify={notify}
          />
        )}

        {activeTab === 'servicos' && (
          <ServicesManager
            companies={companies}
            refreshKey={refreshKey}
            onDataChanged={triggerGlobalRefresh}
            onNotify={notify}
          />
        )}

        {activeTab === 'empresas' && (
          <CompaniesManager
            companies={companies}
            onDataChanged={triggerGlobalRefresh}
            onNotify={notify}
          />
        )}

        {activeTab === 'ia' && (
          <ArchitecturePanel
            refreshKey={refreshKey}
            onDataChanged={triggerGlobalRefresh}
            onNotify={notify}
          />
        )}
      </main>

      <ChatbotWidget onDataChanged={triggerGlobalRefresh} onNotify={notify} />
    </div>
  );
}
