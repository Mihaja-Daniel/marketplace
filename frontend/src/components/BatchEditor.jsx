import { useState } from 'react'
import { api } from '../api'
import ImagePicker from './ImagePicker'
import { Download, Plus, Trash, Upload } from './Icons'

const blank = () => ({ titre: '', description: '', prixUnitaire: '', stockActuel: '', categorie: '', imageUrl: '' })
const vide = (r) => !Object.values(r).some((v) => String(v).trim() !== '')
const esc = (v) => { v = String(v ?? ''); return /[;"\n\r]/.test(v) ? `"${v.replace(/"/g, '""')}"` : v }

export const csvEntete = 'titre;description;prix;stock;categorie;image'

export function telecharger(nom, contenu) {
  const url = URL.createObjectURL(new Blob(['\uFEFF' + contenu], { type: 'text/csv;charset=utf-8' }))
  const a = document.createElement('a')
  a.href = url; a.download = nom; a.click()
  URL.revokeObjectURL(url)
}

/** Tableau à remplir : le vendeur crée ses articles (photo comprise) puis les importe ou télécharge le CSV. */
export default function BatchEditor({ cats, onDone }) {
  const [rows, setRows] = useState([blank(), blank(), blank()])
  const [error, setError] = useState('')
  const [report, setReport] = useState(null)
  const [busy, setBusy] = useState(false)

  const set = (i, k, v) => setRows((cur) => cur.map((r, j) => (j === i ? { ...r, [k]: v } : r)))
  const remplies = rows.filter((r) => !vide(r))

  const csv = () => [csvEntete, ...remplies.map((r) => [r.titre, r.description, r.prixUnitaire, r.stockActuel, r.categorie, r.imageUrl].map(esc).join(';'))].join('\r\n')

  const importer = async () => {
    setError(''); setReport(null); setBusy(true)
    try {
      const res = await api('/api/vendeur/articles/lot', { method: 'POST', body: { articles: remplies } })
      setReport(res)
      const echecs = new Set(res.erreurs.map((e) => e.ligne))
      const gardes = remplies.filter((_, i) => echecs.has(i + 1))
      setRows(gardes.length ? gardes : [blank(), blank(), blank()])
      onDone?.()
    } catch (e) { setError(e.message) } finally { setBusy(false) }
  }

  return (
    <div className="panel">
      <h3>Créer plusieurs articles d’un coup</h3>
      <p className="muted">Remplissez le tableau (une ligne = un article), ajoutez les photos, puis cliquez sur <b>Importer</b>. Vous pouvez aussi <b>télécharger</b> le tableau en fichier CSV.</p>

      <div className="table-wrap batch"><table>
        <thead><tr><th>#</th><th>Photo</th><th>Titre *</th><th>Prix (Ar) *</th><th>Stock *</th><th>Catégorie</th><th>Description</th><th></th></tr></thead>
        <tbody>{rows.map((r, i) => (
          <tr key={i}>
            <td className="muted">{i + 1}</td>
            <td><ImagePicker compact value={r.imageUrl} onChange={(v) => set(i, 'imageUrl', v)} /></td>
            <td><input value={r.titre} onChange={(e) => set(i, 'titre', e.target.value)} placeholder="Nom de l’article" /></td>
            <td><input type="number" min="0" step="1" value={r.prixUnitaire} onChange={(e) => set(i, 'prixUnitaire', e.target.value)} /></td>
            <td><input type="number" min="0" step="1" value={r.stockActuel} onChange={(e) => set(i, 'stockActuel', e.target.value)} /></td>
            <td><input list="cats-batch" value={r.categorie} onChange={(e) => set(i, 'categorie', e.target.value)} placeholder="Choisir ou taper" /></td>
            <td><input value={r.description} onChange={(e) => set(i, 'description', e.target.value)} /></td>
            <td><button type="button" className="icon-btn sm" title="Supprimer la ligne" onClick={() => setRows((cur) => (cur.length > 1 ? cur.filter((_, j) => j !== i) : [blank()]))}><Trash width={15} height={15} /></button></td>
          </tr>
        ))}</tbody>
      </table></div>
      <datalist id="cats-batch">{cats.map((c) => <option key={c.id} value={c.libelle} />)}</datalist>

      {error && <p className="error">{error}</p>}
      {report && (
        <div>
          {report.importes > 0 && <p className="success">{report.importes} article(s) publié(s) au catalogue.</p>}
          {report.erreurs.map((er, i) => <p className="error" key={i}>Ligne {er.ligne} : {er.message}</p>)}
        </div>
      )}

      <div className="row">
        <button type="button" className="btn ghost" onClick={() => setRows((c) => [...c, blank()])}><Plus width={16} height={16} /> Ajouter une ligne</button>
        <div className="row">
          <button type="button" className="btn ghost" disabled={!remplies.length} onClick={() => telecharger('mes-articles.csv', csv())}><Download width={16} height={16} /> Télécharger le CSV</button>
          <button type="button" className="btn" disabled={busy || !remplies.length} onClick={importer}><Upload width={16} height={16} /> {busy ? 'Import…' : `Importer ${remplies.length || ''} article${remplies.length > 1 ? 's' : ''}`}</button>
        </div>
      </div>
    </div>
  )
}
