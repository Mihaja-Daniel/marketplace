import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { api, ar } from '../api'
import { useCart } from '../cart'
import { useAuth } from '../auth'

export default function Cart() {
  const { items, setQty, remove, clear, total } = useCart()
  const { user, wallet, refreshWallet } = useAuth()
  const nav = useNavigate()
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [liv, setLiv] = useState({ adresse: '', telephone: user?.telephone || '' })

  const dispo = wallet?.disponible ?? 0
  const manque = Math.max(0, total - dispo)

  // Paiement par solde : débit client + crédit vendeurs, automatiques
  const payer = async () => {
    setError(''); setBusy(true)
    try {
      await api('/api/client/commandes', {
        method: 'POST',
        body: { ...liv, lignes: items.map((i) => ({ articleId: i.id, quantite: i.quantite })) },
      })
      clear()
      await refreshWallet()
      nav('/commandes')
    } catch (e) { setError(e.message); refreshWallet() } finally { setBusy(false) }
  }

  if (!items.length) return <><h1>Panier</h1><p className="muted">Votre panier est vide. <Link to="/">Voir le catalogue</Link></p></>

  return (
    <>
      <h1>Panier</h1>
      {error && <p className="error">{error}</p>}
      <table>
        <thead><tr><th>Article</th><th>Vendeur</th><th>Prix</th><th>Qté</th><th>Total</th><th></th></tr></thead>
        <tbody>
          {items.map((i) => (
            <tr key={i.id}>
              <td>{i.titre}</td><td>{i.vendeur}</td><td>{ar(i.prix)}</td>
              <td><input className="qty" type="number" min="1" max={i.stock} value={i.quantite} onChange={(e) => setQty(i.id, +e.target.value)} /></td>
              <td>{ar(i.prix * i.quantite)}</td>
              <td><button className="btn ghost" onClick={() => remove(i.id)}>✕</button></td>
            </tr>
          ))}
        </tbody>
      </table>

      <div className="panel">
        <h2>Total : {ar(total)}</h2>
        {user?.role === 'Client' ? (
          <>
            <h3>Livraison</h3>
            <div className="form-grid">
              <label className="full">Adresse de livraison
                <input value={liv.adresse} onChange={(e) => setLiv({ ...liv, adresse: e.target.value })} placeholder="Quartier, rue, ville…" />
              </label>
              <label>Téléphone
                <input value={liv.telephone} onChange={(e) => setLiv({ ...liv, telephone: e.target.value })} placeholder="034 00 000 00" />
              </label>
            </div>
            <p>Solde disponible : <b>{ar(dispo)}</b> → après achat : <b>{ar(dispo - total)}</b></p>
            {manque > 0 && (
              <p className="error">Solde insuffisant : il vous manque {ar(manque)}. <Link to="/portefeuille">Recharger mon portefeuille</Link></p>
            )}
            <button className="btn" disabled={busy || manque > 0 || liv.adresse.trim().length < 5 || liv.telephone.trim().length < 6} onClick={payer}>
              {busy ? 'Paiement…' : 'Payer avec mon solde'}
            </button>
          </>
        ) : user ? (
          <p className="muted">Les achats sont réservés aux comptes clients.</p>
        ) : (
          <p className="muted"><Link to="/login">Connectez-vous</Link> avec un compte client pour commander.</p>
        )}
      </div>
    </>
  )
}
