import { useEffect, useState } from 'react'
import { api } from '../api'

/** L'admin règle les coordonnées affichées aux utilisateurs en difficulté. */
export default function AdminContact() {
  const [f, setF] = useState(null)
  const [msg, setMsg] = useState('')
  const [error, setError] = useState('')
  useEffect(() => { api('/api/contact').then(setF).catch((e) => setError(e.message)) }, [])
  if (!f) return error ? <p className="error">{error}</p> : <p className="muted">Chargement…</p>

  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })
  const save = async (e) => {
    e.preventDefault(); setMsg(''); setError('')
    try { setF(await api('/api/admin/contact', { method: 'PUT', body: f })); setMsg('Coordonnées enregistrées : elles sont visibles sur l’écran de connexion.') }
    catch (err) { setError(err.message) }
  }

  return (
    <form className="panel form-grid" onSubmit={save}>
      <h3>Coordonnées de l’administration</h3>
      <p className="muted full">Affichées sur l’écran de connexion et la page d’aide quand un utilisateur n’arrive pas à se connecter. <b>Mettez vos vrais contacts.</b></p>
      <label>Téléphone<input value={f.telephone} onChange={set('telephone')} placeholder="034 00 000 00" /></label>
      <label>WhatsApp (laissez vide = même numéro)<input value={f.whatsapp} onChange={set('whatsapp')} placeholder="034 00 000 00" /></label>
      <label>Email<input type="email" value={f.email} onChange={set('email')} /></label>
      <label>Horaires<input value={f.horaires} onChange={set('horaires')} placeholder="Lundi au samedi, 8h–18h" /></label>
      {error && <p className="error full">{error}</p>}
      {msg && <p className="success full">{msg}</p>}
      <div className="full"><button className="btn">Enregistrer</button></div>
    </form>
  )
}
