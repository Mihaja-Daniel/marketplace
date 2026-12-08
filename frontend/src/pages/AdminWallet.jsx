import { useCallback, useEffect, useState } from 'react'
import { api, ar } from '../api'

const pill = (s) => (s === 'Validée' ? 'pill ok' : s === 'Rejetée' || s === 'Annulée' ? 'pill ko' : 'pill')
const MODES = ['Mvola', 'Airtel Money', 'Orange Money', 'Carte Bancaire', 'Crypto']
const EMPTY = { type: 'Mvola', titulaire: '', numero: '', instructions: '', actif: true }

/** kind : 'Depot' | 'Retrait' | 'comptes' */
export default function AdminWallet({ kind, onChange }) {
  const [rows, setRows] = useState([])
  const [form, setForm] = useState(EMPTY)
  const [editId, setEditId] = useState(null)
  const [error, setError] = useState('')
  const [msg, setMsg] = useState('')

  const load = useCallback(() => {
    const url = kind === 'comptes' ? '/api/admin/comptes-reception' : `/api/admin/demandes?type=${kind}`
    api(url).then((r) => setRows(kind === 'comptes' ? r : [...r].sort((a, b) => (a.statut === 'En attente' ? 0 : 1) - (b.statut === 'En attente' ? 0 : 1) || b.id - a.id))).catch((e) => setError(e.message))
  }, [kind])
  useEffect(() => { setError(''); setMsg(''); load() }, [load])

  const act = async (fn, ok) => {
    setError(''); setMsg('')
    try { await fn(); setMsg(ok); load(); onChange?.() } catch (e) { setError(e.message) }
  }

  const valider = (d) => {
    if (d.type === 'Depot') {
      const m = prompt(`Montant réellement reçu à créditer à ${d.user.prenom} ${d.user.nom} (Ar) :`, d.montant)
      if (m === null) return
      act(() => api(`/api/admin/demandes/${d.id}/valider`, { method: 'POST', body: { montant: +m } }), 'Dépôt validé : solde crédité.')
    } else {
      if (!confirm(`Confirmez-vous avoir ENVOYÉ ${ar(d.montant)} vers :\n${d.destination} (${d.modePaiement}) ?\nLe solde de l’utilisateur sera débité.`)) return
      act(() => api(`/api/admin/demandes/${d.id}/valider`, { method: 'POST' }), 'Retrait validé : solde débité.')
    }
  }
  const rejeter = (d) => {
    const motif = prompt('Motif du rejet :')
    if (motif === null) return
    act(() => api(`/api/admin/demandes/${d.id}/rejeter`, { method: 'POST', body: { motif } }), 'Demande rejetée.')
  }

  const saveCompte = (e) => {
    e.preventDefault()
    act(async () => {
      await api(editId ? `/api/admin/comptes-reception/${editId}` : '/api/admin/comptes-reception', { method: editId ? 'PUT' : 'POST', body: form })
      setForm(EMPTY); setEditId(null)
    }, 'Compte enregistré.')
  }

  const set = (k) => (e) => setForm({ ...form, [k]: e.target.value })

  if (kind === 'comptes') {
    return (
      <>
        {error && <p className="error">{error}</p>}
        {msg && <p className="success">{msg}</p>}
        <p className="muted">Ce sont vos <b>vrais</b> numéros mobiles, carte/IBAN et adresses crypto : les clients et vendeurs verront ceux qui sont actifs pour vous envoyer leurs dépôts.</p>
        <form className="panel form-grid" onSubmit={saveCompte}>
          <h3>{editId ? 'Modifier le compte' : 'Ajouter un compte de réception'}</h3>
          <label>Type<select value={form.type} onChange={set('type')}>{MODES.map((m) => <option key={m}>{m}</option>)}</select></label>
          <label>Titulaire<input required value={form.titulaire} onChange={set('titulaire')} /></label>
          <label className="full">Numéro mobile / carte-IBAN / adresse crypto<input required value={form.numero} onChange={set('numero')} /></label>
          <label className="full">Instructions pour l’utilisateur (optionnel)<textarea rows="2" value={form.instructions || ''} onChange={set('instructions')} /></label>
          <div className="full row">
            <button className="btn">{editId ? 'Enregistrer' : 'Ajouter'}</button>
            {editId && <button type="button" className="btn ghost" onClick={() => { setEditId(null); setForm(EMPTY) }}>Annuler</button>}
          </div>
        </form>
        <div className="table-wrap"><table>
          <thead><tr><th>Type</th><th>Titulaire</th><th>Numéro / adresse</th><th>Statut</th><th></th></tr></thead>
          <tbody>{rows.map((c) => (
            <tr key={c.id}><td>{c.type}</td><td>{c.titulaire}</td><td><code>{c.numero}</code></td>
              <td><span className={c.actif ? 'pill ok' : 'pill ko'}>{c.actif ? 'Actif' : 'Masqué'}</span></td>
              <td>
                <button className="btn ghost" onClick={() => { setEditId(c.id); setForm({ type: c.type, titulaire: c.titulaire, numero: c.numero, instructions: c.instructions || '', actif: c.actif }); window.scrollTo({ top: 0, behavior: 'smooth' }) }}>Modifier</button>{' '}
                <button className="btn ghost" onClick={() => act(() => api(`/api/admin/comptes-reception/${c.id}`, { method: 'PUT', body: { ...c, actif: !c.actif } }), 'Statut mis à jour.')}>{c.actif ? 'Masquer' : 'Activer'}</button>{' '}
                <button className="btn ghost" onClick={() => confirm('Supprimer ce compte ?') && act(() => api(`/api/admin/comptes-reception/${c.id}`, { method: 'DELETE' }), 'Compte supprimé.')}>Supprimer</button>
              </td></tr>
          ))}</tbody>
        </table></div>
      </>
    )
  }

  const depot = kind === 'Depot'
  return (
    <>
      {error && <p className="error">{error}</p>}
      {msg && <p className="success">{msg}</p>}
      <p className="muted">
        {depot
          ? 'Vérifiez sur votre compte réel que l’argent est bien arrivé (référence indiquée), puis validez : le solde virtuel de l’utilisateur est crédité.'
          : 'Envoyez d’abord l’argent réel à l’adresse indiquée, puis validez : le solde virtuel de l’utilisateur est débité.'}
      </p>
      <div className="table-wrap"><table>
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Montant</th><th>Moyen</th><th>{depot ? 'Compte visé / Référence' : 'Envoyer vers'}</th><th>Statut</th><th></th></tr></thead>
        <tbody>{rows.map((d) => (
          <tr key={d.id}>
            <td>{d.dateDemande}</td>
            <td>{d.user.prenom} {d.user.nom}<br /><small className="muted">{d.user.role} · {d.user.email}</small></td>
            <td><b>{ar(d.montantValide ?? d.montant)}</b></td>
            <td>{d.modePaiement}</td>
            <td>{depot ? <><small className="muted">{d.compteInfo}</small><br /><code>{d.reference}</code></> : <code>{d.destination}</code>}</td>
            <td><span className={pill(d.statut)}>{d.statut}</span>{d.motif && d.statut !== 'En attente' && <><br /><small className="muted">{d.motif}</small></>}</td>
            <td>{d.statut === 'En attente' && <><button className="btn" onClick={() => valider(d)}>Valider</button> <button className="btn danger" onClick={() => rejeter(d)}>Rejeter</button></>}</td>
          </tr>
        ))}</tbody>
      </table></div>
      {!rows.length && <p className="muted">Aucune demande.</p>}
    </>
  )
}
