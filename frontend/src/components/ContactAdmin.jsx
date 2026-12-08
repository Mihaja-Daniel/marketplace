import { useEffect, useState } from 'react'
import { api } from '../api'
import { Chat, Mail, Phone } from './Icons'

const chiffres = (s) => (s || '').replace(/\D/g, '')
// Numéro malgache : 034… -> 261 34…
const intl = (s) => { const d = chiffres(s); return d.startsWith('261') ? d : '261' + d.replace(/^0/, '') }

/** Encadré « Contacter l'administration » : appel, WhatsApp, email (réglés par l'admin). */
export default function ContactAdmin({ identifiant = '', urgent = false, sujet = 'mot de passe', dark = false }) {
  const [c, setC] = useState(null)
  useEffect(() => { api('/api/contact').then(setC).catch(() => {}) }, [])
  if (!c) return null

  const texte = `Bonjour, j'ai un problème de connexion sur MarketMada (${sujet}).${identifiant ? ` Mon identifiant : ${identifiant}.` : ''} Merci de vérifier mon identité et de m'aider à récupérer mon compte.`
  const wa = c.whatsapp || c.telephone

  return (
    <div className={`contact${urgent ? ' urgent' : ''}${dark ? ' dark' : ''}`}>
      <b>Besoin d’aide ? Contactez l’administration</b>
      <span className="muted">{c.horaires}</span>
      <div className="contact-btns">
        {c.telephone && <a className="btn ghost sm" href={`tel:${chiffres(c.telephone)}`}><Phone width={15} height={15} /> {c.telephone}</a>}
        {wa && <a className="btn ghost sm" target="_blank" rel="noreferrer" href={`https://wa.me/${intl(wa)}?text=${encodeURIComponent(texte)}`}><Chat width={15} height={15} /> WhatsApp</a>}
        {c.email && <a className="btn ghost sm" href={`mailto:${c.email}?subject=${encodeURIComponent('Aide connexion MarketMada')}&body=${encodeURIComponent(texte)}`}><Mail width={15} height={15} /> {c.email}</a>}
      </div>
    </div>
  )
}
