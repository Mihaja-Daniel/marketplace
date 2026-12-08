const BASE = import.meta.env.VITE_API_URL || 'http://localhost:8000'
const PUBLIC = ['/api/login', '/api/register']

// La session est propre à l'onglet : fermer l'onglet/navigateur = déconnexion
// (on peut ainsi tester client et vendeur dans deux onglets différents).
const store = sessionStorage

async function call(path, { method, body, form }, withToken) {
  const headers = {}
  const token = store.getItem('token')
  if (token && withToken) headers.Authorization = `Bearer ${token}`
  if (body) headers['Content-Type'] = 'application/json'
  let res
  try {
    res = await fetch(BASE + path, { method, headers, body: form ?? (body ? JSON.stringify(body) : undefined) })
  } catch {
    throw new Error("Impossible de joindre l'API (" + BASE + "). Le serveur Symfony est-il démarré ?")
  }
  const data = await res.json().catch(() => ({}))
  return { res, data }
}

export async function api(path, { method = 'GET', body, form } = {}) {
  const opts = { method, body, form }
  let { res, data } = await call(path, opts, !PUBLIC.includes(path))

  // Jeton périmé (ex. base réinitialisée) : on se déconnecte proprement et on retente en anonyme
  if (res.status === 401 && store.getItem('token') && !PUBLIC.includes(path)) {
    store.removeItem('token')
    store.removeItem('user')
    ;({ res, data } = await call(path, opts, false))
    if (res.status === 401) {
      window.location.href = '/login'
      throw new Error('Session expirée, veuillez vous reconnecter.')
    }
  }
  if (!res.ok) throw new Error(data.error || data.message || `Erreur ${res.status}`)
  return data
}

export const ar = (n) => `${Number(n || 0).toLocaleString('fr-FR')} Ar`

/** URL affichable d'une image d'article (chemin local '/uploads/…' ou lien http). */
export const imgSrc = (u) => (!u ? null : u.startsWith('/') ? BASE + u : u)

/** Réduit la photo (1200 px max, JPEG) avant envoi : plus rapide et sans limite de poids. */
export function compressImage(file, maxSide = 1200, quality = 0.85) {
  return new Promise((resolve, reject) => {
    const img = new Image()
    const url = URL.createObjectURL(file)
    img.onload = () => {
      const k = Math.min(1, maxSide / Math.max(img.width, img.height))
      const c = document.createElement('canvas')
      c.width = Math.round(img.width * k)
      c.height = Math.round(img.height * k)
      const ctx = c.getContext('2d')
      ctx.fillStyle = '#fff'
      ctx.fillRect(0, 0, c.width, c.height)
      ctx.drawImage(img, 0, 0, c.width, c.height)
      URL.revokeObjectURL(url)
      c.toBlob((b) => (b ? resolve(b) : reject(new Error('Image illisible.'))), 'image/jpeg', quality)
    }
    img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Ce fichier n’est pas une image lisible.')) }
    img.src = url
  })
}

export async function uploadImage(file) {
  const blob = await compressImage(file)
  const fd = new FormData()
  fd.append('image', blob, 'photo.jpg')
  const { url } = await api('/api/vendeur/images', { method: 'POST', form: fd })
  return url
}
