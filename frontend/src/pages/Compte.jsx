import { useEffect, useState } from 'react'
import { api } from '../api'
import { useAuth } from '../auth'
import { Shield } from '../components/Icons'

const force = (p) => {
  let s = 0
  if (p.length >= 8) s++
  if (p.length >= 12) s++
  if (/[A-Z]/.test(p) && /[a-z]/.test(p)) s++
  if (/\d/.test(p)) s++
  if (/[^A-Za-z0-9]/.test(p)) s++
  return Math.min(s, 4)
}
const FORCE = ['Très faible', 'Faible', 'Moyen', 'Bon', 'Excellent']

function Bloc({ titre, sous, children }) {
  return <section className="panel"><h3>{titre}</h3>{sous && <p className="muted">{sous}</p>}{children}</section>
}

export default function Compte() {
  const { user, updateUser, updateToken, refreshWallet, logout } = useAuth()
  const [info, setInfo] = useState(null)
  const [prof, setProf] = useState(null)
  const [mdp, setMdp] = useState({ actuel: '', nouveau: '', confirm: '' })
  const [pin, setPin] = useState({ pin: '', confirm: '', motDePasse: '' })
  const [m, setM] = useState({}) // messages par bloc : { profil, mdp, pin, session } -> { ok, ko }
  const msg = (k, ok, ko) => setM((c) => ({ ...c, [k]: { ok, ko } }))

  const charger = (d) => {
    setInfo(d)
    setProf({ nom: d.user.nom, prenom: d.user.prenom, telephone: d.user.telephone || '', email: d.user.email, nomEntreprise: d.boutique || '', motDePasse: '' })
  }
  useEffect(() => { api('/api/compte').then(charger).catch((e) => msg('profil', '', e.message)) }, [])

  if (!info || !prof) return <p className="muted">Chargement…</p>
  const vendeur = user.role === 'Vendeur'
  const portefeuille = user.role !== 'Administrateur'
  const sec = info.securite
  const emailChange = prof.email.trim().toLowerCase() !== info.user.email

  const sauverProfil = async (e) => {
    e.preventDefault(); msg('profil', '', '')
    try {
      const d = await api('/api/compte', { method: 'PUT', body: prof })
      charger(d); updateUser(d.user); refreshWallet()
      msg('profil', 'Profil mis à jour.', '')
    } catch (err) { msg('profil', '', err.message) }
  }
  const changerMdp = async (e) => {
    e.preventDefault(); msg('mdp', '', '')
    if (mdp.nouveau !== mdp.confirm) return msg('mdp', '', 'La confirmation ne correspond pas au nouveau mot de passe.')
    try {
      const d = await api('/api/compte/mot-de-passe', { method: 'POST', body: { actuel: mdp.actuel, nouveau: mdp.nouveau } })
      updateToken(d.token); updateUser(d.user); charger(d); refreshWallet()
      setMdp({ actuel: '', nouveau: '', confirm: '' })
      msg('mdp', `Mot de passe modifié. Vos autres appareils ont été déconnectés.${portefeuille ? ` Les retraits sont suspendus ${sec.delaiHeures} h par sécurité.` : ''}`, '')
    } catch (err) { msg('mdp', '', err.message) }
  }
  const definirPin = async (e) => {
    e.preventDefault(); msg('pin', '', '')
    if (pin.pin !== pin.confirm) return msg('pin', '', 'Les deux codes ne correspondent pas.')
    try {
      const d = await api('/api/compte/pin', { method: 'POST', body: { pin: pin.pin, motDePasse: pin.motDePasse } })
      charger(d); refreshWallet()
      setPin({ pin: '', confirm: '', motDePasse: '' })
      msg('pin', 'Code de sécurité enregistré.', '')
    } catch (err) { msg('pin', '', err.message) }
  }
  const deconnecterAutres = async () => {
    if (!confirm('Déconnecter tous vos autres appareils et navigateurs ?')) return
    try { const d = await api('/api/compte/deconnexion-globale', { method: 'POST' }); updateToken(d.token); msg('session', 'Tous les autres appareils sont déconnectés.', '') }
    catch (err) { msg('session', '', err.message) }
  }

  const Msg = ({ k }) => <>{m[k]?.ko && <p className="error">{m[k].ko}</p>}{m[k]?.ok && <p className="success">{m[k].ok}</p>}</>
  const f = force(mdp.nouveau)

  return (
    <div className="account">
      <div className="page-head"><h1>Mon compte</h1><p className="muted">{user.role} · {info.user.email}</p></div>
      {user.mdpTemporaire && (
        <div className="alert-box">
          <b>Mot de passe temporaire</b>
          <span>L’administration a réinitialisé votre mot de passe. Choisissez maintenant un nouveau mot de passe personnel pour accéder au site : saisissez le mot de passe temporaire reçu comme « mot de passe actuel ».</span>
        </div>
      )}

      <form onSubmit={sauverProfil}>
        <Bloc titre="Informations personnelles">
          <div className="form-grid">
            <label>Prénom<input value={prof.prenom} onChange={(e) => setProf({ ...prof, prenom: e.target.value })} /></label>
            <label>Nom<input required value={prof.nom} onChange={(e) => setProf({ ...prof, nom: e.target.value })} /></label>
            <label>Téléphone<input value={prof.telephone} onChange={(e) => setProf({ ...prof, telephone: e.target.value })} placeholder="034 00 000 00" /></label>
            <label>Email<input type="email" required value={prof.email} onChange={(e) => setProf({ ...prof, email: e.target.value })} /></label>
            {vendeur && <label className="full">Nom de la boutique<input required value={prof.nomEntreprise} onChange={(e) => setProf({ ...prof, nomEntreprise: e.target.value })} /></label>}
            {emailChange && (
              <label className="full">Mot de passe actuel (requis pour changer d’email)
                <input type="password" required value={prof.motDePasse} onChange={(e) => setProf({ ...prof, motDePasse: e.target.value })} />
              </label>
            )}
          </div>
          <Msg k="profil" />
          <button className="btn">Enregistrer</button>
        </Bloc>
      </form>

      <form onSubmit={changerMdp}>
        <Bloc titre="Mot de passe" sous="Choisissez un mot de passe d’au moins 8 caractères. Vos autres appareils seront déconnectés.">
          <label>Mot de passe actuel<input type="password" required autoComplete="current-password" value={mdp.actuel} onChange={(e) => setMdp({ ...mdp, actuel: e.target.value })} /></label>
          <div className="form-grid">
            <label>Nouveau mot de passe<input type="password" required minLength={8} autoComplete="new-password" value={mdp.nouveau} onChange={(e) => setMdp({ ...mdp, nouveau: e.target.value })} /></label>
            <label>Confirmer<input type="password" required autoComplete="new-password" value={mdp.confirm} onChange={(e) => setMdp({ ...mdp, confirm: e.target.value })} /></label>
          </div>
          {mdp.nouveau && (
            <div className="meter"><div className={`bar f${f}`} style={{ width: `${(f + 1) * 20}%` }} /><small>{FORCE[f]}</small></div>
          )}
          <Msg k="mdp" />
          <button className="btn">Changer le mot de passe</button>
        </Bloc>
      </form>

      {portefeuille && (
        <form onSubmit={definirPin}>
          <Bloc titre="Sécurité du portefeuille" sous="Vos retraits sont protégés par un code de sécurité (PIN) que vous seul connaissez.">
            <div className="sec-status">
              <Shield width={20} height={20} />
              <span className={sec.pinDefini ? 'pill ok' : 'pill ko'}>{sec.pinDefini ? 'Code de sécurité actif' : 'Code non défini — retraits impossibles'}</span>
            </div>
            <ul className="rules">
              <li>Le code (4 à 6 chiffres) est demandé à chaque retrait.</li>
              <li>Après {sec.pinMaxEssais} erreurs, les retraits sont bloqués 15 minutes.</li>
              <li>Après un changement de mot de passe, de code ou d’email, les retraits sont suspendus {sec.delaiHeures} h.</li>
              <li>Plafond de retrait : {sec.plafondJour.toLocaleString('fr-FR')} Ar par 24 h (restant : {sec.plafondRestant.toLocaleString('fr-FR')} Ar).</li>
              <li>Vous êtes alerté à chaque demande de retrait.</li>
            </ul>
            <div className="form-grid">
              <label>{sec.pinDefini ? 'Nouveau code' : 'Code'} (4 à 6 chiffres)
                <input type="password" inputMode="numeric" maxLength={6} required autoComplete="off" value={pin.pin} onChange={(e) => setPin({ ...pin, pin: e.target.value.replace(/\D/g, '') })} />
              </label>
              <label>Confirmer le code
                <input type="password" inputMode="numeric" maxLength={6} required autoComplete="off" value={pin.confirm} onChange={(e) => setPin({ ...pin, confirm: e.target.value.replace(/\D/g, '') })} />
              </label>
              <label className="full">Votre mot de passe (pour confirmer)
                <input type="password" required autoComplete="current-password" value={pin.motDePasse} onChange={(e) => setPin({ ...pin, motDePasse: e.target.value })} />
              </label>
            </div>
            <Msg k="pin" />
            <button className="btn">{sec.pinDefini ? 'Changer le code' : 'Activer le code de sécurité'}</button>
          </Bloc>
        </form>
      )}

      <Bloc titre="Sessions" sous="Un doute sur un appareil ? Déconnectez-le à distance.">
        <Msg k="session" />
        <div className="row">
          <button type="button" className="btn ghost" onClick={deconnecterAutres}>Déconnecter mes autres appareils</button>
          <button type="button" className="btn ghost" onClick={logout}>Me déconnecter</button>
        </div>
      </Bloc>
    </div>
  )
}
