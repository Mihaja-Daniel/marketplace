import { useState } from 'react'
import { Eye, EyeOff } from './Icons'

/** Champ mot de passe avec bouton « œil » pour afficher / masquer. */
export default function PasswordInput(props) {
  const [vu, setVu] = useState(false)
  return (
    <div className="pw-wrap">
      <input {...props} type={vu ? 'text' : 'password'} />
      <button type="button" className="pw-eye" onClick={() => setVu(!vu)} aria-label={vu ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}>
        {vu ? <EyeOff width={18} height={18} /> : <Eye width={18} height={18} />}
      </button>
    </div>
  )
}
