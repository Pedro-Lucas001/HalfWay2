import React, { useState } from 'react';
import { Plus, BadgeCheck, Globe, MapPin, Pencil, Trash2, X } from 'lucide-react';
import { api } from '../services/api';

const EMPTY_COMPANY = {
  name: '',
  cnpj: '',
  sector: 'Tecnologia & Software',
  size: 'Media',
  city: 'Sao Paulo',
  state: 'SP',
  website: '',
  description: '',
  verified: true,
};

export default function CompaniesManager({ companies, onDataChanged, onNotify }) {
  const [modalOpen, setModalOpen] = useState(false);
  const [editingId, setEditingId] = useState(null);
  const [form, setForm] = useState(EMPTY_COMPANY);
  const [error, setError] = useState('');
  const [saving, setSaving] = useState(false);

  const openCreate = () => {
    setEditingId(null);
    setForm(EMPTY_COMPANY);
    setError('');
    setModalOpen(true);
  };

  const openEdit = (comp) => {
    setEditingId(comp.id);
    setForm({
      name: comp.name,
      cnpj: comp.cnpj,
      sector: comp.sector,
      size: comp.size,
      city: comp.city,
      state: comp.state,
      website: comp.website || '',
      description: comp.description,
      verified: Number(comp.verified) === 1,
    });
    setError('');
    setModalOpen(true);
  };

  const handleSave = async (e) => {
    e.preventDefault();
    setError('');
    setSaving(true);
    try {
      if (editingId) {
        await api.updateCompany(editingId, form);
        onNotify('Cadastro da empresa atualizado!');
      } else {
        await api.createCompany(form);
        onNotify('Nova empresa cadastrada na rede HalfWay2!');
      }
      setModalOpen(false);
      onDataChanged();
    } catch (err) {
      setError(err.message || 'Erro ao salvar empresa.');
    } finally {
      setSaving(false);
    }
  };

  const handleDelete = async (comp) => {
    try {
      await api.deleteCompany(comp.id);
      onNotify(`Empresa "${comp.name}" removida.`);
      onDataChanged();
    } catch (err) {
      onNotify(err.message || 'Erro ao remover empresa.');
    }
  };

  return (
    <section aria-labelledby="empresas-heading">
      <div className="page-header">
        <div>
          <h1 id="empresas-heading">Empresas Cadastradas</h1>
          <p>
            Diretorio corporativo do HalfWay2. Empresas verificadas recebem destaque no feed filtrado
            e maior pontuacao cognitiva em suas vagas.
          </p>
        </div>
        <button type="button" id="btn-new-company" className="btn btn-primary" onClick={openCreate}>
          <Plus size={17} />
          <span>Cadastrar Empresa</span>
        </button>
      </div>

      <div className="cards-grid-2">
        {companies.map((c) => (
          <article key={c.id} className="entity-card" id={`company-card-${c.id}`}>
            <div className="card-top">
              <div>
                <div className="company-line">
                  <span className="tag tag-brand">{c.sector}</span>
                  <span className="tag">Porte {c.size}</span>
                  {Number(c.verified) === 1 ? (
                    <span className="tag tag-emerald">
                      <BadgeCheck size={13} />
                      Verificada
                    </span>
                  ) : (
                    <span className="tag tag-amber">Pendente</span>
                  )}
                </div>
                <h3 className="card-title">{c.name}</h3>
              </div>

              <span className="tag">{c.jobs_open || 0} vaga(s) aberta(s)</span>
            </div>

            <p className="card-desc">{c.description}</p>

            <div className="meta-row" style={{ marginBottom: 14 }}>
              <span className="tag">CNPJ: {c.cnpj}</span>
              <span className="tag">
                <MapPin size={12} />
                {c.city}, {c.state}
              </span>
              {c.website && (
                <a href={c.website} target="_blank" rel="noreferrer" className="tag tag-brand">
                  <Globe size={12} />
                  Website
                </a>
              )}
            </div>

            <div className="card-footer">
              <span className="tag">Total de vagas: {c.jobs_total || 0}</span>
              <div className="card-actions">
                <button
                  type="button"
                  className="btn btn-secondary btn-sm"
                  id={`btn-edit-company-${c.id}`}
                  onClick={() => openEdit(c)}
                >
                  <Pencil size={14} />
                  Editar
                </button>
                <button
                  type="button"
                  className="btn btn-danger btn-sm"
                  id={`btn-delete-company-${c.id}`}
                  onClick={() => handleDelete(c)}
                >
                  <Trash2 size={14} />
                  Excluir
                </button>
              </div>
            </div>
          </article>
        ))}
      </div>

      {modalOpen && (
        <div className="modal-backdrop" role="dialog" aria-modal="true" id="company-modal">
          <div className="modal-panel">
            <div className="modal-header">
              <h2>{editingId ? 'Editar Empresa' : 'Cadastrar Nova Empresa'}</h2>
              <button
                type="button"
                className="btn btn-ghost btn-sm"
                onClick={() => setModalOpen(false)}
                aria-label="Fechar modal"
              >
                <X size={18} />
              </button>
            </div>

            {error && <div className="alert alert-error">{error}</div>}

            <form onSubmit={handleSave} id="company-form">
              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="company-name">
                    Razao Social / Nome
                  </label>
                  <input
                    id="company-name"
                    type="text"
                    className="input-control"
                    placeholder="Ex.: Horizonte Tech S.A."
                    value={form.name}
                    onChange={(e) => setForm({ ...form, name: e.target.value })}
                    required
                  />
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="company-cnpj">
                    CNPJ
                  </label>
                  <input
                    id="company-cnpj"
                    type="text"
                    className="input-control"
                    placeholder="00.000.000/0001-00"
                    value={form.cnpj}
                    onChange={(e) => setForm({ ...form, cnpj: e.target.value })}
                    required
                  />
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="company-sector">
                    Setor de atuacao
                  </label>
                  <input
                    id="company-sector"
                    type="text"
                    className="input-control"
                    value={form.sector}
                    onChange={(e) => setForm({ ...form, sector: e.target.value })}
                  />
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="company-size">
                    Porte
                  </label>
                  <select
                    id="company-size"
                    className="select-control"
                    value={form.size}
                    onChange={(e) => setForm({ ...form, size: e.target.value })}
                  >
                    <option value="Startup">Startup</option>
                    <option value="Pequena">Pequena</option>
                    <option value="Media">Media</option>
                    <option value="Grande">Grande</option>
                  </select>
                </div>
              </div>

              <div className="form-row">
                <div className="form-group">
                  <label className="form-label" htmlFor="company-city">
                    Cidade
                  </label>
                  <input
                    id="company-city"
                    type="text"
                    className="input-control"
                    value={form.city}
                    onChange={(e) => setForm({ ...form, city: e.target.value })}
                  />
                </div>

                <div className="form-group">
                  <label className="form-label" htmlFor="company-state">
                    UF
                  </label>
                  <input
                    id="company-state"
                    type="text"
                    maxLength={2}
                    className="input-control"
                    value={form.state}
                    onChange={(e) => setForm({ ...form, state: e.target.value.toUpperCase() })}
                  />
                </div>
              </div>

              <div className="form-group">
                <label className="form-label" htmlFor="company-website">
                  Website corporativo
                </label>
                <input
                  id="company-website"
                  type="url"
                  className="input-control"
                  placeholder="https://empresa.com.br"
                  value={form.website}
                  onChange={(e) => setForm({ ...form, website: e.target.value })}
                />
              </div>

              <div className="form-group">
                <label className="form-label" htmlFor="company-description">
                  Sobre a empresa
                </label>
                <textarea
                  id="company-description"
                  className="textarea-control"
                  placeholder="Cultura, produtos e politica de contratacao..."
                  value={form.description}
                  onChange={(e) => setForm({ ...form, description: e.target.value })}
                  required
                />
              </div>

              <div className="form-group">
                <label className="checkbox-row" htmlFor="company-verified">
                  <input
                    id="company-verified"
                    type="checkbox"
                    checked={form.verified}
                    onChange={(e) => setForm({ ...form, verified: e.target.checked })}
                  />
                  <span>Ativar selo Empresa Verificada</span>
                </label>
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
                  id="btn-save-company"
                  className="btn btn-primary"
                  disabled={saving}
                >
                  {saving ? 'Salvando...' : editingId ? 'Salvar Alteracoes' : 'Cadastrar Empresa'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </section>
  );
}
