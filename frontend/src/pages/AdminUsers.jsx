import { useCallback, useEffect, useState } from 'react'
import { api } from '../api'

/** Comptes : recherche, suspension, réinitialisation du mot de passe oublié. */
export default function AdminUsers({ onChange }) {
  const [users, setUsers] = useState([])
  const [q, setQ] = useState('')
  const [pinToo, setPinToo] = useState(false)
  const [res, setRes] = useState(null) // { user, mdp }
  const [error, setError] = useState('')
  const [copie, setCopie] = useState(false)

  const load = useCallback(() => { api('/api/admin/utilisateurs').then(setUsers).catch((e) => setError(e.message)) }, [])
  useEffect(load, [load])

  const toggle = async (id) => { try { await api(`/api/admin/utilisateurs/${id}/actif`, { method: 'PATCH' }); load(); onChange?.() } catch (e) { setError(e.message) } }

  const reinitialiser = async (u) => {
    if (!confirm(`Réinitialiser le mot de passe de ${u.prenom} ${u.nom} (${u.email}) ?\n\nAssurez-vous d’avoir vérifié son identité. Ses appareils seront déconnectés et ses retraits suspendus 24 h.`)) return
    setError(''); setCopie(false)
    try {
      const d = await api(`/api/admin/utilisateurs/${u.id}/reinitialiser-mdp`, { method: 'POST', body: { pin: pinToo } })
      setRes({ user: d.user, mdp: d.motDePasseTemporaire })
      load()
    } catch (e) { setError(e.message) }
  }

  const f = q.trim().toLowerCase()
  const liste = users.filter((u) => !f || `${u.nom} ${u.prenom} ${u.email} ${u.telephone || ''}`.toLowerCase().includes(f))

  return (
    <>
      {error && <p className="error">{error}</p>}
      {res && (
        <div className="panel temp-box">
          <h3>Mot de passe temporaire de {res.user.prenom} {res.user.nom}</h3>
          <div className="temp-pw"><code>{res.mdp}</code>
            <button className="btn ghost sm" onClick={() => { navigator.clipboard?.writeText(res.mdp); setCopie(true) }}>{copie ? 'Copié ✓' : 'Copier'}</button>
          </div>
          <p className="muted">
            Communiquez-le à l’utilisateur de façon sûre (appel, en personne). <b>Il ne sera plus affiché.</b> L’utilisateur devra le remplacer dès sa connexion
            avec <b>{res.user.email}</b>{res.user.telephone ? <> ou le numéro <b>{res.user.telephone}</b></> : null}.
          </p>
          <button className="btn" onClick={() => setRes(null)}>J’ai noté le mot de passe</button>
        </div>
      )}

      <div className="panel row">
        <input className="grow-input" placeholder="Rechercher par nom, email ou téléphone…" value={q} onChange={(e) => setQ(e.target.value)} />
        <label className="check"><input type="checkbox" checked={pinToo} onChange={(e) => setPinToo(e.target.checked)} /> Réinitialiser aussi le code PIN</label>
      </div>

      <div className="table-wrap"><table>
        <thead><tr><th>Nom</th><th>Email</th><th>Téléphone</th><th>Rôle</th><th>Statut</th><th></th></tr></thead>
        <tbody>{liste.map((u) => (
          <tr key={u.id}>
            <td>{u.prenom} {u.nom}</td><td>{u.email}</td><td>{u.telephone || <span className="muted">—</span>}</td><td>{u.role}</td>
            <td><span className={u.actif ? 'pill ok' : 'pill ko'}>{u.actif ? 'Actif' : 'Suspendu'}</span>{u.mdpTemporaire && <> <span className="pill warn-pill">Mdp temporaire</span></>}</td>
            <td className="actions">{u.role !== 'Administrateur' && <>
              <button className="btn ghost sm" onClick={() => reinitialiser(u)}>Réinitialiser le mot de passe</button>{' '}
              <button className="btn ghost sm" onClick={() => toggle(u.id)}>{u.actif ? 'Suspendre' : 'Réactiver'}</button></>}</td>
          </tr>
        ))}</tbody>
      </table></div>
      {!liste.length && <div className="empty">Aucun compte trouvé.</div>}
    </>
  )
}

export function AdminJournal() {
  const [rows, setRows] = useState([])
  const [error, setError] = useState('')
  useEffect(() => { api('/api/admin/journal').then(setRows).catch((e) => setError(e.message)) }, [])
  return (
    <>
      {error && <p className="error">{error}</p>}
      <p className="muted">Historique des actions sensibles de l’administration.</p>
      <div className="table-wrap"><table>
        <thead><tr><th>Date</th><th>Administrateur</th><th>Compte concerné</th><th>Action</th><th>Détail</th></tr></thead>
        <tbody>{rows.map((j) => <tr key={j.id}><td>{j.date}</td><td>{j.admin}</td><td>{j.cible}</td><td>{j.action}</td><td className="muted">{j.detail || '—'}</td></tr>)}</tbody>
      </table></div>
      {!rows.length && <div className="empty">Aucune action enregistrée.</div>}
    </>
  )
}
