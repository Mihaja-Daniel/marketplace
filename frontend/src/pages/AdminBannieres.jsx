import { useEffect, useState } from 'react'
import { api, compressImage, imgSrc } from '../api'
import { Plus } from '../components/Icons'

const MAX = 5

/** L'admin importe jusqu'à 5 photos pour le défilement de l'accueil. */
export default function AdminBannieres() {
  const [liste, setListe] = useState([])
  const [busy, setBusy] = useState(false)
  const [msg, setMsg] = useState('')
  const [error, setError] = useState('')

  useEffect(() => { api('/api/bannieres').then(setListe).catch((e) => setError(e.message)) }, [])

  const ajouter = async (e) => {
    const fichiers = [...e.target.files].slice(0, MAX - liste.length)
    e.target.value = ''
    if (!fichiers.length) return
    setBusy(true); setError(''); setMsg('')
    try {
      let dernier = liste
      for (const f of fichiers) {
        const blob = await compressImage(f, 1800, 0.85)
        const fd = new FormData(); fd.append('image', blob, 'banniere.jpg')
        dernier = await api('/api/admin/bannieres', { method: 'POST', form: fd })
      }
      setListe(dernier); setMsg('Photo(s) ajoutée(s) : elles défilent maintenant sur l’accueil.')
    } catch (err) { setError(err.message) } finally { setBusy(false) }
  }
  const supprimer = async (b) => {
    if (!confirm('Supprimer cette bannière ?')) return
    try { setListe(await api(`/api/admin/bannieres/${b.nom}`, { method: 'DELETE' })); setMsg('Bannière supprimée.') } catch (err) { setError(err.message) }
  }

  return (
    <div className="panel">
      <h3>Photos du défilement d’accueil</h3>
      <p className="muted">Importez jusqu’à <b>{MAX} photos</b> : elles défilent en boucle en haut du catalogue. Format conseillé : <b>large (1600 × 500 px)</b> ; le texte éventuel doit être dans l’image. Sans photo, des bannières par défaut s’affichent.</p>
      {error && <p className="error">{error}</p>}
      {msg && <p className="success">{msg}</p>}
      <div className="ban-grid">
        {liste.map((b, k) => (
          <div className="ban" key={b.nom}>
            <img src={imgSrc(b.url)} alt={`Bannière ${k + 1}`} />
            <button className="btn danger sm" onClick={() => supprimer(b)}>Supprimer</button>
            <span className="ban-n">{k + 1}</span>
          </div>
        ))}
        {liste.length < MAX && (
          <label className="ban add">
            <Plus width={26} height={26} />
            <span>{busy ? 'Envoi…' : 'Ajouter des photos'}</span>
            <small>{liste.length}/{MAX}</small>
            <input type="file" accept="image/*" multiple hidden onChange={ajouter} disabled={busy} />
          </label>
        )}
      </div>
    </div>
  )
}
