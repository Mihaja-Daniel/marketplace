import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { api } from '../api'
import { useCart } from '../cart'
import { useAuth } from '../auth'
import ProductCard from '../components/ProductCard'
import HeroCarousel from '../components/HeroCarousel'
import { Shield, Store, Truck } from '../components/Icons'

export default function Catalogue() {
  const [sp, setSp] = useSearchParams()
  const q = sp.get('q') || ''
  const cat = sp.get('categorie') || ''
  const tri = sp.get('tri') || 'recent'
  const vendeur = sp.get('vendeur') || ''

  const [articles, setArticles] = useState([])
  const [cats, setCats] = useState([])
  const [error, setError] = useState('')
  const [added, setAdded] = useState(null)
  const { add } = useCart()
  const { user } = useAuth()

  const maj = (k, v) => { const n = new URLSearchParams(sp); if (v) n.set(k, v); else n.delete(k); setSp(n) }

  useEffect(() => { api('/api/categories').then(setCats).catch(() => {}) }, [])
  useEffect(() => {
    api(`/api/catalogue?q=${encodeURIComponent(q)}&categorie=${cat}&tri=${tri}&vendeur=${vendeur}`)
      .then((r) => { setArticles(r); setError('') }).catch((e) => setError(e.message))
  }, [q, cat, tri, vendeur])

  const canBuy = !user || user.role === 'Client'
  const visibles = cats.filter((c) => c.nbArticles > 0)
  const filtre = q || cat || vendeur
  const titre = q ? `Résultats pour « ${q} »` : cat ? (cats.find((c) => String(c.id) === cat)?.libelle || 'Catégorie') : vendeur ? 'Boutique' : 'Tous nos articles'

  return (
    <>
      {!filtre && <HeroCarousel />}

      {!filtre && (
        <div className="trust">
          <div><Shield /> <span><b>Paiement protégé</b><small>Argent bloqué jusqu’à la livraison</small></span></div>
          <div><Truck /> <span><b>Livraison suivie</b><small>Alertes à chaque étape</small></span></div>
          <div><Store /> <span><b>Vendeurs vérifiés</b><small>Plusieurs boutiques, un panier</small></span></div>
        </div>
      )}

      <div className="chips-row">
        <button className={cat === '' ? 'cchip active' : 'cchip'} onClick={() => maj('categorie', '')}>Tout</button>
        {visibles.map((c) => (
          <button key={c.id} className={String(cat) === String(c.id) ? 'cchip active' : 'cchip'} onClick={() => maj('categorie', c.id)}>
            {c.libelle} <small>{c.nbArticles}</small>
          </button>
        ))}
      </div>

      <div className="sec-head">
        <h2>{titre} <small>{articles.length} article{articles.length > 1 ? 's' : ''}</small></h2>
        <div className="sec-tools">
          {filtre && <button className="btn ghost sm" onClick={() => setSp({})}>Effacer les filtres</button>}
          <select value={tri} onChange={(e) => maj('tri', e.target.value === 'recent' ? '' : e.target.value)} aria-label="Trier">
            <option value="recent">Plus récents</option>
            <option value="prix_asc">Prix croissant</option>
            <option value="prix_desc">Prix décroissant</option>
          </select>
        </div>
      </div>

      {error && <p className="error">{error}</p>}
      <div className="pgrid">
        {articles.map((a) => (
          <ProductCard key={a.id} a={a} canBuy={canBuy} added={added === a.id}
            onAdd={(x) => { add(x); setAdded(x.id); setTimeout(() => setAdded(null), 1000) }} />
        ))}
      </div>
      {!articles.length && !error && <div className="empty">Aucun article ne correspond à votre recherche.</div>}
    </>
  )
}
