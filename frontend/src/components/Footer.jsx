import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { api } from '../api'
import { useAuth } from '../auth'
import Logo from './Logo'
import { Mail, Phone, Shield, Store, Truck } from './Icons'

export default function Footer() {
  const { user } = useAuth()
  const [c, setC] = useState(null)
  useEffect(() => { api('/api/contact').then(setC).catch(() => {}) }, [])

  return (
    <footer className="ft">
      <div className="ft-trust">
        <div><Shield /> <span><b>Paiement protégé</b><small>Argent bloqué jusqu’à la livraison</small></span></div>
        <div><Truck /> <span><b>Livraison suivie</b><small>Alertes à chaque étape</small></span></div>
        <div><Store /> <span><b>Vendeurs vérifiés</b><small>Plusieurs boutiques, un seul panier</small></span></div>
      </div>
      <div className="ft-main">
        <div className="ft-brand">
          <Logo clair />
          <p>La marketplace qui réunit acheteurs et vendeurs de Madagascar : un panier, un paiement, plusieurs boutiques.</p>
        </div>
        <div><h4>Acheter</h4><Link to="/">Catalogue</Link><Link to="/?tri=recent">Nouveautés</Link>{user?.role === 'Client' && <Link to="/commandes">Mes commandes</Link>}<Link to="/panier">Mon panier</Link></div>
        <div><h4>Vendre</h4>{user?.role === 'Vendeur' ? <Link to="/vendeur">Espace vendeur</Link> : <Link to="/register">Devenir vendeur</Link>}<Link to="/aide">Comment ça marche ?</Link></div>
        <div><h4>Aide</h4><Link to="/aide">Aide et contact</Link>{user && <Link to="/compte">Mon compte</Link>}{user && user.role !== 'Administrateur' && <Link to="/portefeuille">Mon portefeuille</Link>}</div>
        {c && (
          <div><h4>Nous joindre</h4>
            {c.telephone && <a href={`tel:${c.telephone.replace(/\D/g, '')}`}><Phone width={14} height={14} /> {c.telephone}</a>}
            {c.email && <a href={`mailto:${c.email}`}><Mail width={14} height={14} /> {c.email}</a>}
            {c.horaires && <small>{c.horaires}</small>}
          </div>
        )}
      </div>
      <div className="ft-bottom">© {new Date().getFullYear()} MarketMada — Tous droits réservés · Paiement par portefeuille MarketMada</div>
    </footer>
  )
}
