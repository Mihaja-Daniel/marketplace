import { useCallback, useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { api } from '../api'
import { Bell } from './Icons'

const ago = (s) => {
  const t = new Date(s.replace(' ', 'T')).getTime()
  const m = Math.max(0, Math.round((Date.now() - t) / 60000))
  if (m < 1) return "à l'instant"
  if (m < 60) return `il y a ${m} min`
  if (m < 1440) return `il y a ${Math.round(m / 60)} h`
  return `il y a ${Math.round(m / 1440)} j`
}

/** Cloche d'alertes (rafraîchie toutes les 15 s) + bandeau lors d'une nouvelle alerte. */
export default function Notifications() {
  const [data, setData] = useState({ nonLues: 0, items: [] })
  const [open, setOpen] = useState(false)
  const [toast, setToast] = useState(null)
  const prev = useRef(null)
  const box = useRef(null)
  const nav = useNavigate()

  const load = useCallback(async () => {
    try {
      const d = await api('/api/notifications')
      if (prev.current !== null && d.nonLues > prev.current) {
        setToast(d.items.find((i) => !i.lu) || null)
        setTimeout(() => setToast(null), 7000)
      }
      prev.current = d.nonLues
      setData(d)
    } catch { /* silencieux */ }
  }, [])

  useEffect(() => {
    load()
    const t = setInterval(load, 15000)
    return () => clearInterval(t)
  }, [load])

  useEffect(() => {
    const close = (e) => { if (box.current && !box.current.contains(e.target)) setOpen(false) }
    document.addEventListener('mousedown', close)
    return () => document.removeEventListener('mousedown', close)
  }, [])

  const lireTout = async () => { await api('/api/notifications/lire', { method: 'POST', body: {} }); load() }
  const ouvrir = async (n) => {
    if (!n.lu) await api('/api/notifications/lire', { method: 'POST', body: { id: n.id } })
    setOpen(false); setToast(null); load()
    if (n.lien) nav(n.lien)
  }

  return (
    <>
      <div className="notif" ref={box}>
        <button className="icon-btn" onClick={() => setOpen(!open)} aria-label="Notifications">
          <Bell />
          {data.nonLues > 0 && <span className="dot">{data.nonLues > 9 ? '9+' : data.nonLues}</span>}
        </button>
        {open && (
          <div className="notif-pop">
            <div className="notif-head">
              <b>Notifications</b>
              {data.nonLues > 0 && <button className="link" onClick={lireTout}>Tout marquer comme lu</button>}
            </div>
            <div className="notif-list">
              {data.items.map((n) => (
                <button key={n.id} className={n.lu ? 'notif-item' : 'notif-item unread'} onClick={() => ouvrir(n)}>
                  <b>{n.titre}</b>
                  <span>{n.message}</span>
                  <small>{ago(n.date)}</small>
                </button>
              ))}
              {!data.items.length && <p className="muted pad">Aucune notification.</p>}
            </div>
          </div>
        )}
      </div>
      {toast && (
        <button className="toast" onClick={() => ouvrir(toast)}>
          <Bell /> <div><b>{toast.titre}</b><span>{toast.message}</span></div>
        </button>
      )}
    </>
  )
}
