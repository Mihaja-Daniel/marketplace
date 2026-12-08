import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api, ar } from '../api'
import { useAuth } from '../auth'

const TYPE = { Depot: 'Dépôt', Retrait: 'Retrait', Achat: 'Achat', Vente: 'Vente', Bonus: 'Bonus démo', Remboursement: 'Remboursement' }
const PLACEHOLDER = {
  Mvola: 'Votre numéro Mvola (ex : 034 12 345 67)',
  'Airtel Money': 'Votre numéro Airtel Money',
  'Orange Money': 'Votre numéro Orange Money',
  'Carte Bancaire': 'IBAN / numéro de compte + nom du titulaire',
  Crypto: 'Votre adresse de portefeuille + réseau (ex : USDT TRC20)',
}
const pill = (s) => (s === 'Validée' ? 'pill ok' : s === 'Rejetée' || s === 'Annulée' ? 'pill ko' : 'pill')

export default function Wallet() {
  const { wallet, refreshWallet } = useAuth()
  const [tab, setTab] = useState('depot')
  const [mouv, setMouv] = useState([])
  const [dem, setDem] = useState([])
  const [msg, setMsg] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const [dep, setDep] = useState({ montant: '', mode: 'Mvola', compteId: '', reference: '' })
  const [ret, setRet] = useState({ montant: '', mode: 'Mvola', destination: '', pin: '' })

  const load = useCallback(() => {
    refreshWallet()
    api('/api/portefeuille/mouvements').then(setMouv).catch(() => {})
    api('/api/portefeuille/demandes').then(setDem).catch(() => {})
  }, [refreshWallet])
  useEffect(load, [load])

  if (!wallet) return <p className="muted">Chargement…</p>

  const comptesMode = wallet.comptes.filter((c) => c.type === dep.mode)
  const compte = comptesMode.find((c) => String(c.id) === String(dep.compteId)) || comptesMode[0]
  const modesDispo = wallet.modes.filter((m) => wallet.comptes.some((c) => c.type === m))

  const run = async (fn, ok) => {
    setError(''); setMsg(''); setBusy(true)
    try { await fn(); setMsg(ok); load(); return true } catch (e) { setError(e.message); return false } finally { setBusy(false) }
  }
  const envoyerDepot = (e) => {
    e.preventDefault()
    run(() => api('/api/portefeuille/depot', { method: 'POST', body: { ...dep, montant: +dep.montant, compteId: compte?.id } }),
      'Demande de dépôt envoyée. Votre solde sera crédité dès validation par l’administrateur.')
      .then((ok) => ok && setDep({ ...dep, montant: '', reference: '' }))
  }
  const envoyerRetrait = (e) => {
    e.preventDefault()
    run(() => api('/api/portefeuille/retrait', { method: 'POST', body: { ...ret, montant: +ret.montant } }),
      'Demande de retrait envoyée. L’administrateur vous enverra l’argent puis validera.')
      .then((ok) => { if (ok) setRet({ ...ret, montant: '', destination: '', pin: '' }); else setRet((r) => ({ ...r, pin: '' })) })
  }
  const annuler = (id) => run(() => api(`/api/portefeuille/demandes/${id}`, { method: 'DELETE' }), 'Demande annulée.')

  return (
    <>
      <h1>Mon portefeuille</h1>
      <div className="stats">
        <div className="stat hl"><span>Solde virtuel</span><b>{ar(wallet.solde)}</b></div>
        <div className="stat"><span>Disponible</span><b>{ar(wallet.disponible)}</b></div>
        <div className="stat"><span>Retraits en attente</span><b>{ar(wallet.enAttenteRetrait)}</b></div>
        {wallet.enSequestre > 0 && <div className="stat alert"><span>En séquestre (libéré après livraison)</span><b>{ar(wallet.enSequestre)}</b></div>}
      </div>
      {error && <p className="error">{error}</p>}
      {msg && <p className="success">{msg}</p>}

      <div className="tabs">
        {[['depot', 'Déposer'], ['retrait', 'Retirer'], ['hist', 'Historique'], ['dem', 'Mes demandes']].map(([k, l]) => (
          <button key={k} className={tab === k ? 'tab active' : 'tab'} onClick={() => setTab(k)}>{l}</button>
        ))}
      </div>

      {tab === 'depot' && (
        <form className="panel" onSubmit={envoyerDepot}>
          <h3>Déposer de l’argent</h3>
          <p className="muted">
            1) Envoyez l’argent réel au compte de l’administrateur ci-dessous. 2) Déclarez votre envoi. 3) L’administrateur vérifie et crédite votre solde virtuel.
            Dépôt minimum : <b>{ar(wallet.minDepot)}</b>.
          </p>
          {!modesDispo.length && <p className="error">Aucun moyen de dépôt n’est disponible pour le moment.</p>}
          <label>Moyen de paiement
            <select value={dep.mode} onChange={(e) => setDep({ ...dep, mode: e.target.value, compteId: '' })}>
              {modesDispo.map((m) => <option key={m}>{m}</option>)}
            </select>
          </label>
          {comptesMode.length > 1 && (
            <label>Compte de l’administrateur
              <select value={compte?.id} onChange={(e) => setDep({ ...dep, compteId: e.target.value })}>
                {comptesMode.map((c) => <option key={c.id} value={c.id}>{c.titulaire} — {c.numero}</option>)}
              </select>
            </label>
          )}
          {compte && (
            <div className="compte">
              <small>Envoyez votre argent à :</small>
              <b>{compte.numero}</b>
              <span>Titulaire : {compte.titulaire}</span>
              {compte.instructions && <em>{compte.instructions}</em>}
              <button type="button" className="btn ghost" onClick={() => navigator.clipboard?.writeText(compte.numero)}>Copier</button>
            </div>
          )}
          <label>Montant envoyé (Ar) — min. {ar(wallet.minDepot)}
            <input required type="number" min={wallet.minDepot} step="1" value={dep.montant} onChange={(e) => setDep({ ...dep, montant: e.target.value })} />
          </label>
          {dep.mode === 'Crypto' && <p className="muted">Pour la crypto, indiquez le montant converti en Ariary ; l’administrateur peut l’ajuster au cours du jour.</p>}
          <label>Référence de la transaction / numéro utilisé pour l’envoi
            <input required value={dep.reference} onChange={(e) => setDep({ ...dep, reference: e.target.value })} placeholder="ex : référence Mvola, n° de reçu, hash crypto…" />
          </label>
          <button className="btn" disabled={busy || !compte}>Envoyer la demande de dépôt</button>
        </form>
      )}

      {tab === 'retrait' && (
        <form className="panel" onSubmit={envoyerRetrait}>
          <h3>Retirer de l’argent</h3>
          <p className="muted">
            L’administrateur vous envoie l’argent réel puis valide : votre solde est débité à ce moment-là.
            Retrait minimum : <b>{ar(wallet.minRetrait)}</b>. Disponible : <b>{ar(wallet.disponible)}</b>.
          </p>
          {!wallet.securite?.pinDefini && (
            <p className="error">Pour retirer de l’argent, définissez d’abord votre <b>code de sécurité</b> dans <Link to="/compte">Mon compte</Link>.</p>
          )}
          {wallet.securite?.retraitSuspenduJusqua && (
            <p className="error">Retraits suspendus jusqu’au {wallet.securite.retraitSuspenduJusqua} (modification récente de votre mot de passe, code ou email).</p>
          )}
          {wallet.securite?.pinBloqueJusqua && <p className="error">Code bloqué jusqu’au {wallet.securite.pinBloqueJusqua} (trop d’erreurs).</p>}
          <label>Recevoir par
            <select value={ret.mode} onChange={(e) => setRet({ ...ret, mode: e.target.value })}>
              {wallet.modes.map((m) => <option key={m}>{m}</option>)}
            </select>
          </label>
          <label>Montant à retirer (Ar)
            <input required type="number" min={wallet.minRetrait} max={wallet.disponible} step="1" value={ret.montant} onChange={(e) => setRet({ ...ret, montant: e.target.value })} />
          </label>
          <label>Numéro / compte / adresse de réception
            <input required value={ret.destination} onChange={(e) => setRet({ ...ret, destination: e.target.value })} placeholder={PLACEHOLDER[ret.mode]} />
          </label>
          <label>Code de sécurité (PIN)
            <input required type="password" inputMode="numeric" autoComplete="off" maxLength={6} value={ret.pin} onChange={(e) => setRet({ ...ret, pin: e.target.value.replace(/\D/g, '') })} placeholder="4 à 6 chiffres" />
          </label>
          {wallet.securite && <p className="muted">Plafond : {ar(wallet.securite.plafondRestant)} restants sur 24 h (max. {ar(wallet.securite.plafondJour)}).</p>}
          <button className="btn" disabled={busy || wallet.disponible < wallet.minRetrait || !wallet.securite?.pinDefini || !!wallet.securite?.retraitSuspenduJusqua}>Envoyer la demande de retrait</button>
        </form>
      )}

      {tab === 'hist' && (
        <div className="table-wrap"><table>
          <thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Montant</th><th>Solde après</th></tr></thead>
          <tbody>{mouv.map((m) => (
            <tr key={m.id}><td>{m.date}</td><td>{TYPE[m.type] || m.type}</td><td>{m.description}</td>
              <td className={m.montant >= 0 ? 'plus' : 'moins'}>{m.montant >= 0 ? '+' : ''}{ar(m.montant)}</td><td>{ar(m.soldeApres)}</td></tr>
          ))}</tbody>
        </table></div>
      )}

      {tab === 'dem' && (
        <div className="table-wrap"><table>
          <thead><tr><th>Date</th><th>Type</th><th>Montant</th><th>Moyen</th><th>Détail</th><th>Statut</th><th></th></tr></thead>
          <tbody>{dem.map((d) => (
            <tr key={d.id}><td>{d.dateDemande}</td><td>{d.type === 'Depot' ? 'Dépôt' : 'Retrait'}</td>
              <td>{ar(d.montantValide ?? d.montant)}</td><td>{d.modePaiement}</td>
              <td className="muted">{d.type === 'Depot' ? `Réf : ${d.reference}` : d.destination}{d.statut === 'Rejetée' && d.motif ? ` — ${d.motif}` : ''}</td>
              <td><span className={pill(d.statut)}>{d.statut}</span></td>
              <td>{d.statut === 'En attente' && <button className="btn ghost" onClick={() => annuler(d.id)}>Annuler</button>}</td></tr>
          ))}</tbody>
        </table></div>
      )}
    </>
  )
}
