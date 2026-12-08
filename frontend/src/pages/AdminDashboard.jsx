import { useCallback, useEffect, useState } from 'react'
import { api, ar } from '../api'
import AdminWallet from './AdminWallet'
import AdminEscrow from './AdminEscrow'
import AdminUsers, { AdminJournal } from './AdminUsers'
import AdminContact from './AdminContact'
import AdminBannieres from './AdminBannieres'

export default function AdminDashboard() {
  const [tab, setTab] = useState('depots')
  const [stats, setStats] = useState(null)
  const [taux, setTaux] = useState('')
  const [coms, setComs] = useState([])
  const [trans, setTrans] = useState([])
  const [users, setUsers] = useState([])
  const [articles, setArticles] = useState([])
  const [msg, setMsg] = useState('')
  const [error, setError] = useState('')

  const load = useCallback(() => {
    api('/api/admin/stats').then((s) => { setStats(s); setTaux(s.tauxCommission) }).catch((e) => setError(e.message))
    api('/api/admin/commissions').then(setComs).catch(() => {})
    api('/api/admin/transactions').then(setTrans).catch(() => {})
    api('/api/admin/utilisateurs').then(setUsers).catch(() => {})
    api('/api/admin/articles').then(setArticles).catch(() => {})
  }, [])
  useEffect(load, [load])

  const saveTaux = async (e) => {
    e.preventDefault(); setError(''); setMsg('')
    try { await api('/api/admin/taux', { method: 'PUT', body: { taux: +taux } }); setMsg('Taux mis à jour (appliqué aux prochaines ventes).'); load() }
    catch (err) { setError(err.message) }
  }
  const toggle = async (id) => { try { await api(`/api/admin/utilisateurs/${id}/actif`, { method: 'PATCH' }); load() } catch (e) { setError(e.message) } }
  const moderate = async (a) => {
    const rejeter = a.statutModeration === 'Publié'
    const motif = rejeter ? prompt('Motif du rejet :') : null
    if (rejeter && !motif) return
    try { await api(`/api/admin/articles/${a.id}/moderation`, { method: 'PATCH', body: { statut: rejeter ? 'Rejeté' : 'Publié', motif } }); load() }
    catch (e) { setError(e.message) }
  }

  return (
    <>
      <div className="page-head"><h1>Administration</h1><p className="muted">Supervision de la plateforme</p></div>
      {stats && (
        <div className="stats">
          <div className="stat hl"><span>Gains nets (commissions)</span><b>{ar(stats.gainsCommissions)}</b></div>
          <div className="stat"><span>Volume brut</span><b>{ar(stats.volumeBrut)}</b></div>
          <div className="stat"><span>Ventes</span><b>{stats.nbVentes}</b></div>
          <div className="stat"><span>Clients / Vendeurs</span><b>{stats.nbClients} / {stats.nbVendeurs}</b></div>
          <div className="stat"><span>Articles</span><b>{stats.nbArticles}</b></div>
          <div className="stat"><span>Dépôts à valider</span><b>{stats.depotsEnAttente}</b></div>
          <div className="stat"><span>Retraits à valider</span><b>{stats.retraitsEnAttente}</b></div>
          <div className="stat"><span>Fonds bloqués (séquestre)</span><b>{ar(stats.fondsBloques)}</b></div>
          <div className="stat"><span>Soldes virtuels (total)</span><b>{ar(stats.soldeTotalUtilisateurs)}</b></div>
        </div>
      )}
      <form className="panel row" onSubmit={saveTaux}>
        <label>Taux de commission (%)<input type="number" step="0.01" min="0" max="100" value={taux} onChange={(e) => setTaux(e.target.value)} /></label>
        <button className="btn">Appliquer</button>
      </form>
      {error && <p className="error">{error}</p>}
      {msg && <p className="success">{msg}</p>}

      <div className="dash">
        <nav className="side-tabs">
        {[['depots', `Dépôts${stats?.depotsEnAttente ? ` (${stats.depotsEnAttente})` : ''}`], ['retraits', `Retraits${stats?.retraitsEnAttente ? ` (${stats.retraitsEnAttente})` : ''}`], ['sequestre', 'Fonds bloqués'], ['comptes', 'Comptes de réception'], ['commissions', 'Commissions'], ['transactions', 'Transactions'], ['users', 'Utilisateurs'], ['journal', 'Journal'], ['bannieres', 'Bannières accueil'], ['contact', 'Contact'], ['articles', 'Modération']].map(([k, l]) => (
          <button key={k} className={tab === k ? 'tab active' : 'tab'} onClick={() => setTab(k)}>{l}</button>
        ))}
        </nav>
        <div className="dash-main">

      {tab === 'depots' && <AdminWallet kind="Depot" onChange={load} />}
      {tab === 'retraits' && <AdminWallet kind="Retrait" onChange={load} />}
      {tab === 'sequestre' && <AdminEscrow onChange={load} />}
      {tab === 'comptes' && <AdminWallet kind="comptes" onChange={load} />}
      {tab === 'commissions' && (
        <div className="table-wrap"><table>
          <thead><tr><th>Cmd</th><th>Référence</th><th>Brut</th><th>Taux</th><th>Commission</th><th>Date</th></tr></thead>
          <tbody>{coms.map((c) => <tr key={c.id}><td>#{c.commandeId}</td><td><code>{c.reference}</code></td><td>{ar(c.montantBrut)}</td><td>{c.taux}%</td><td><b>{ar(c.commission)}</b></td><td>{c.date}</td></tr>)}</tbody>
        </table></div>
      )}
      {tab === 'transactions' && (
        <div className="table-wrap"><table>
          <thead><tr><th>Cmd</th><th>Mode</th><th>Référence</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead>
          <tbody>{trans.map((p) => <tr key={p.id}><td>#{p.commandeId}</td><td>{p.modePaiement}</td><td><code>{p.reference}</code></td><td>{ar(p.montantBrut)}</td>
            <td><span className={p.statut === 'Validé' ? 'pill ok' : p.statut === 'Echoué' ? 'pill ko' : 'pill'}>{p.statut}</span></td><td>{p.date}</td></tr>)}</tbody>
        </table></div>
      )}
      {tab === 'users' && <AdminUsers onChange={load} />}
      {tab === 'journal' && <AdminJournal />}
      {tab === 'bannieres' && <AdminBannieres />}
      {tab === 'contact' && <AdminContact />}
      {tab === 'articles' && (
        <div className="table-wrap"><table>
          <thead><tr><th>Article</th><th>Vendeur</th><th>Prix</th><th>Stock</th><th>Statut</th><th></th></tr></thead>
          <tbody>{articles.map((a) => <tr key={a.id}><td>{a.titre}</td><td>{a.vendeur.nomEntreprise}</td><td>{ar(a.prixUnitaire)}</td><td>{a.stockActuel}</td>
            <td><span className={a.statutModeration === 'Publié' ? 'pill ok' : 'pill ko'}>{a.statutModeration}</span></td>
            <td><button className="btn ghost" onClick={() => moderate(a)}>{a.statutModeration === 'Publié' ? 'Rejeter' : 'Republier'}</button></td></tr>)}</tbody>
        </table></div>
      )}
        </div>
      </div>
    </>
  )
}
