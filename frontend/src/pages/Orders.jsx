import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api, ar } from '../api'

const livPill = (s) => (s === 'Livrée' ? 'pill ok' : s === 'Expédiée' ? 'pill info' : s === 'Annulée' ? 'pill ko' : 'pill')
const livLabel = (s) => (s === 'A livrer' ? 'En préparation' : s === 'Annulée' ? 'Remboursée' : s)
const cmdPill = (s) => (s === 'Livrée' ? 'pill ok' : s.startsWith('Payée') ? 'pill info' : s.includes('échoué') || s === 'Annulée' ? 'pill ko' : 'pill')

export default function Orders() {
  const [orders, setOrders] = useState([])
  const [error, setError] = useState('')
  const [msg, setMsg] = useState('')

  const load = useCallback(() => api('/api/client/commandes').then(setOrders).catch((e) => setError(e.message)), [])
  useEffect(() => {
    load()
    const t = setInterval(load, 20000)
    return () => clearInterval(t)
  }, [load])

  const confirmer = async (l) => {
    if (!confirm(`Confirmez-vous avoir bien reçu « ${l.titre} » ?\nLe paiement sera alors versé au vendeur.`)) return
    setError(''); setMsg('')
    try { await api(`/api/client/lignes/${l.id}/confirmer`, { method: 'POST' }); setMsg('Réception confirmée : le vendeur est payé. Merci !'); load() }
    catch (e) { setError(e.message) }
  }

  return (
    <>
      <div className="page-head"><h1>Mes commandes</h1><p className="muted">Votre argent est bloqué en sécurité jusqu’à la livraison que vous confirmez.</p></div>
      {error && <p className="error">{error}</p>}
      {msg && <p className="success">{msg}</p>}
      {orders.map((o) => (
        <section className="panel" key={o.id}>
          <div className="row">
            <h3>Commande n°{o.id} <small className="muted">{o.dateCommande}</small></h3>
            <span className={cmdPill(o.statutCommande)}>{o.statutCommande}</span>
          </div>
          <table className="plain">
            <tbody>{o.lignes.map((l) => (
              <tr key={l.id}>
                <td>{l.quantite} × {l.titre} <span className="muted">({l.vendeur})</span></td>
                <td>{ar(l.sousTotal)}</td>
                <td>
                  <span className={livPill(l.statutLivraison)}>{livLabel(l.statutLivraison)}</span>
                  {l.dateLivraison && <small className="muted"> {l.dateLivraison}</small>}
                </td>
                <td className="right">
                  {l.statutLivraison === 'Livrée' && !l.confirmeLe && <button className="btn sm" onClick={() => confirmer(l)}>Confirmer la réception</button>}
                  {l.confirmeLe && <small className="ok-txt">Réception confirmée ✓</small>}
                </td>
              </tr>
            ))}</tbody>
          </table>
          {o.lignes.some((l) => l.statutLivraison === 'Livrée' && !l.confirmeLe) && (
            <p className="note">Le vendeur indique avoir livré. Confirmez la réception pour le payer ; sans action de votre part, il sera payé automatiquement 72 h après la livraison. Un problème ? Contactez l’administration avant ce délai.</p>
          )}
          <div className="row">
            <strong>Total : {ar(o.montantTotalBrut)} · {o.modePaiement}</strong>
            {['Livrée', 'Annulée'].includes(o.statutCommande) || o.statutCommande.startsWith('Payée')
              ? <Link className="btn ghost sm" to={`/facture/${o.id}`}>Voir la facture</Link> : null}
          </div>
          {o.adresseLivraison && <small className="muted">Livraison : {o.adresseLivraison} — {o.telephoneLivraison}</small>}
        </section>
      ))}
      {!orders.length && !error && <div className="empty">Aucune commande pour le moment.</div>}
    </>
  )
}
