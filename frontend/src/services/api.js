const API_BASE = import.meta.env.VITE_API_BASE || '/api';

const TOKEN_KEY = 'halfway2_token';
const USER_KEY = 'halfway2_user';

export function getStoredToken() {
  return localStorage.getItem(TOKEN_KEY);
}

export function getStoredUser() {
  try {
    const raw = localStorage.getItem(USER_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

export function saveSession(token, user) {
  localStorage.setItem(TOKEN_KEY, token);
  localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function clearSession() {
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
}

async function request(path, options = {}) {
  const token = getStoredToken();
  const headers = {
    'Content-Type': 'application/json',
    ...(options.headers || {}),
  };
  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    headers,
  });

  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const err = new Error(data.error || `Erro HTTP ${response.status}`);
    err.status = response.status;
    err.payload = data;
    throw err;
  }
  return data;
}

export const api = {
  // Autenticacao
  login: (payload) => request('/auth/login', { method: 'POST', body: JSON.stringify(payload) }),
  register: (payload) => request('/auth/register', { method: 'POST', body: JSON.stringify(payload) }),
  me: () => request('/auth/me'),

  // Estatisticas
  getStats: () => request('/stats'),

  // Empresas
  getCompanies: (params = {}) => {
    const qs = new URLSearchParams(params).toString();
    return request(`/companies${qs ? `?${qs}` : ''}`);
  },
  createCompany: (payload) => request('/companies', { method: 'POST', body: JSON.stringify(payload) }),
  updateCompany: (id, payload) => request(`/companies/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  deleteCompany: (id) => request(`/companies/${id}`, { method: 'DELETE' }),

  // CRUD (Itens): Vagas
  getItems: (params = {}) => {
    const filtered = Object.fromEntries(
      Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined && v !== false)
    );
    const qs = new URLSearchParams(filtered).toString();
    return request(`/items${qs ? `?${qs}` : ''}`);
  },
  createItem: (payload) => request('/items', { method: 'POST', body: JSON.stringify(payload) }),
  updateItem: (id, payload) => request(`/items/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  deleteItem: (id) => request(`/items/${id}`, { method: 'DELETE' }),

  // CRUD (Servicos): Recrutamento & Carreira
  getServices: (params = {}) => {
    const filtered = Object.fromEntries(
      Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined)
    );
    const qs = new URLSearchParams(filtered).toString();
    return request(`/services${qs ? `?${qs}` : ''}`);
  },
  createService: (payload) => request('/services', { method: 'POST', body: JSON.stringify(payload) }),
  updateService: (id, payload) => request(`/services/${id}`, { method: 'PUT', body: JSON.stringify(payload) }),
  deleteService: (id) => request(`/services/${id}`, { method: 'DELETE' }),

  // Chatbot IA & RPA
  sendChatMessage: (payload) => request('/chatbot/message', { method: 'POST', body: JSON.stringify(payload) }),
  getChatHistory: (sessionId) => request(`/chatbot/history?session_id=${encodeURIComponent(sessionId)}`),
  resetChatSession: (sessionId) => request('/chatbot/reset', { method: 'POST', body: JSON.stringify({ session_id: sessionId }) }),
  getChatbotTelemetry: () => request('/chatbot/telemetry'),
  triggerRpa: (workflowKey) => request('/chatbot/rpa', { method: 'POST', body: JSON.stringify({ workflow_key: workflowKey }) }),
};

export function formatBRL(value) {
  return Number(value || 0).toLocaleString('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    maximumFractionDigits: 0,
  });
}

export function formatBRLCents(value) {
  return Number(value || 0).toLocaleString('pt-BR', {
    style: 'currency',
    currency: 'BRL',
    minimumFractionDigits: 2,
  });
}
