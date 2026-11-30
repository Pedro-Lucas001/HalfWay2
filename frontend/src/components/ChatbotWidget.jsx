import React, { useEffect, useRef, useState } from 'react';
import {
  Bot,
  Send,
  X,
  Maximize2,
  Minimize2,
  RotateCcw,
  Sparkles,
} from 'lucide-react';
import { api } from '../services/api';

const SESSION_KEY = 'halfway2_chat_session';

function getOrCreateSessionId() {
  let id = sessionStorage.getItem(SESSION_KEY);
  if (!id) {
    id = `sess_${Math.random().toString(36).slice(2, 12)}`;
    sessionStorage.setItem(SESSION_KEY, id);
  }
  return id;
}

const INITIAL_BOT_MESSAGE = {
  id: 'welcome',
  sender: 'bot',
  text: 'Ola! Sou o Assistente IA HalfWay2. Posso filtrar vagas com transparencia salarial, criar vagas (itens) e servicos por dialogo guiado, listar empresas verificadas ou disparar robos RPA.',
  cards: [],
  suggestions: [
    'Listar vagas remotas',
    'Criar vaga',
    'Listar servicos',
    'Auditar vagas RPA',
    'Resumo do sistema',
  ],
  pipeline: null,
};

export default function ChatbotWidget({ onDataChanged, onNotify }) {
  const [open, setOpen] = useState(false);
  const [expanded, setExpanded] = useState(false);
  const [sessionId] = useState(getOrCreateSessionId);
  const [messages, setMessages] = useState([INITIAL_BOT_MESSAGE]);
  const [suggestions, setSuggestions] = useState(INITIAL_BOT_MESSAGE.suggestions);
  const [input, setInput] = useState('');
  const [sending, setSending] = useState(false);
  const endRef = useRef(null);

  useEffect(() => {
    if (open) {
      endRef.current?.scrollIntoView({ behavior: 'smooth' });
    }
  }, [messages, open]);

  const sendMessage = async (textToSend, inputType = 'text') => {
    const clean = textToSend.trim();
    if (!clean || sending) return;

    const userMsg = {
      id: `u_${Date.now()}`,
      sender: 'user',
      text: clean,
    };
    setMessages((prev) => [...prev, userMsg]);
    setInput('');
    setSending(true);

    try {
      const res = await api.sendChatMessage({
        session_id: sessionId,
        message: clean,
        channel: inputType === 'chip' ? 'quick_action' : 'web_chat',
        input_type: inputType,
      });

      const botMsg = {
        id: res.correlation_id || `b_${Date.now()}`,
        sender: 'bot',
        text: res.reply,
        cards: res.cards || [],
        pipeline: res.pipeline || null,
        latencyMs: res.latency_ms,
      };
      setMessages((prev) => [...prev, botMsg]);
      if (Array.isArray(res.suggestions) && res.suggestions.length > 0) {
        setSuggestions(res.suggestions);
      }
      if (Array.isArray(res.refresh_targets) && res.refresh_targets.length > 0) {
        onDataChanged();
      }
    } catch (err) {
      setMessages((prev) => [
        ...prev,
        {
          id: `err_${Date.now()}`,
          sender: 'bot',
          text: err.message || 'Ocorreu um erro ao comunicar com o controlador do chatbot.',
          cards: [],
        },
      ]);
      onNotify(err.message || 'Erro no chatbot.');
    } finally {
      setSending(false);
    }
  };

  const handleReset = async () => {
    try {
      await api.resetChatSession(sessionId);
    } catch {
      // ignora erro silenciosamente
    }
    setMessages([INITIAL_BOT_MESSAGE]);
    setSuggestions(INITIAL_BOT_MESSAGE.suggestions);
  };

  if (!open) {
    return (
      <button
        type="button"
        id="chatbot-toggle"
        className="chatbot-fab"
        onClick={() => setOpen(true)}
        aria-label="Abrir Assistente IA HalfWay2"
      >
        <Bot size={20} />
        <span>Assistente IA</span>
      </button>
    );
  }

  return (
    <aside
      className={`chatbot-drawer ${expanded ? 'expanded' : ''}`}
      id="chatbot-drawer"
      aria-label="Assistente IA HalfWay2"
    >
      <header className="chatbot-header">
        <div className="chatbot-header-title">
          <div className="brand-badge" style={{ width: 32, height: 32 }}>
            <Sparkles size={16} />
          </div>
          <div>
            <h3>Assistente IA HalfWay2</h3>
            <span>PLN • Dialogo Multi-Turno • RPA</span>
          </div>
        </div>

        <div className="chatbot-header-actions">
          <button
            type="button"
            id="chatbot-reset"
            className="icon-btn-dark"
            onClick={handleReset}
            title="Reiniciar dialogo"
          >
            <RotateCcw size={15} />
          </button>
          <button
            type="button"
            id="chatbot-expand"
            className="icon-btn-dark"
            onClick={() => setExpanded((e) => !e)}
            title={expanded ? 'Compactar' : 'Expandir'}
          >
            {expanded ? <Minimize2 size={15} /> : <Maximize2 size={15} />}
          </button>
          <button
            type="button"
            id="chatbot-close"
            className="icon-btn-dark"
            onClick={() => setOpen(false)}
            title="Fechar assistente"
          >
            <X size={16} />
          </button>
        </div>
      </header>

      <div className="chatbot-messages" id="chatbot-messages">
        {messages.map((msg) => (
          <div key={msg.id} className={`chat-bubble ${msg.sender}`}>
            <div>{msg.text}</div>

            {Array.isArray(msg.cards) && msg.cards.length > 0 && (
              <div className="chat-cards">
                {msg.cards.map((card, idx) => (
                  <div key={`${card.kind}-${card.id}-${idx}`} className="chat-mini-card">
                    <div className="chat-mini-card-top">
                      <span>{card.title}</span>
                      <span className="tag tag-brand">{card.badge}</span>
                    </div>
                    <div className="chat-mini-card-sub">{card.subtitle}</div>
                    <div className="chat-mini-card-meta">{card.meta}</div>
                  </div>
                ))}
              </div>
            )}

            {msg.pipeline && (
              <div className="chat-trace-pill">
                <span>PLN: {msg.pipeline.nlp?.intent}</span>
                <span>
                  Conf: {Math.round((msg.pipeline.nlp?.confidence || 0) * 100)}%
                </span>
                <span>Sent: {msg.pipeline.cognitive?.sentiment}</span>
                {msg.latencyMs && <span>{msg.latencyMs}ms</span>}
              </div>
            )}
          </div>
        ))}
        {sending && <div className="chat-bubble bot">Processando PLN e executando acao...</div>}
        <div ref={endRef} />
      </div>

      {suggestions.length > 0 && (
        <div className="chat-suggestions" id="chatbot-suggestions">
          {suggestions.map((chip) => (
            <button
              key={chip}
              type="button"
              className="suggestion-chip"
              onClick={() => sendMessage(chip, 'chip')}
            >
              {chip}
            </button>
          ))}
        </div>
      )}

      <form
        className="chatbot-composer"
        onSubmit={(e) => {
          e.preventDefault();
          sendMessage(input, 'text');
        }}
      >
        <input
          id="chatbot-input"
          type="text"
          className="input-control"
          placeholder="Pergunte sobre vagas, servicos ou digite 'criar vaga'..."
          value={input}
          onChange={(e) => setInput(e.target.value)}
          disabled={sending}
        />
        <button
          type="submit"
          id="chatbot-send"
          className="btn btn-primary btn-sm"
          disabled={sending || !input.trim()}
          aria-label="Enviar mensagem"
        >
          <Send size={15} />
        </button>
      </form>
    </aside>
  );
}
