import { useEffect, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { api, ar, imgSrc } from '../api'
import { useCart } from '../cart'
import { useAuth } from '../auth'
import ProductCard from '../components/ProductCard'
import { Cart as CartIcon, Package, Shield, Store, Truck } from '../components/Icons'

export default function ArticleDetail() {
  const { id } = useParams()
  const [a, setA] = useState(null)
  const [error, setError] = useState('')
  const [qty, setQty] = useState(1)
  const [done, setDone] = useState(false)
  const [broken, setBroken] = useState(false)
  const { add } = useCart()
  const { user } = useAuth()

  useEffect(() => {
    setA(null); setError(''); setQty(1); setBroken(false)
    window.scrollTo({ top: 0 })
    api(`/api/catalogue/${id}`).then(setA).catch((e) => setError(e.message))
  }, [id])

  if (error) return <><p className="error">{error}</p><Link to="/">← Retour au catalogue</Link></>
  if (!a) return <p className="muted">Chargement…</p>

  const canBuy = !user || user.role === 'Client'
  const enStock = a.stockActuel > 0
  const niveau = !enStock ? 'out' : a.stockActuel < 5 ? 'low' : 'ok'
  const depuis = new Date(a.vendeur.depuis).toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' })
  const ajouter = () => { add(a, qty); setDone(true); setTimeout(() => setDone(false), 1500) }

  return (
    <>
      <nav className="crumbs">
        <Link to="/">Catalogue</Link> <span>›</span> {a.categorie && <><span>{a.categorie.libelle}</span> <span>›</span></>} <b>{a.titre}</b>
      </nav>

      <div className="detail">
        <div className="detail-img">
          {a.imageUrl && !broken
            ? <img src={imgSrc(a.imageUrl)} alt={a.titre} onError={() => setBroken(true)} />
            : <div className="ph"><Package width={64} height={64} /></div>}
        </div>

        <div className="detail-info">
          <span className="pill info">{a.categorie?.libelle || 'Divers'}</span>
          <h1>{a.titre}</h1>
          <div className="detail-price">{ar(a.prixUnitaire)}</div>

          <div className="detail-stock">
            <span className={`stock ${niveau}`}>{enStock ? `${a.stockActuel} en stock` : 'Rupture de stock'}</span>
            {a.vendus > 0 && <span className="muted">· {a.vendus} vendu{a.vendus > 1 ? 's' : ''}</span>}
          </div>

          {canBuy && enStock && (
            <div className="buy-row">
              <div className="qty-box">
                <button type="button" onClick={() => setQty(Math.max(1, qty - 1))}>−</button>
                <input type="number" min="1" max={a.stockActuel} value={qty} onChange={(e) => setQty(Math.max(1, Math.min(a.stockActuel, +e.target.value || 1)))} />
                <button type="button" onClick={() => setQty(Math.min(a.stockActuel, qty + 1))}>+</button>
              </div>
              <button className="btn" onClick={ajouter}><CartIcon /> {done ? 'Ajouté ✓' : 'Ajouter au panier'}</button>
              <Link className="btn ghost" to="/panier">Voir le panier</Link>
            </div>
          )}
          {!canBuy && <p className="muted">Seuls les comptes clients peuvent acheter.</p>}

          <div className="shop-card">
            <span className="avatar sq"><Store /></span>
            <div>
              <b>{a.vendeur.nomEntreprise}</b>
              <small className="muted">Vendeur depuis {depuis} · {a.vendeur.nbArticles} article{a.vendeur.nbArticles > 1 ? 's' : ''} en ligne</small>
            </div>
            <Link className="btn ghost sm" to={`/?vendeur=${a.vendeur.id}`}>Voir la boutique</Link>
          </div>

          <ul className="guarantees">
            <li><Shield width={18} height={18} /> <span><b>Paiement protégé</b> — votre argent est bloqué jusqu’à la livraison que vous confirmez.</span></li>
            <li><Truck width={18} height={18} /> <span><b>Livraison suivie</b> — vous êtes alerté quand le vendeur expédie puis livre.</span></li>
          </ul>
        </div>
      </div>

      <section className="panel">
        <h2>Description</h2>
        <p className="descr">{a.description || 'Le vendeur n’a pas encore ajouté de description.'}</p>
        <table className="plain specs">
          <tbody>
            <tr><td>Catégorie</td><td>{a.categorie?.libelle || 'Divers'}</td></tr>
            <tr><td>Boutique</td><td>{a.vendeur.nomEntreprise}</td></tr>
            <tr><td>Stock disponible</td><td>{a.stockActuel}</td></tr>
            <tr><td>Mis en ligne le</td><td>{new Date(a.dateImportation).toLocaleDateString('fr-FR')}</td></tr>
            <tr><td>Référence</td><td>#{a.id}</td></tr>
          </tbody>
        </table>
      </section>

      {a.autres.length > 0 && (
        <>
          <h2 className="sub-title">Autres articles de {a.vendeur.nomEntreprise}</h2>
          <div className="pgrid">{a.autres.map((x) => <ProductCard key={x.id} a={x} canBuy={false} />)}</div>
        </>
      )}
      {a.similaires.length > 0 && (
        <>
          <h2 className="sub-title">Articles similaires</h2>
          <div className="pgrid">{a.similaires.map((x) => <ProductCard key={x.id} a={x} canBuy={false} />)}</div>
        </>
      )}
    </>
  )
}
