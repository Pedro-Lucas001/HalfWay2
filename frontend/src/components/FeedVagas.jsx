import React, { useEffect, useState } from 'react';
import {
  Plus,
  Search,
  SlidersHorizontal,
  BadgeCheck,
  MapPin,
  Pencil,
  Trash2,
  X,
  RotateCcw,
} from 'lucide-react';
import { api, formatBRL } from '../services/api';

const EMPTY_FORM = {
  company_id: '',
  title: '',
  category: 'Engenharia',
  work_model: 'Remoto',
  seniority: 'Pleno',
  contract_type: 'CLT',
  salary_min: '8000',
  salary_max: '11000',
  location: 'Brasil (100% Remoto)',
  skills: 'PHP, React, SQL',
  description: '',
  status: 'aberta',
};

export default function FeedVagas({ companies, refreshKey, onDataChanged, onNotify }) {
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(true);
  const [filters, setFilters] = useState({
    search: '',
    work_model: '',
    seniority: '',
    category: '',
    status: '',
    min_salary: '',
    verified_only: false,
  });

  const [modalOpen, setModalOpen] = useState(false);
  const [editingId, setEditingId] = useState(null);
  const [form, setForm] = useState(EMPTY_FORM);
  const [formError, setFormError] = useState('');
  const [saving, setSaving] = useState(false);

  const loadItems = async (activeFilters = filters) => {
    setLoading(true);
    try {
      const res = await api.getItems({
        ...activeFilters,
        verified_only: activeFilters.verified_only ? '1' : '',
      });
      setItems(res.items || []);
    } catch (err) {
      onNotify(err.message || 'Erro ao carregar vagas.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadItems(filters);
  }, [refreshKey, filters.work_model, filters.seniority, filters.category, filters.status, filters.verified_only]);

  const handleSearchSubmit = (e) => {
    e.preventDefault();
    loadItems(filters);
  };

  const resetFilters = () => {
    const clean = {
      search: '',
      work_model: '',
      seniority: '',
      category: '',
      status: '',
      min_salary: '',
      verified_only: false,
    };
    setFilters(clean);
    loadItems(clean);
  };

  const openCreateModal = () => {
    setEditingId(null);
    setForm({
      ...EMPTY_FORM,
      company_id: companies[0]?.id ? String(companies[0].id) : '',
    });
    setFormError('');
    setModalOpen(true);
  };

  const openEditModal = (item) => {
    setEditingId(item.id);
    setForm({
      company_id: String(item.company_id),
      title: item.title,
      category: item.category,
      work_model: item.work_model,
      seniority: item.seniority,
      contract_type: item.contract_type,
      salary_min: String(item.salary_min),
      salary_max: String(item.salary_max),
      location: item.location,
      skills: item.skills,
      description: item.description,
      status: item.status,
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
        company_id: Number(form.company_id),
        salary_min: Number(form.salary_min || 0),
        salary_max: Number(form.salary_max || 0),
      };
      if (editingId) {
        await api.updateItem(editingId, payload);
        onNotify('Vaga (item) atualizada com sucesso!');
      } else {
        await api.createItem(payload);
        onNotify('Nova vaga (item) publicada no feed filtrado!');
      }
      setModalOpen(false);
      await loadItems(filters);
      onDataChanged();
    } catch (err) {
      setFormError(err.message || 'Erro ao salvar vaga.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (item) => {
    try {
      await api.deleteItem(item.id);
      onNotify(`Vaga "${item.title}" removida.`);
      await loadItems(filters);
      onDataChanged();
    } catch (err) {
      onNotify(err.message || 'Erro ao excluir vaga.');
    }
  };

  return (
    <section aria-labelledby="vagas-heading">
      <div className="page-header">
        <div>
          <h1 id="vagas-heading">Feed Filtrado de Vagas (Itens)</h1>
          <p>
            Oportunidades publicadas por empresas cadastradas, com transparencia salarial obrigatoria
            e filtro anti-spam cognitivo.
          </p>
        </div>
        <button type="button" id="btn-new-item" className="btn btn-primary" onClick={openCreateModal}>
          <Plus size={17} />
          <span>Publicar Nova Vaga</span>
        </button>
      </div>

      <div className="feed-layout">
        <aside className="filter-rail" aria-label="Filtros avancados de vagas">
          <div className="filter-rail-header">
            <h2>
              <SlidersHorizontal size={16} />
              Filtros Inteligentes
            </h2>
            <button
              type="button"
              id="btn-reset-item-filters"
              className="btn btn-ghost btn-sm"
              onClick={resetFilters}
              title="Limpar filtros"
            >
              <RotateCcw size={14} />
              Limpar
            </button>
          </div>

          <div className="form-group">
            <label className="checkbox-row" htmlFor="filter-verified-only">
              <input
                id="filter-verified-only"
                type="checkbox"
                checked={filters.verified_only}
                onChange={(e) => setFilters((f) => ({ ...f, verified_only: e.target.checked }))}
              />
              <span>Apenas empresas verificadas</span>
            </label>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="filter-work-model">
              Modalidade
            </label>
            <select
              id="filter-work-model"
              className="select-control"
              value={filters.work_model}
              onChange={(e) => setFilters((f) => ({ ...f, work_model: e.target.value }))}
            >
              <option value="">Todas as modalidades</option>
              <option value="Remoto">Remoto</option>
              <option value="Hibrido">Hibrido</option>
              <option value="Presencial">Presencial</option>
            </select>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="filter-seniority">
              Senioridade
            </label>
            <select
              id="filter-seniority"
              className="select-control"
              value={filters.seniority}
              onChange={(e) => setFilters((f) => ({ ...f, seniority: e.target.value }))}
            >
              <option value="">Todas as senioridades</option>
              <option value="Estagio">Estagio</option>
              <option value="Junior">Junior</option>
              <option value="Pleno">Pleno</option>
              <option value="Senior">Senior</option>
              <option value="Especialista">Especialista</option>
            </select>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="filter-category">
              Area / Categoria
            </label>
            <select
              id="filter-category"
              className="select-control"
              value={filters.category}
              onChange={(e) => setFilters((f) => ({ ...f, category: e.target.value }))}
            >
              <option value="">Todas as areas</option>
              <option value="Engenharia">Engenharia</option>
              <option value="Produto">Produto</option>
              <option value="Dados">Dados</option>
              <option value="Design">Design</option>
              <option value="Comercial">Comercial</option>
              <option value="Operacoes">Operacoes</option>
            </select>
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="filter-min-salary">
              Salario minimo desejado (R$)
            </label>
            <input
              id="filter-min-salary"
              type="number"
              min="0"
              step="500"
              className="input-control"
              placeholder="Ex.: 8000"
              value={filters.min_salary}
              onChange={(e) => setFilters((f) => ({ ...f, min_salary: e.target.value }))}
            />
          </div>

          <button
            type="button"
            id="btn-apply-salary-filter"
            className="btn btn-secondary btn-full btn-sm"
            onClick={() => loadItems(filters)}
          >
            Aplicar faixa salarial
          </button>
        </aside>

        <div className="feed-stream">
          <form className="toolbar-inline" onSubmit={handleSearchSubmit}>
            <div className="search-box">
              <Search size={16} />
              <input
                id="search-items-input"
                type="text"
                className="input-control"
                placeholder="Buscar por cargo, skill (PHP, React, Selenium) ou empresa..."
                value={filters.search}
                onChange={(e) => setFilters((f) => ({ ...f, search: e.target.value }))}
              />
            </div>
            <select
              id="filter-item-status"
              className="select-control"
              style={{ width: 'auto', minWidth: 145 }}
              value={filters.status}
              onChange={(e) => setFilters((f) => ({ ...f, status: e.target.value }))}
            >
              <option value="">Todos status</option>
              <option value="aberta">Abertas</option>
              <option value="pausada">Pausadas</option>
              <option value="encerrada">Encerradas</option>
            </select>
            <button type="submit" id="btn-search-items" className="btn btn-primary btn-sm">
              Filtrar
            </button>
          </form>

          {loading ? (
            <div className="empty-state">Carregando feed filtrado de vagas...</div>
          ) : items.length === 0 ? (
            <div className="empty-state" id="empty-items-state">
              Nenhuma vaga encontrada com os filtros selecionados.
            </div>
          ) : (
            items.map((item) => {
              const skillList = String(item.skills || '')
                .split(',')
                .map((s) => s.trim())
                .filter(Boolean);

              return (
                <article
                  key={item.id}
                  className="entity-card"
                  data-item-id={item.id}
                  id={`item-card-${item.id}`}
                >
                  <div className="card-top">
                    <div>
                      <div className="company-line">
                        <span>{item.company_name}</span>
                        {Number(item.company_verified) === 1 ? (
                          <span className="tag tag-emerald">
                            <BadgeCheck size={13} />
                            Empresa Verificada
                          </span>
                        ) : (
                          <span className="tag tag-amber">Verificacao Pendente</span>
                        )}
                        <span className="tag">#{item.id}</span>
                      </div>
                      <h3 className="card-title">{item.title}</h3>
                      <div className="meta-row">
                        <span className="tag tag-brand">{item.work_model}</span>
                        <span className="tag">{item.seniority}</span>
                        <span className="tag">{item.contract_type}</span>
                        <span className="tag">{item.category}</span>
                        <span className="tag">
                          <MapPin size={12} />
                          {item.location}
                        </span>
                      </div>
                    </div>

                    <div className="salary-highlight">
                      {formatBRL(item.salary_min)} – {formatBRL(item.salary_max)}
                    </div>
                  </div>

                  <p className="card-desc">{item.description}</p>

                  {skillList.length > 0 && (
                    <div className="skills-row">
                      {skillList.map((sk) => (
                        <span key={sk} className="skill-chip">
                          {sk}
                        </span>
                      ))}
                    </div>
                  )}

                  <div className="card-footer">
                    <div className="meta-row">
                      <span
                        className={`tag ${
                          item.status === 'aberta'
                            ? 'tag-emerald'
                            : item.status === 'pausada'
                              ? 'tag-amber'
                              : 'tag-rose'
                        }`}
                      >
                        Status: {item.status}
                      </span>
                      <span className="tag">Indice Cognitivo: {item.quality_score}/100</span>
                    </div>

                    <div className="card-actions">
                      <button
                        type="button"
                        className="btn btn-secondary btn-sm btn-edit-item"
                        id={`btn-edit-item-${item.id}`}
                        onClick={() => openEditModal(item)}
                      >
                        <Pencil size={14} />
                        Editar
                      </button>
                      <button
                        type="button"
                        className="btn btn-danger btn-sm btn-delete-item"
                        id={`btn-delete-item-${item.id}`}
                        onClick={() => handleDelete(item)}
                      >
                        <Trash2 size={14} />
                        Excluir
                      </button>
                    </div>
                  </div>
                </article>
              );
            })
          )}
        </div>
      </div>

      {modalOpen && (
        <div className="modal-backdrop" role="dialog" aria-modal="true" id="item-modal">
          <div className="modal-panel">
            <div className="modal-header">
              <h2>{editingId ? 'Editar Vaga (Item)' : 'Publicar Nova Vaga (Item)'}</h2>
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

            <form onSubmit={handleSave} id="item-form">
              <div className="form-group">
                <label className="form-label" htmlFor="item-title">
                  Titulo da vaga
                </label>
                <input
                  id="item-title"
                  type="text"
                  className="input-control"
                  placeholder="Ex.: Engenheiro(a) de Software PHP & React"
                  value={form.title}
                  onChange={(e) => setForm({ ...form, title: e.target.value })}
                  required
                />
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="item-company">
                    Empresa anunciante
                  </label>
                  <select
                    id="item-company"
                    className="select-control"
                    value={form.company_id}
                    onChange={(e) => setForm({ ...form, company_id: e.target.value })}
                    required
                  >
                    {companies.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.name} {Number(c.verified) === 1 ? '(Verificada)' : ''}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="item-category">
                    Area / Categoria
                  </label>
                  <select
                    id="item-category"
                    className="select-control"
                    value={form.category}
                    onChange={(e) => setForm({ ...form, category: e.target.value })}
                  >
                    <option value="Engenharia">Engenharia</option>
                    <option value="Produto">Produto</option>
                    <option value="Dados">Dados</option>
                    <option value="Design">Design</option>
                    <option value="Comercial">Comercial</option>
                    <option value="Operacoes">Operacoes</option>
                  </select>
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="item-work-model">
                    Modalidade
                  </label>
                  <select
                    id="item-work-model"
                    className="select-control"
                    value={form.work_model}
                    onChange={(e) => setForm({ ...form, work_model: e.target.value })}
                  >
                    <option value="Remoto">Remoto</option>
                    <option value="Hibrido">Hibrido</option>
                    <option value="Presencial">Presencial</option>
                  </select>
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="item-seniority">
                    Senioridade
                  </label>
                  <select
                    id="item-seniority"
                    className="select-control"
                    value={form.seniority}
                    onChange={(e) => setForm({ ...form, seniority: e.target.value })}
                  >
                    <option value="Estagio">Estagio</option>
                    <option value="Junior">Junior</option>
                    <option value="Pleno">Pleno</option>
                    <option value="Senior">Senior</option>
                    <option value="Especialista">Especialista</option>
                  </select>
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="item-salary-min">
                    Salario minimo (R$)
                  </label>
                  <input
                    id="item-salary-min"
                    type="number"
                    min="0"
                    className="input-control"
                    value={form.salary_min}
                    onChange={(e) => setForm({ ...form, salary_min: e.target.value })}
                    required
                  />
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="item-salary-max">
                    Salario maximo (R$)
                  </label>
                  <input
                    id="item-salary-max"
                    type="number"
                    min="0"
                    className="input-control"
                    value={form.salary_max}
                    onChange={(e) => setForm({ ...form, salary_max: e.target.value })}
                    required
                  />
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="item-contract">
                    Regime
                  </label>
                  <select
                    id="item-contract"
                    className="select-control"
                    value={form.contract_type}
                    onChange={(e) => setForm({ ...form, contract_type: e.target.value })}
                  >
                    <option value="CLT">CLT</option>
                    <option value="PJ">PJ</option>
                    <option value="Estagio">Estagio</option>
                    <option value="Temporario">Temporario</option>
                  </select>
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="item-status">
                    Status
                  </label>
                  <select
                    id="item-status"
                    className="select-control"
                    value={form.status}
                    onChange={(e) => setForm({ ...form, status: e.target.value })}
                  >
                    <option value="aberta">Aberta</option>
                    <option value="pausada">Pausada</option>
                    <option value="encerrada">Encerrada</option>
                  </select>
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="item-location">
                    Localizacao
                  </label>
                  <input
                    id="item-location"
                    type="text"
                    className="input-control"
                    value={form.location}
                    onChange={(e) => setForm({ ...form, location: e.target.value })}
                  />
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="item-skills">
                    Skills (separadas por virgula)
                  </label>
                  <input
                    id="item-skills"
                    type="text"
                    className="input-control"
                    value={form.skills}
                    onChange={(e) => setForm({ ...form, skills: e.target.value })}
                  />
                </div>
              </div>

              <div className="form-group">
                <label className="form-label" htmlFor="item-description">
                  Descricao detalhada da oportunidade
                </label>
                <textarea
                  id="item-description"
                  className="textarea-control"
                  placeholder="Descreva responsabilidades, stack tecnica e beneficios..."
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
                <button type="submit" id="btn-save-item" className="btn btn-primary" disabled={saving}>
                  {saving ? 'Salvando...' : editingId ? 'Salvar Alteracoes' : 'Publicar Vaga'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </section>
  );
}
