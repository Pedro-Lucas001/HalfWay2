import React, { useEffect, useState } from 'react';
import { Play, RefreshCw, Bot, Layers, Activity } from 'lucide-react';
import { api } from '../services/api';

export default function ArchitecturePanel({ refreshKey, onDataChanged, onNotify }) {
  const [telemetry, setTelemetry] = useState(null);
  const [loading, setLoading] = useState(true);
  const [runningKey, setRunningKey] = useState('');

  const loadTelemetry = async () => {
    setLoading(true);
    try {
      const data = await api.getChatbotTelemetry();
      setTelemetry(data);
    } catch (err) {
      onNotify(err.message || 'Erro ao carregar telemetria da IA.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadTelemetry();
  }, [refreshKey]);

  const handleRunRpa = async (workflowKey) => {
    setRunningKey(workflowKey);
    try {
      const res = await api.triggerRpa(workflowKey);
      onNotify(res.job?.summary || 'Rotina RPA executada com sucesso!');
      await loadTelemetry();
      onDataChanged();
    } catch (err) {
      onNotify(err.message || 'Erro ao executar RPA.');
    } finally {
      setRunningKey('');
    }
  };

  const layers = telemetry?.architecture?.layers || {};
  const catalog = telemetry?.rpa_catalog || [];
  const rpaJobs = telemetry?.rpa_jobs || [];
  const logs = telemetry?.logs || [];

  return (
    <section aria-labelledby="ia-heading">
      <div className="page-header">
        <div>
          <h1 id="ia-heading">Central de Arquitetura I.A., Chatbot & RPA</h1>
          <p>
            Visao operacional das 3 camadas do Chatbot IA (PLN, Dialogo, Orquestracao, Servicos
            Cognitivos e Automacoes RPA) com registro auditavel em banco de dados.
          </p>
        </div>
        <button
          type="button"
          id="btn-refresh-telemetry"
          className="btn btn-secondary"
          onClick={loadTelemetry}
        >
          <RefreshCw size={15} />
          <span>Atualizar Telemetria</span>
        </button>
      </div>

      {loading && !telemetry ? (
        <div className="empty-state">Carregando camadas de arquitetura e logs...</div>
      ) : (
        <>
          <div className="arch-grid">
            {Object.entries(layers).map(([layerName, components]) => (
              <div key={layerName} className="arch-layer-card">
                <h3>
                  <Layers size={15} style={{ verticalAlign: 'middle', marginRight: 6 }} />
                  {layerName}
                </h3>
                <ul>
                  {components.map((item) => (
                    <li key={item}>{item}</li>
                  ))}
                </ul>
              </div>
            ))}
          </div>

          <div style={{ marginBottom: 24 }}>
            <h2 style={{ fontSize: '1.15rem', marginBottom: 12 }}>
              <Bot size={18} style={{ verticalAlign: 'middle', marginRight: 6 }} />
              Automacoes RPA Executaveis (Integracao Back-End)
            </h2>

            <div className="cards-grid-2">
              {catalog.map((wf) => (
                <div key={wf.key} className="entity-card">
                  <div className="card-top">
                    <div>
                      <span className="tag tag-brand" style={{ marginBottom: 8 }}>
                        Workflow: {wf.key}
                      </span>
                      <h3 className="card-title">{wf.name}</h3>
                    </div>
                  </div>
                  <p className="card-desc">{wf.description}</p>
                  <div className="card-footer">
                    <span className="tag">
                      Motor: {telemetry?.architecture?.llm_provider || 'local'} • DB:{' '}
                      {telemetry?.architecture?.db_driver || 'sqlite'}
                    </span>
                    <button
                      type="button"
                      id={`btn-rpa-${wf.key}`}
                      className="btn btn-primary btn-sm"
                      disabled={runningKey === wf.key}
                      onClick={() => handleRunRpa(wf.key)}
                    >
                      <Play size={14} />
                      <span>{runningKey === wf.key ? 'Executando...' : 'Executar RPA'}</span>
                    </button>
                  </div>
                </div>
              ))}
            </div>
          </div>

          <div style={{ marginBottom: 24 }}>
            <h2 style={{ fontSize: '1.15rem', marginBottom: 12 }}>
              <Activity size={18} style={{ verticalAlign: 'middle', marginRight: 6 }} />
              Historico de Execucoes RPA ({rpaJobs.length})
            </h2>
            <div className="data-table-wrap">
              <table className="data-table" id="rpa-jobs-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Workflow RPA</th>
                    <th>Origem</th>
                    <th>Registros</th>
                    <th>Resumo</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  {rpaJobs.length === 0 ? (
                    <tr>
                      <td colSpan={6} style={{ textAlign: 'center', color: 'var(--ink-muted)' }}>
                        Nenhuma automacao RPA executada ainda. Clique em "Executar RPA" ou peca ao
                        Chatbot.
                      </td>
                    </tr>
                  ) : (
                    rpaJobs.map((j) => (
                      <tr key={j.id}>
                        <td>#{j.id}</td>
                        <td>
                          <strong>{j.workflow_name}</strong>
                        </td>
                        <td>{j.triggered_by}</td>
                        <td>{j.items_processed}</td>
                        <td>{j.summary}</td>
                        <td>
                          <span className="tag tag-emerald">{j.status}</span>
                        </td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>

          <div>
            <h2 style={{ fontSize: '1.15rem', marginBottom: 12 }}>
              Registro de Auditoria PLN & Sentimento (ultimas mensagens)
            </h2>
            <div className="data-table-wrap">
              <table className="data-table" id="chat-audit-table">
                <thead>
                  <tr>
                    <th>Correlation ID</th>
                    <th>Remetente</th>
                    <th>Intencao (PLN)</th>
                    <th>Confianca</th>
                    <th>Sentimento</th>
                    <th>Latencia</th>
                    <th>Mensagem</th>
                  </tr>
                </thead>
                <tbody>
                  {logs.length === 0 ? (
                    <tr>
                      <td colSpan={7} style={{ textAlign: 'center', color: 'var(--ink-muted)' }}>
                        Abra o Assistente IA no canto inferior direito para iniciar uma conversa
                        auditada.
                      </td>
                    </tr>
                  ) : (
                    logs.map((log) => (
                      <tr key={log.id}>
                        <td>
                          <code>{log.correlation_id}</code>
                        </td>
                        <td>{log.sender}</td>
                        <td>{log.intent || '-'}</td>
                        <td>
                          {log.confidence ? `${Math.round(Number(log.confidence) * 100)}%` : '-'}
                        </td>
                        <td>{log.sentiment || '-'}</td>
                        <td>{log.latency_ms ? `${log.latency_ms}ms` : '-'}</td>
                        <td>{String(log.message || '').slice(0, 80)}</td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </>
      )}
    </section>
  );
}
