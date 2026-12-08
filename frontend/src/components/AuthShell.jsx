import { useEffect, useState } from 'react'
import { Link, NavLink } from 'react-router-dom'
import { api, imgSrc } from '../api'
import Logo from './Logo'
import { ChevronLeft } from './Icons'

const SLIDES = [
  { t: 'Achetez et vendez en toute confiance.', s: 'Un panier, plusieurs boutiques, un seul paiement.' },
  { t: 'Votre argent reste protégé jusqu’à la livraison.', s: 'Confirmez la réception : le vendeur est alors payé.' },
  { t: 'Ouvrez votre boutique en quelques minutes.', s: 'Photos, import en lot, suivi des ventes.' },
]

/** Écran d'authentification : panneau visuel (photos de l'accueil) + formulaire. */
export default function AuthShell({ children }) {
  const [photos, setPhotos] = useState([])
  const [i, setI] = useState(0)

  useEffect(() => { api('/api/bannieres').then(setPhotos).catch(() => {}) }, [])
  useEffect(() => {
    const t = setInterval(() => setI((x) => (x + 1) % SLIDES.length), 5000)
    return () => clearInterval(t)
  }, [])

  const actif = photos.length ? i % photos.length : -1

  return (
    <div className="auth-page">
      <aside className="auth-visual">
        {photos.map((p, k) => <img key={p.nom} className={k === actif ? 'av-img on' : 'av-img'} src={imgSrc(p.url)} alt="" />)}
        <div className="av-shade" />
        <div className="av-top">
          <Link to="/" aria-label="MarketMada, accueil"><Logo clair size={42} /></Link>
          <Link to="/" className="av-back"><ChevronLeft width={16} height={16} /> Retour au site</Link>
        </div>
        <div className="av-bottom">
          <h2 key={i}>{SLIDES[i].t}</h2>
          <p>{SLIDES[i].s}</p>
          <div className="av-dots">{SLIDES.map((_, k) => <button key={k} className={k === i ? 'on' : ''} onClick={() => setI(k)} aria-label={`Message ${k + 1}`} />)}</div>
        </div>
      </aside>

      <main className="auth-main">
        <div className="auth-box">
          <div className="auth-mobile-top">
            <Link to="/" aria-label="MarketMada, accueil"><Logo clair size={40} /></Link>
            <Link to="/" className="av-back"><ChevronLeft width={16} height={16} /> Retour au site</Link>
          </div>
          <div className="auth-tabs">
            <NavLink to="/login" className={({ isActive }) => (isActive ? 'on' : '')}>Se connecter</NavLink>
            <NavLink to="/register" className={({ isActive }) => (isActive ? 'on' : '')}>Créer un compte</NavLink>
          </div>
          {children}
        </div>
      </main>
    </div>
  )
}
