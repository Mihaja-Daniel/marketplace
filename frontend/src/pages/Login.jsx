import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth'
import AuthShell from '../components/AuthShell'
import PasswordInput from '../components/PasswordInput'
import ContactAdmin from '../components/ContactAdmin'

export default function Login() {
  const { login } = useAuth()
  const nav = useNavigate()
  const [mode, setMode] = useState('email') // 'email' | 'tel'
  const [f, setF] = useState({ identifiant: '', password: '' })
  const [error, setError] = useState('')
  const [essais, setEssais] = useState(0)

  const changerMode = (m) => { setMode(m); setF({ ...f, identifiant: '' }); setError('') }

  const submit = async (e) => {
    e.preventDefault()
    setError('')
    try {
      const u = await login(f.identifiant, f.password)
      nav(u.mdpTemporaire ? '/compte' : u.role === 'Vendeur' ? '/vendeur' : u.role === 'Administrateur' ? '/admin' : '/')
    } catch (err) { setError(err.message); setEssais((n) => n + 1) }
  }

  return (
    <AuthShell>
      <h1 className="auth-title">Bon retour</h1>
      <p className="auth-sub">Connectez-vous pour retrouver vos commandes, votre portefeuille et vos alertes.</p>

      {error && (
        <div className="auth-error">
          <b>{error}</b>
          {!error.includes('Trop de tentatives') ? (
            <ul>
              <li>Vérifiez l’orthographe et les majuscules/minuscules de votre mot de passe.</li>
              <li>
                Essayez une autre façon :{' '}
                <button type="button" className="auth-link" onClick={() => changerMode(mode === 'email' ? 'tel' : 'email')}>
                  {mode === 'email' ? 'me connecter avec mon numéro de téléphone' : 'me connecter avec mon email'}
                </button>.
              </li>
              <li>Pas encore de compte ? <Link to="/register" className="auth-link">Inscrivez-vous</Link>.</li>
              <li><b>Mot de passe ou identifiant oublié ?</b> Contactez l’administration ci-dessous.</li>
            </ul>
          ) : <span>Pour récupérer votre accès tout de suite, contactez l’administration ci-dessous.</span>}
        </div>
      )}

      <form onSubmit={submit} className="auth-form">
        <div className="auth-seg" role="tablist">
          <button type="button" className={mode === 'email' ? 'on' : ''} onClick={() => changerMode('email')}>Email</button>
          <button type="button" className={mode === 'tel' ? 'on' : ''} onClick={() => changerMode('tel')}>Téléphone</button>
        </div>

        {mode === 'email'
          ? <label>Adresse email<input type="email" required autoComplete="username" placeholder="vous@exemple.mg" value={f.identifiant} onChange={(e) => setF({ ...f, identifiant: e.target.value })} /></label>
          : <label>Numéro de téléphone du profil<input type="tel" required autoComplete="tel" placeholder="034 00 000 00" value={f.identifiant} onChange={(e) => setF({ ...f, identifiant: e.target.value })} /></label>}

        <label>
          <span className="auth-row"><span>Mot de passe</span><Link to="/aide" className="auth-link small">Mot de passe oublié ?</Link></span>
          <PasswordInput required autoComplete="current-password" placeholder="Votre mot de passe" value={f.password} onChange={(e) => setF({ ...f, password: e.target.value })} />
        </label>

        <button className="auth-btn">Se connecter</button>
      </form>

      <p className="auth-foot">Pas encore de compte ? <Link to="/register" className="auth-link">Créer un compte</Link></p>
      <ContactAdmin identifiant={f.identifiant} urgent={essais > 0} dark />
    </AuthShell>
  )
}
