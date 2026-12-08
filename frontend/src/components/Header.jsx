import { useEffect, useRef, useState } from 'react'
import { Link, NavLink, useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import { api, ar } from '../api'
import { useAuth } from '../auth'
import { useCart } from '../cart'
import Logo from './Logo'
import Notifications from './Notifications'
import { Cart as CartIcon, ChevronDown, Menu, Phone, Search, User, Wallet as WalletIcon } from './Icons'

/** En-tête de marketplace : barre sombre (recherche, compte, panier) + barre de navigation. */
export default function Header() {
  const { user, wallet, logout } = useAuth()
  const { count } = useCart()
  const nav = useNavigate()
  const loc = useLocation()
  const [sp] = useSearchParams()
  const [q, setQ] = useState(sp.get('q') || '')
  const [open, setOpen] = useState(null) // 'cat' | 'user' | null
  const [cats, setCats] = useState([])
  const [tel, setTel] = useState('')
  const box = useRef(null)

  useEffect(() => { api('/api/categories').then(setCats).catch(() => {}); api('/api/contact').then((c) => setTel(c.telephone)).catch(() => {}) }, [])
  useEffect(() => { setOpen(null) }, [loc.pathname, loc.search])
  useEffect(() => { setQ(sp.get('q') || '') }, [sp])
  useEffect(() => {
    const close = (e) => { if (box.current && !box.current.contains(e.target)) setOpen(null) }
    document.addEventListener('mousedown', close)
    return () => document.removeEventListener('mousedown', close)
  }, [])

  const chercher = (e) => { e.preventDefault(); nav(q.trim() ? `/?q=${encodeURIComponent(q.trim())}` : '/') }
  const visibles = cats.filter((c) => c.nbArticles > 0)
  const achat = !user || user.role === 'Client'

  return (
    <header className="hd" ref={box}>
      <div className="hd-top">
        <div className="hd-in">
          <Link to="/" className="hd-logo" aria-label="MarketMada, accueil"><Logo clair /></Link>

          <form className="hd-search" onSubmit={chercher} role="search">
            <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Qu’est-ce qui vous ferait plaisir ?" aria-label="Rechercher" />
            <button aria-label="Lancer la recherche"><Search width={20} height={20} /></button>
          </form>

          <div className="hd-right">
            {tel && <a className="hd-phone" href={`tel:${tel.replace(/\D/g, '')}`} title="Contacter l’administration"><span className="circle"><Phone width={16} height={16} /></span><b>{tel}</b></a>}

            {user ? (
              <>
                {wallet && <Link to="/portefeuille" className="solde dark" title="Mon portefeuille"><WalletIcon width={16} height={16} /><b>{ar(wallet.solde)}</b></Link>}
                <Notifications />
              </>
            ) : null}

            <div className="hd-drop">
              <button className="hd-user" onClick={() => setOpen(open === 'user' ? null : 'user')} aria-expanded={open === 'user'}>
                <span className="circle big">{user ? (user.prenom || user.nom || '?').charAt(0).toUpperCase() : <User width={20} height={20} />}</span>
                <span className="hd-user-txt">{user ? <><b>{user.prenom || user.nom}</b><small>{user.role}</small></> : <b>Identifiez-vous ici</b>}</span>
                <ChevronDown width={16} height={16} />
              </button>
              {open === 'user' && (
                <div className="menu-pop right">
                  {user ? (
                    <>
                      <Link to="/compte">Mon compte</Link>
                      {wallet && <Link to="/portefeuille">Mon portefeuille</Link>}
                      {user.role === 'Client' && <Link to="/commandes">Mes commandes</Link>}
                      {user.role === 'Vendeur' && <Link to="/vendeur">Espace vendeur</Link>}
                      {user.role === 'Administrateur' && <Link to="/admin">Administration</Link>}
                      <Link to="/aide">Aide et contact</Link>
                      <button onClick={() => { logout(); nav('/') }}>Déconnexion</button>
                    </>
                  ) : (
                    <>
                      <Link to="/login">Connexion</Link>
                      <Link to="/register">Créer un compte</Link>
                      <Link to="/aide">Aide et contact</Link>
                    </>
                  )}
                </div>
              )}
            </div>

            {achat && (
              <Link to="/panier" className="circle big cart" aria-label="Panier">
                <CartIcon width={20} height={20} />
                <span className="dot">{count}</span>
              </Link>
            )}
          </div>
        </div>
      </div>

      <nav className="hd-nav">
        <div className="hd-in">
          <div className="hd-drop">
            <button className="hd-cats" onClick={() => setOpen(open === 'cat' ? null : 'cat')} aria-expanded={open === 'cat'}>
              <Menu width={18} height={18} /> Toutes nos catégories <ChevronDown width={16} height={16} />
            </button>
            {open === 'cat' && (
              <div className="mega">
                <Link to="/" className="mega-all">Voir tous les articles</Link>
                <div className="mega-grid">
                  {visibles.map((c) => <Link key={c.id} to={`/?categorie=${c.id}`}>{c.libelle} <small>{c.nbArticles}</small></Link>)}
                  {!visibles.length && <span className="muted pad">Aucune catégorie pour le moment.</span>}
                </div>
              </div>
            )}
          </div>

          <Link to="/?tri=recent" className="hd-link">Nouveautés</Link>
          <Link to="/?tri=prix_asc" className="hd-link">Petits prix</Link>
          <Link to="/aide" className="hd-link">Aide et contact</Link>
          <span className="grow" />
          {user?.role === 'Client' && <NavLink to="/commandes" className="hd-link pill-link">Mes commandes</NavLink>}
          {user?.role === 'Vendeur' && <NavLink to="/vendeur" className="hd-link pill-link orange">Espace vendeur</NavLink>}
          {user?.role === 'Administrateur' && <NavLink to="/admin" className="hd-link pill-link orange">Administration</NavLink>}
          {!user && <Link to="/register" className="hd-link pill-link orange">Vendre sur MarketMada</Link>}
        </div>
      </nav>
    </header>
  )
}
