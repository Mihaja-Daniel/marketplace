import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../auth'
import AuthShell from '../components/AuthShell'
import PasswordInput from '../components/PasswordInput'

export default function Register() {
  const { register } = useAuth()
  const nav = useNavigate()
  const [f, setF] = useState({ role: 'Client', nom: '', prenom: '', email: '', telephone: '', password: '', nomEntreprise: '' })
  const [error, setError] = useState('')
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value })

  const submit = async (e) => {
    e.preventDefault()
    setError('')
    try {
      const u = await register(f)
      nav(u.role === 'Vendeur' ? '/vendeur' : '/')
    } catch (err) { setError(err.message) }
  }

  return (
    <AuthShell>
      <h1 className="auth-title">Bienvenue</h1>
      <p className="auth-sub">Créez votre compte pour acheter, ou ouvrez votre boutique pour vendre sur MarketMada.</p>

      {error && <div className="auth-error"><b>{error}</b></div>}

      <form onSubmit={submit} className="auth-form">
        <div className="auth-seg" role="tablist">
          {['Client', 'Vendeur'].map((r) => (
            <button type="button" key={r} className={f.role === r ? 'on' : ''} onClick={() => setF({ ...f, role: r })}>
              {r === 'Client' ? 'Je veux acheter' : 'Je veux vendre'}
            </button>
          ))}
        </div>

        <div className="auth-grid">
          <label>Prénom<input value={f.prenom} onChange={set('prenom')} placeholder="Votre prénom" autoComplete="given-name" /></label>
          <label>Nom<input required value={f.nom} onChange={set('nom')} placeholder="Votre nom" autoComplete="family-name" /></label>
        </div>
        {f.role === 'Vendeur' && <label>Nom de la boutique<input required value={f.nomEntreprise} onChange={set('nomEntreprise')} placeholder="Ma boutique" /></label>}
        <div className="auth-grid">
          <label>Adresse email<input type="email" required value={f.email} onChange={set('email')} placeholder="vous@exemple.mg" autoComplete="email" /></label>
          <label>Téléphone<input value={f.telephone} onChange={set('telephone')} placeholder="034 00 000 00" autoComplete="tel" /></label>
        </div>
        <label>Mot de passe <small className="auth-hint">(8 caractères minimum)</small>
          <PasswordInput required minLength={8} autoComplete="new-password" placeholder="Choisissez un mot de passe" value={f.password} onChange={set('password')} />
        </label>

        <button className="auth-btn">{f.role === 'Vendeur' ? 'Ouvrir ma boutique' : 'Créer mon compte'}</button>
      </form>

      <p className="auth-foot">Déjà un compte ? <Link to="/login" className="auth-link">Se connecter</Link></p>
    </AuthShell>
  )
}
