import { useState } from 'react'
import { Link } from 'react-router-dom'
import { ar, imgSrc } from '../api'
import { Cart as CartIcon, Package, Store } from './Icons'

export default function ProductCard({ a, canBuy, onAdd, added }) {
  const [broken, setBroken] = useState(false)
  const niveau = a.stockActuel <= 0 ? 'out' : a.stockActuel < 5 ? 'low' : 'ok'

  return (
    <Link to={`/article/${a.id}`} className="pcard">
      <div className="pcard-img">
        {a.imageUrl && !broken
          ? <img src={imgSrc(a.imageUrl)} alt={a.titre} loading="lazy" onError={() => setBroken(true)} />
          : <div className="ph"><Package width={38} height={38} /></div>}
        <em className="chip">{a.categorie?.libelle || 'Divers'}</em>
      </div>
      <div className="pcard-body">
        <small className="shop"><Store width={13} height={13} /> {a.vendeur.nomEntreprise}</small>
        <h3>{a.titre}</h3>
        <div className="pcard-meta">
          <strong className="price">{ar(a.prixUnitaire)}</strong>
          <span className={`stock ${niveau}`}>{a.stockActuel <= 0 ? 'Rupture' : `${a.stockActuel} en stock`}</span>
        </div>
        {canBuy && a.stockActuel > 0 && (
          <button className="btn sm block" onClick={(e) => { e.preventDefault(); onAdd(a) }}>
            <CartIcon width={15} height={15} /> {added ? 'Ajouté ✓' : 'Ajouter au panier'}
          </button>
        )}
      </div>
    </Link>
  )
}
