import { Navigate, Route, Routes, useLocation } from 'react-router-dom'
import { useAuth } from './auth'
import Catalogue from './pages/Catalogue'
import ArticleDetail from './pages/ArticleDetail'
import Login from './pages/Login'
import Register from './pages/Register'
import Cart from './pages/Cart'
import Orders from './pages/Orders'
import Invoice from './pages/Invoice'
import Wallet from './pages/Wallet'
import Compte from './pages/Compte'
import Aide from './pages/Aide'
import VendeurDashboard from './pages/VendeurDashboard'
import AdminDashboard from './pages/AdminDashboard'
import Header from './components/Header'
import Footer from './components/Footer'

/** Séparation stricte des rôles (RO1). */
function Protected({ role, children }) {
  const { user } = useAuth()
  if (!user) return <Navigate to="/login" replace />
  if (role && ![].concat(role).includes(user.role)) return <Navigate to="/" replace />
  return children
}

export default function App() {
  const { user } = useAuth()
  const loc = useLocation()
  const doitChanger = !!user?.mdpTemporaire && loc.pathname !== '/compte'

  // Connexion / inscription : écran plein, sans en-tête ni pied de page
  if (['/login', '/register'].includes(loc.pathname)) {
    return (
      <Routes>
        <Route path="/login" element={<Login />} />
        <Route path="/register" element={<Register />} />
      </Routes>
    )
  }

  return (
    <div className="app">
      <Header />

      <main className="container">
        {doitChanger && <Navigate to="/compte" replace />}
        <Routes>
          <Route path="/" element={<Catalogue />} />
          <Route path="/article/:id" element={<ArticleDetail />} />
          <Route path="/login" element={<Login />} />
          <Route path="/aide" element={<Aide />} />
          <Route path="/register" element={<Register />} />
          <Route path="/panier" element={<Cart />} />
          <Route path="/commandes" element={<Protected role="Client"><Orders /></Protected>} />
          <Route path="/facture/:id" element={<Protected role="Client"><Invoice /></Protected>} />
          <Route path="/compte" element={<Protected><Compte /></Protected>} />
          <Route path="/portefeuille" element={<Protected role={['Client', 'Vendeur']}><Wallet /></Protected>} />
          <Route path="/vendeur" element={<Protected role="Vendeur"><VendeurDashboard /></Protected>} />
          <Route path="/admin" element={<Protected role="Administrateur"><AdminDashboard /></Protected>} />
          <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
      </main>

      <Footer />
    </div>
  )
}
