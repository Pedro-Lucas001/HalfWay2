import React, { useEffect, useState } from 'react';
import { Plus, Search, Clock, CalendarDays, Pencil, Trash2, X } from 'lucide-react';
import { api, formatBRLCents } from '../services/api';

const EMPTY_SERVICE = {
  company_id: '',
  name: '',
  category: 'Divulgacao',
  provider_name: 'HalfWay2 Corporate',
  delivery_mode: 'Online',
  price: '450',
  duration_days: '15',
  sla_hours: '24',
  description: '',
  status: 'ativo',
};

export default function ServicesManager({ companies, refreshKey, onDataChanged, onNotify }) {
  const [services, setServices] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [category, setCategory] = useState('');
  const [status, setStatus] = useState('');

  const [modalOpen, setModalOpen] = useState(false);
  const [editingId, setEditingId] = useState(null);
  const [form, setForm] = useState(EMPTY_SERVICE);
  const [formError, setFormError] = useState('');
  const [saving, setSaving] = useState(false);

  const loadServices = async (overrides = {}) => {
    setLoading(true);
    try {
      const res = await api.getServices({
        search: overrides.search ?? search,
        category: overrides.category ?? category,
        status: overrides.status ?? status,
      });
      setServices(res.services || []);
    } catch (err) {
      onNotify(err.message || 'Erro ao carregar servicos.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadServices();
  }, [refreshKey, category, status]);

  const openCreate = () => {
    setEditingId(null);
    setForm(EMPTY_SERVICE);
    setFormError('');
    setModalOpen(true);
  };

  const openEdit = (svc) => {
    setEditingId(svc.id);
    setForm({
      company_id: svc.company_id ? String(svc.company_id) : '',
      name: svc.name,
      category: svc.category,
      provider_name: svc.provider_name,
      delivery_mode: svc.delivery_mode,
      price: String(svc.price),
      duration_days: String(svc.duration_days),
      sla_hours: String(svc.sla_hours),
      description: svc.description,
      status: svc.status,
    });
    setFormError('');
    setModalOpen(true);
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setFormError('');
    setSaving(true);
    try {
      const payload = {
        ...form,
        company_id: form.company_id ? Number(form.company_id) : null,
        price: Number(form.price || 0),
        duration_days: Number(form.duration_days || 7),
        sla_hours: Number(form.sla_hours || 24),
      };
      if (editingId) {
        await api.updateService(editingId, payload);
        onNotify('Servico atualizado com sucesso!');
      } else {
        await api.createService(payload);
        onNotify('Novo servico cadastrado com sucesso!');
      }
      setModalOpen(false);
      await loadServices();
      onDataChanged();
    } catch (err) {
      setFormError(err.message || 'Erro ao salvar servico.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (svc) => {
    try {
      await api.deleteService(svc.id);
      onNotify(`Servico "${svc.name}" removido.`);
      await loadServices();
      onDataChanged();
    } catch (err) {
      onNotify(err.message || 'Erro ao remover servico.');
    }
  };

  return (
    <section aria-labelledby="servicos-heading">
      <div className="page-header">
        <div>
          <h1 id="servicos-heading">Catalogo de Servicos (Recrutamento & Carreira)</h1>
          <p>
            Gerencie servicos de impulsionamento de vagas, verificacao corporativa, triagem tecnica e
            mentoria profissional.
          </p>
        </div>
        <button type="button" id="btn-new-service" className="btn btn-primary" onClick={openCreate}>
          <Plus size={17} />
          <span>Cadastrar Novo Servico</span>
        </button>
      </div>

      <form
        className="toolbar-inline"
        style={{ marginBottom: 18 }}
        onSubmit={(e) => {
          e.preventDefault();
          loadServices();
        }}
      >
        <div className="search-box">
          <Search size={16} />
          <input
            id="search-services-input"
            type="text"
            className="input-control"
            placeholder="Buscar servico por nome, prestador ou descricao..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>

        <select
          id="filter-service-category"
          className="select-control"
          style={{ width: 'auto', minWidth: 165 }}
          value={category}
          onChange={(e) => setCategory(e.target.value)}
        >
          <option value="">Todas categorias</option>
          <option value="Divulgacao">Divulgacao</option>
          <option value="Verificacao">Verificacao</option>
          <option value="Triagem">Triagem</option>
          <option value="Carreira">Carreira</option>
          <option value="Headhunting">Headhunting</option>
        </select>

        <select
          id="filter-service-status"
          className="select-control"
          style={{ width: 'auto', minWidth: 135 }}
          value={status}
          onChange={(e) => setStatus(e.target.value)}
        >
          <option value="">Todos status</option>
          <option value="ativo">Ativo</option>
          <option value="pausado">Pausado</option>
          <option value="inativo">Inativo</option>
        </select>

        <button type="submit" id="btn-search-services" className="btn btn-primary btn-sm">
          Filtrar
        </button>
      </form>

      {loading ? (
        <div className="empty-state">Carregando catalogo de servicos...</div>
      ) : services.length === 0 ? (
        <div className="empty-state">Nenhum servico encontrado.</div>
      ) : (
        <div className="cards-grid-2">
          {services.map((svc) => (
            <article
              key={svc.id}
              className="entity-card"
              data-service-id={svc.id}
              id={`service-card-${svc.id}`}
            >
              <div className="card-top">
                <div>
                  <div className="company-line">
                    <span>{svc.provider_name}</span>
                    <span className="tag tag-brand">{svc.category}</span>
                    <span className="tag">{svc.delivery_mode}</span>
                  </div>
                  <h3 className="card-title">{svc.name}</h3>
                </div>

                <div className="salary-highlight">{formatBRLCents(svc.price)}</div>
              </div>

              <p className="card-desc">{svc.description}</p>

              <div className="meta-row" style={{ marginBottom: 14 }}>
                <span className="tag">
                  <CalendarDays size={12} />
                  Vigencia: {svc.duration_days} dias
                </span>
                <span className="tag">
                  <Clock size={12} />
                  SLA: {svc.sla_hours}h
                </span>
                {svc.company_name && <span className="tag">Empresa: {svc.company_name}</span>}
              </div>

              <div className="card-footer">
                <span
                  className={`tag ${
                    svc.status === 'ativo'
                      ? 'tag-emerald'
                      : svc.status === 'pausado'
                        ? 'tag-amber'
                        : 'tag-rose'
                  }`}
                >
                  Status: {svc.status}
                </span>

                <div className="card-actions">
                  <button
                    type="button"
                    className="btn btn-secondary btn-sm btn-edit-service"
                    id={`btn-edit-service-${svc.id}`}
                    onClick={() => openEdit(svc)}
                  >
                    <Pencil size={14} />
                    Editar
                  </button>
                  <button
                    type="button"
                    className="btn btn-danger btn-sm btn-delete-service"
                    id={`btn-delete-service-${svc.id}`}
                    onClick={() => handleDelete(svc)}
                  >
                    <Trash2 size={14} />
                    Excluir
                  </button>
                </div>
              </div>
            </article>
          ))}
        </div>
      )}

      {modalOpen && (
        <div className="modal-backdrop" role="dialog" aria-modal="true" id="service-modal">
          <div className="modal-panel">
            <div className="modal-header">
              <h2>{editingId ? 'Editar Servico' : 'Cadastrar Novo Servico'}</h2>
              <button
                type="button"
                className="btn btn-ghost btn-sm"
                onClick={() => setModalOpen(false)}
                aria-label="Fechar modal"
              >
                <X size={18} />
              </button>
            </div>

            {formError && <div className="alert alert-error">{formError}</div>}

            <form onSubmit={handleSave} id="service-form">
              <div className="form-group">
                <label className="form-label" htmlFor="service-name">
                  Nome do servico
                </label>
                <input
                  id="service-name"
                  type="text"
                  className="input-control"
                  placeholder="Ex.: Revisao Tecnica de Curriculo e GitHub"
                  value={form.name}
                  onChange={(e) => setForm({ ...form, name: e.target.value })}
                  required
                />
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="service-category">
                    Categoria
                  </label>
                  <select
                    id="service-category"
                    className="select-control"
                    value={form.category}
                    onChange={(e) => setForm({ ...form, category: e.target.value })}
                  >
                    <option value="Divulgacao">Divulgacao</option>
                    <option value="Verificacao">Verificacao</option>
                    <option value="Triagem">Triagem</option>
                    <option value="Carreira">Carreira</option>
                    <option value="Headhunting">Headhunting</option>
                  </select>
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="service-provider">
                    Prestador / Responsavel
                  </label>
                  <input
                    id="service-provider"
                    type="text"
                    className="input-control"
                    value={form.provider_name}
                    onChange={(e) => setForm({ ...form, provider_name: e.target.value })}
                    required
                  />
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="service-price">
                    Valor (R$)
                  </label>
                  <input
                    id="service-price"
                    type="number"
                    min="0"
                    step="0.01"
                    className="input-control"
                    value={form.price}
                    onChange={(e) => setForm({ ...form, price: e.target.value })}
                    required
                  />
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="service-delivery">
                    Modalidade de entrega
                  </label>
                  <select
                    id="service-delivery"
                    className="select-control"
                    value={form.delivery_mode}
                    onChange={(e) => setForm({ ...form, delivery_mode: e.target.value })}
                  >
                    <option value="Online">Online</option>
                    <option value="Hibrido">Hibrido</option>
                    <option value="Presencial">Presencial</option>
                  </select>
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="service-duration">
                    Duracao (dias)
                  </label>
                  <input
                    id="service-duration"
                    type="number"
                    min="1"
                    className="input-control"
                    value={form.duration_days}
                    onChange={(e) => setForm({ ...form, duration_days: e.target.value })}
                  />
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="service-sla">
                    SLA de atendimento (horas)
                  </label>
                  <input
                    id="service-sla"
                    type="number"
                    min="1"
                    className="input-control"
                    value={form.sla_hours}
                    onChange={(e) => setForm({ ...form, sla_hours: e.target.value })}
                  />
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="service-company">
                    Empresa vinculada (opcional)
                  </label>
                  <select
                    id="service-company"
                    className="select-control"
                    value={form.company_id}
                    onChange={(e) => setForm({ ...form, company_id: e.target.value })}
                  >
                    <option value="">Plataforma HalfWay2 (Geral)</option>
                    {companies.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="service-status">
                    Status
                  </label>
                  <select
                    id="service-status"
                    className="select-control"
                    value={form.status}
                    onChange={(e) => setForm({ ...form, status: e.target.value })}
                  >
                    <option value="ativo">Ativo</option>
                    <option value="pausado">Pausado</option>
                    <option value="inativo">Inativo</option>
                  </select>
                </div>
              </div>

              <div className="form-group">
                <label className="form-label" htmlFor="service-description">
                  Descricao do servico
                </label>
                <textarea
                  id="service-description"
                  className="textarea-control"
                  placeholder="Detalhe entregaveis, escopo e diferenciais..."
                  value={form.description}
                  onChange={(e) => setForm({ ...form, description: e.target.value })}
                  required
                />
              </div>

              <div className="modal-footer">
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={() => setModalOpen(false)}
                >
                  Cancelar
                </button>
                <button
                  type="submit"
                  id="btn-save-service"
                  className="btn btn-primary"
                  disabled={saving}
                >
                  {saving ? 'Salvando...' : editingId ? 'Salvar Alteracoes' : 'Cadastrar Servico'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </section>
  );
}
