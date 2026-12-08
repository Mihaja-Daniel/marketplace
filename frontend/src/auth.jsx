import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import { api } from './api'

const Ctx = createContext(null)
export const useAuth = () => useContext(Ctx)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => JSON.parse(sessionStorage.getItem('user') || 'null'))
  const [wallet, setWallet] = useState(null) // { solde, disponible, enAttenteRetrait, minDepot, minRetrait, modes, comptes }

  const save = ({ token, user }) => {
    sessionStorage.setItem('token', token)
    sessionStorage.setItem('user', JSON.stringify(user))
    setUser(user)
    return user
  }
  const login = async (email, password) => save(await api('/api/login', { method: 'POST', body: { identifiant: email, password } }))
  const register = async (data) => save(await api('/api/register', { method: 'POST', body: data }))
  const logout = () => {
    sessionStorage.removeItem('token')
    sessionStorage.removeItem('user')
    setUser(null)
    setWallet(null)
  }

  const updateUser = (u) => { sessionStorage.setItem('user', JSON.stringify(u)); setUser(u) }
  const updateToken = (t) => sessionStorage.setItem('token', t)

  // Le portefeuille concerne les clients et les vendeurs
  const refreshWallet = useCallback(async () => {
    if (!user || !['Client', 'Vendeur'].includes(user.role)) return setWallet(null)
    try { setWallet(await api('/api/portefeuille')) } catch { /* ignoré : la barre reste vide */ }
  }, [user])
  useEffect(() => { refreshWallet() }, [refreshWallet])

  return <Ctx.Provider value={{ user, wallet, refreshWallet, updateUser, updateToken, login, register, logout }}>{children}</Ctx.Provider>
}
