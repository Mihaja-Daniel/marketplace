import { useEffect, useState } from 'react'
import { useParams } from 'react-router-dom'
import { api, ar } from '../api'

export default function Invoice() {
  const { id } = useParams()
  const [f, setF] = useState(null)
  const [error, setError] = useState('')
  useEffect(() => { api(`/api/client/commandes/${id}/facture`).then(setF).catch((e) => setError(e.message)) }, [id])

  if (error) return <p className="error">{error}</p>
  if (!f) return <p className="muted">Chargement…</p>

  return (
    <div className="panel invoice">
      <div className="row"><h1>Facture {f.numero}</h1><button className="btn no-print" onClick={() => window.print()}>Imprimer / PDF</button></div>
      <p>Client : {f.client.prenom} {f.client.nom} ({f.client.email})<br />Date : {f.commande.dateCommande}<br />Livraison : {f.commande.adresseLivraison} — {f.commande.telephoneLivraison}<br />
        Paiement : {f.paiement?.modePaiement} — réf. {f.paiement?.reference}</p>
      <table>
        <thead><tr><th>Article</th><th>Vendeur</th><th>PU</th><th>Qté</th><th>Total</th></tr></thead>
        <tbody>{f.commande.lignes.map((l, i) => (
          <tr key={i}><td>{l.titre}</td><td>{l.vendeur}</td><td>{ar(l.prixUnitaire)}</td><td>{l.quantite}</td><td>{ar(l.sousTotal)}</td></tr>
        ))}</tbody>
      </table>
      <h2 className="right">Total payé : {ar(f.commande.montantTotalBrut)}</h2>
    </div>
  )
}
