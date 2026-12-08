import { useCallback, useEffect, useState } from 'react'
import { api, ar } from '../api'

const livPill = (s) => (s === 'Livrée' ? 'pill ok' : s === 'Expédiée' ? 'pill info' : s === 'Annulée' ? 'pill ko' : 'pill warn-pill')

/** Fonds bloqués : suivi et arbitrage des litiges. */
export default function AdminEscrow({ onChange }) {
  const [rows, setRows] = useState([])
  const [error, setError] = useState('')
  const [msg, setMsg] = useState('')

  const load = useCallback(() => { api('/api/admin/sequestres').then(setRows).catch((e) => setError(e.message)) }, [])
  useEffect(load, [load])

  const act = async (path, ok) => {
    setError(''); setMsg('')
    try { await api(path, { method: 'POST' }); setMsg(ok); load(); onChange?.() } catch (e) { setError(e.message) }
  }

  return (
    <>
      {error && <p className="error">{error}</p>}
      {msg && <p className="success">{msg}</p>}
      <p className="muted">
        L’argent des commandes reste bloqué jusqu’à la livraison confirmée par le client (ou 72 h après la livraison déclarée par le vendeur).
        En cas de litige, vous pouvez rembourser le client ou libérer les fonds au vendeur.
      </p>
      <div className="table-wrap"><table>
        <thead><tr><th>Cmd</th><th>Vendeur</th><th>Client</th><th>Articles</th><th>Bloqué (net vendeur)</th><th>Arbitrage</th></tr></thead>
        <tbody>{rows.map((r) => (
          <tr key={r.id}>
            <td>#{r.commandeId}<br /><small className="muted">{r.date}</small></td>
            <td>{r.vendeur}</td><td>{r.client}</td>
            <td>{r.lignes.map((l, i) => (
              <div key={i}>{l.quantite} × {l.titre} <span className={livPill(l.statutLivraison)}>{l.statutLivraison === 'A livrer' ? 'À livrer' : l.statutLivraison}</span>{l.confirme && <small className="muted"> ✓ reçu</small>}</div>
            ))}</td>
            <td><b>{ar(r.montantNet)}</b><br /><small className="muted">payé : {ar(r.montantBrut)}</small></td>
            <td className="actions">
              <button className="btn ghost sm" onClick={() => confirm(`Libérer ${ar(r.montantNet)} au vendeur « ${r.vendeur} » ?`) && act(`/api/admin/sequestres/${r.id}/liberer`, 'Fonds libérés au vendeur.')}>Libérer au vendeur</button>{' '}
              <button className="btn danger sm" onClick={() => confirm(`Rembourser ${ar(r.montantBrut)} au client « ${r.client} » ?`) && act(`/api/admin/sequestres/${r.id}/rembourser`, 'Client remboursé.')}>Rembourser le client</button>
            </td>
          </tr>
        ))}</tbody>
      </table></div>
      {!rows.length && <div className="empty">Aucun fonds bloqué.</div>}
    </>
  )
}
