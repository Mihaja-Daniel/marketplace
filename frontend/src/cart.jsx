import { createContext, useContext, useEffect, useState } from 'react'

const Ctx = createContext(null)
export const useCart = () => useContext(Ctx)

/** Panier client (multi-vendeurs), conservé dans le navigateur. */
export function CartProvider({ children }) {
  const [items, setItems] = useState(() => JSON.parse(sessionStorage.getItem('cart') || '[]'))
  useEffect(() => sessionStorage.setItem('cart', JSON.stringify(items)), [items])

  const add = (a, qty = 1) =>
    setItems((cur) => {
      const f = cur.find((i) => i.id === a.id)
      if (f) return cur.map((i) => (i.id === a.id ? { ...i, quantite: Math.min(i.quantite + qty, a.stockActuel) } : i))
      return [...cur, { id: a.id, titre: a.titre, prix: a.prixUnitaire, vendeur: a.vendeur.nomEntreprise, stock: a.stockActuel, quantite: Math.min(qty, a.stockActuel) }]
    })
  const setQty = (id, q) => setItems((cur) => cur.map((i) => (i.id === id ? { ...i, quantite: Math.max(1, Math.min(q, i.stock)) } : i)))
  const remove = (id) => setItems((cur) => cur.filter((i) => i.id !== id))
  const clear = () => setItems([])
  const total = items.reduce((s, i) => s + i.prix * i.quantite, 0)
  const count = items.reduce((s, i) => s + i.quantite, 0)

  return <Ctx.Provider value={{ items, add, setQty, remove, clear, total, count }}>{children}</Ctx.Provider>
}
