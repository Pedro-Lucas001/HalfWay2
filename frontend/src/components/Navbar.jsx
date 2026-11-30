import React from 'react';
import { Briefcase, Sparkles, Building2, Cpu, LogOut } from 'lucide-react';

const TABS = [
  { id: 'vagas', label: 'Vagas (Itens)', icon: Briefcase },
  { id: 'servicos', label: 'Servicos', icon: Sparkles },
  { id: 'empresas', label: 'Empresas', icon: Building2 },
  { id: 'ia', label: 'Central IA & RPA', icon: Cpu },
];

export default function Navbar({ activeTab, onChangeTab, user, onLogout }) {
  const initials = (user?.name || 'H2')
    .split(' ')
    .slice(0, 2)
    .map((p) => p[0])
    .join('')
    .toUpperCase();

  return (
    <header className="topbar">
      <div className="topbar-inner">
        <div className="topbar-left">
          <div className="topbar-brand">
            <span className="brand-badge">H2</span>
            <span>HalfWay2</span>
          </div>

          <nav className="topbar-nav" aria-label="Navegacao principal">
            {TABS.map(({ id, label, icon: Icon }) => (
              <button
                key={id}
                type="button"
                id={`nav-${id}`}
                className={`nav-item ${activeTab === id ? 'active' : ''}`}
                onClick={() => onChangeTab(id)}
              >
                <Icon size={16} />
                <span>{label}</span>
              </button>
            ))}
          </nav>
        </div>

        <div className="topbar-user">
          <div className="user-chip" id="user-profile-chip">
            <div className="user-avatar" aria-hidden="true">
              {initials}
            </div>
            <div className="user-meta">
              <strong>{user?.name}</strong>
              <span>{user?.company_name || user?.headline || user?.role}</span>
            </div>
          </div>

          <button
            type="button"
            id="btn-logout"
            className="btn btn-secondary btn-sm"
            onClick={onLogout}
            title="Sair da conta"
          >
            <LogOut size={15} />
            <span>Sair</span>
          </button>
        </div>
      </div>
    </header>
  );
}
