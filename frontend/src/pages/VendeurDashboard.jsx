import { useCallback, useEffect, useState } from 'react'
import { api, ar } from '../api'
import { useAuth } from '../auth'
import ImagePicker from '../components/ImagePicker'
import BatchEditor, { csvEntete, telecharger } from '../components/BatchEditor'

const EMPTY = { titre: '', description: '', prixUnitaire: '', stockActuel: '', categorie: '', imageUrl: '' }
const livPill = (s) => (s === 'Livrée' ? 'pill ok' : s === 'Expédiée' ? 'pill info' : s === 'Annulée' ? 'pill ko' : 'pill warn-pill')
const livLabel = (s) => (s === 'A livrer' ? 'À livrer' : s === 'Annulée' ? 'Remboursée' : s)

export default function VendeurDashboard() {
  const { refreshWallet } = useAuth()
  const [tab, setTab] = useState('livrer')
  const [stats, setStats] = useState(null)
  const [articles, setArticles] = useState([])
  const [ventes, setVentes] = useState([])
  const [rev, setRev] = useState([])
  const [cats, setCats] = useState([])
  const [form, setForm] = useState(EMPTY)
  const [editId, setEditId] = useState(null)
  const [msg, setMsg] = useState('')
  const [error, setError] = useState('')
  const [report, setReport] = useState(null)

  const load = useCallback(() => {
    api('/api/vendeur/stats').then(setStats).catch((e) => setError(e.message))
    api('/api/vendeur/articles').then(setArticles).catch(() => {})
    api('/api/vendeur/ventes').then(setVentes).catch(() => {})
    api('/api/vendeur/reversements').then(setRev).catch(() => {})
    api('/api/categories').then(setCats).catch(() => {})
    refreshWallet()
  }, [refreshWallet])
  useEffect(() => {
    load()
    const t = setInterval(load, 20000) // une nouvelle vente apparaît sans recharger la page
    return () => clearInterval(t)
  }, [load])

  const save = async (e) => {
    e.preventDefault(); setError(''); setMsg('')
    try {
      await api(editId ? `/api/vendeur/articles/${editId}` : '/api/vendeur/articles', { method: editId ? 'PUT' : 'POST', body: form })
      setMsg(editId ? 'Article modifié.' : 'Article publié au catalogue.')
      setForm(EMPTY); setEditId(null); load()
    } catch (err) { setError(err.message) }
  }
  const edit = (a) => {
    setEditId(a.id)
    setForm({ titre: a.titre, description: a.description || '', prixUnitaire: a.prixUnitaire, stockActuel: a.stockActuel, categorie: a.categorie?.libelle || '', imageUrl: a.imageUrl || '' })
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }
  const del = async (id) => {
    if (!confirm('Retirer cet article ?')) return
    try { await api(`/api/vendeur/articles/${id}`, { method: 'DELETE' }); load() } catch (e) { setError(e.message) }
  }
  const upload = async (e) => {
    const file = e.target.files[0]
    if (!file) return
    const fd = new FormData(); fd.append('fichier', file)
    setError(''); setReport(null)
    try { setReport(await api('/api/vendeur/articles/import', { method: 'POST', form: fd })); load() } catch (err) { setError(err.message) }
    e.target.value = ''
  }
  const livrer = async (v, statut) => {
    setError(''); setMsg('')
    try {
      await api(`/api/vendeur/ventes/${v.ligneId}/livraison`, { method: 'PATCH', body: { statut } })
      setMsg(statut === 'Livrée' ? 'Article marqué comme livré — le client est prévenu.' : 'Article marqué comme expédié — le client est prévenu.')
      load()
    } catch (e) { setError(e.message) }
  }

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })
  const aLivrer = ventes.filter((v) => v.statutLivraison === 'A livrer' || v.statutLivraison === 'Expédiée')
  const attente = ventes.filter((v) => v.statutLivraison === 'Livrée' && !v.confirmeLe)

  const tabs = [
    ['livrer', `À livrer${stats?.aLivrer ? ` (${stats.aLivrer})` : ''}`],
    ['articles', 'Mes articles'],
    ['import', 'Créer en lot / CSV'],
    ['ventes', 'Historique des ventes'],
    ['rev', 'Reversements'],
  ]

  return (
    <>
      <div className="page-head">
        <h1>Espace vendeur</h1>
        {stats && <p className="muted">{stats.nomEntreprise}</p>}
      </div>

      {stats && (
        <div className="stats">
          <div className={stats.aLivrer ? 'stat alert' : 'stat'}><span>Articles à livrer</span><b>{stats.aLivrer}</b></div>
          <div className={stats.enSequestre ? 'stat alert' : 'stat'}><span>En séquestre (libéré après livraison)</span><b>{ar(stats.enSequestre)}</b></div>
          <div className="stat"><span>Articles publiés</span><b>{stats.nbArticles}</b></div>
          <div className="stat"><span>Stock total</span><b>{stats.stockTotal}</b></div>
          <div className="stat"><span>Ventes</span><b>{stats.nbVentes}</b></div>
          <div className="stat"><span>CA brut cumulé</span><b>{ar(stats.chiffreAffairesBrut)}</b></div>
          <div className="stat hl"><span>Gains cumulés (net de commission)</span><b>{ar(stats.soldeNet)}</b></div>
        </div>
      )}
      {error && <p className="error">{error}</p>}
      {msg && <p className="success">{msg}</p>}

      <div className="dash">
        <nav className="side-tabs">
          {tabs.map(([k, l]) => <button key={k} className={tab === k ? 'tab active' : 'tab'} onClick={() => setTab(k)}>{l}</button>)}
        </nav>
        <div className="dash-main">

      {tab === 'livrer' && (
        <>
          <p className="muted">Chaque paiement reçu apparaît ici, mais l’argent reste <b>bloqué en séquestre</b> : il est versé sur votre solde quand le client confirme la réception (ou 72 h après votre « livrée »).</p>
          {aLivrer.map((v) => (
            <div className="panel delivery" key={v.ligneId}>
              <div className="row">
                <div>
                  <h3>{v.quantite} × {v.article}</h3>
                  <small className="muted">Commande #{v.commandeId} · payée le {v.date} · {ar(v.sousTotal)}</small>
                </div>
                <span className={livPill(v.statutLivraison)}>{livLabel(v.statutLivraison)}</span>
              </div>
              <div className="client-box">
                <div><small>Client</small><b>{v.client.nom}</b></div>
                <div><small>Téléphone</small><b>{v.client.telephone}</b></div>
                <div className="grow"><small>Adresse de livraison</small><b>{v.client.adresse}</b></div>
              </div>
              <div className="row end">
                {v.statutLivraison === 'A livrer' && <button className="btn ghost" onClick={() => livrer(v, 'Expédiée')}>Marquer expédiée</button>}
                <button className="btn" onClick={() => livrer(v, 'Livrée')}>Marquer livrée</button>
              </div>
            </div>
          ))}
          {!aLivrer.length && <div className="empty">Rien à livrer pour le moment.</div>}

          {attente.length > 0 && (
            <>
              <h3 className="sub-title">Livrés — en attente de confirmation du client</h3>
              {attente.map((v) => (
                <div className="panel" key={v.ligneId}>
                  <div className="row">
                    <div><b>{v.quantite} × {v.article}</b> <small className="muted">· commande #{v.commandeId} · {ar(v.sousTotal)}</small></div>
                    <small className="muted">Libération automatique le {v.liberationAuto}</small>
                  </div>
                </div>
              ))}
            </>
          )}
        </>
      )}

      {tab === 'articles' && (
        <>
          <form className="panel form-grid" onSubmit={save}>
            <h3>{editId ? 'Modifier l’article' : 'Nouvel article'}</h3>
            <label>Titre<input required value={form.titre} onChange={set('titre')} /></label>
            <label>Catégorie (choisissez ou tapez la vôtre)
              <input list="cats-form" value={form.categorie} onChange={set('categorie')} placeholder="ex : Automobile, Soins…" />
            </label>
            <datalist id="cats-form">{cats.map((c) => <option key={c.id} value={c.libelle} />)}</datalist>
            <label>Prix unitaire (Ar)<input required type="number" step="0.01" min="0" value={form.prixUnitaire} onChange={set('prixUnitaire')} /></label>
            <label>Stock<input required type="number" min="0" value={form.stockActuel} onChange={set('stockActuel')} /></label>
            <div className="full">
              <span className="lbl">Photo de l’article</span>
              <ImagePicker value={form.imageUrl} onChange={(v) => setForm({ ...form, imageUrl: v })} />
            </div>
            <label className="full">Description<textarea rows="2" value={form.description} onChange={set('description')} /></label>
            <div className="full row">
              <button className="btn">{editId ? 'Enregistrer' : 'Publier'}</button>
              {editId && <button type="button" className="btn ghost" onClick={() => { setEditId(null); setForm(EMPTY) }}>Annuler</button>}
            </div>
          </form>
          <div className="table-wrap"><table>
            <thead><tr><th>Titre</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>Statut</th><th></th></tr></thead>
            <tbody>{articles.map((a) => (
              <tr key={a.id}>
                <td>{a.titre}</td><td>{a.categorie?.libelle || '—'}</td><td>{ar(a.prixUnitaire)}</td>
                <td className={a.stockActuel < 5 ? 'warn' : ''}>{a.stockActuel}</td>
                <td><span className={a.statutModeration === 'Publié' ? 'pill ok' : 'pill ko'} title={a.motifRejet || ''}>{a.statutModeration}</span></td>
                <td className="actions"><button className="btn ghost sm" onClick={() => edit(a)}>Modifier</button> <button className="btn ghost sm" onClick={() => del(a.id)}>Retirer</button></td>
              </tr>
            ))}</tbody>
          </table></div>
        </>
      )}

      {tab === 'import' && (
        <>
          <BatchEditor cats={cats} onDone={load} />
          <div className="panel">
            <h3>Vous avez déjà un fichier CSV ?</h3>
            <p className="muted">Colonnes : <code>{csvEntete}</code> (séparateur « ; » ou « , »). Les lignes invalides sont rejetées avec un motif.</p>
            <div className="row">
              <button type="button" className="btn ghost" onClick={() => telecharger('modele-articles.csv', csvEntete + '\r\nMontre connectée;Étanche IP68;120000;12;Électronique;')}>Télécharger un modèle vide</button>
            </div>
            <input type="file" accept=".csv,text/csv" onChange={upload} />
            {report && (
              <div>
                <p className="success">{report.importes} article(s) importé(s).</p>
                {report.erreurs.map((er, i) => <p className="error" key={i}>Ligne {er.ligne} : {er.message}</p>)}
              </div>
            )}
          </div>
        </>
      )}

      {tab === 'ventes' && (
        <div className="table-wrap"><table>
          <thead><tr><th>Cmd</th><th>Date</th><th>Article</th><th>Qté</th><th>Montant brut</th><th>Client</th><th>Livraison</th></tr></thead>
          <tbody>{ventes.map((v) => (
            <tr key={v.ligneId}><td>#{v.commandeId}</td><td>{v.date}</td><td>{v.article}</td><td>{v.quantite}</td><td>{ar(v.sousTotal)}</td><td>{v.client.nom}</td>
              <td><span className={livPill(v.statutLivraison)}>{livLabel(v.statutLivraison)}</span></td></tr>
          ))}</tbody>
        </table></div>
      )}

      {tab === 'rev' && (
        <div className="table-wrap"><table>
          <thead><tr><th>Cmd</th><th>Date</th><th>Brut</th><th>Net reversé</th><th>Statut</th></tr></thead>
          <tbody>{rev.map((r) => <tr key={r.id}><td>#{r.commandeId}</td><td>{r.date}</td><td>{ar(r.montantBrut)}</td><td><b>{ar(r.montantNet)}</b></td><td><span className="pill">{r.statut}</span></td></tr>)}</tbody>
        </table></div>
      )}

        </div>
      </div>
    </>
  )
}
