import { useCallback, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api, imgSrc } from '../api'
import { ChevronLeft, ChevronRight } from './Icons'

// Bannières par défaut (affichées tant que l'admin n'a importé aucune photo)
const DEFAUT = [
  { cls: 's1', k: 'Marketplace multi-vendeurs', t: 'Achetez auprès de plusieurs vendeurs, en une seule commande', p: 'Un panier, un paiement, plusieurs boutiques.' },
  { cls: 's2', k: 'Paiement protégé', t: 'Votre argent reste bloqué jusqu’à la livraison', p: 'Confirmez la réception : le vendeur est alors payé.' },
  { cls: 's3', k: 'Vendez en ligne', t: 'Ouvrez votre boutique et publiez vos articles en quelques minutes', p: 'Photos, import en lot, suivi des ventes.', cta: { to: '/register', label: 'Devenir vendeur' } },
]

/** Défilement automatique en boucle infinie (jusqu'à 5 photos importées par l'admin). */
export default function HeroCarousel() {
  const [photos, setPhotos] = useState(null)
  const [i, setI] = useState(0)
  const [pause, setPause] = useState(false)

  useEffect(() => { api('/api/bannieres').then(setPhotos).catch(() => setPhotos([])) }, [])
  const slides = photos && photos.length ? photos : DEFAUT
  const n = slides.length

  const aller = useCallback((k) => setI(((k % n) + n) % n), [n]) // modulo : la boucle ne s'arrête jamais
  useEffect(() => {
    if (pause || n < 2) return
    const t = setInterval(() => setI((x) => (x + 1) % n), 5000)
    return () => clearInterval(t)
  }, [pause, n])
  useEffect(() => { setI(0) }, [n])

  if (photos === null) return <div className="carousel skeleton" />

  return (
    <section className="carousel" onMouseEnter={() => setPause(true)} onMouseLeave={() => setPause(false)} aria-roledescription="carrousel">
      {slides.map((s, k) => (
        <div key={s.url || s.cls} className={`slide ${s.cls || 'photo'} ${k === i ? 'on' : ''}`} aria-hidden={k !== i}>
          {s.url ? <img src={imgSrc(s.url)} alt={`Bannière ${k + 1}`} /> : (
            <div className="slide-txt">
              <span className="eyebrow">{s.k}</span>
              <h2>{s.t}</h2>
              <p>{s.p}</p>
              {s.cta && <Link className="btn light" to={s.cta.to}>{s.cta.label}</Link>}
            </div>
          )}
        </div>
      ))}
      {n > 1 && (
        <>
          <button className="car-btn prev" onClick={() => aller(i - 1)} aria-label="Précédent"><ChevronLeft width={26} height={26} /></button>
          <button className="car-btn next" onClick={() => aller(i + 1)} aria-label="Suivant"><ChevronRight width={26} height={26} /></button>
          <div className="car-dots">{slides.map((_, k) => <button key={k} className={k === i ? 'on' : ''} onClick={() => aller(k)} aria-label={`Bannière ${k + 1}`} />)}</div>
        </>
      )}
    </section>
  )
}
