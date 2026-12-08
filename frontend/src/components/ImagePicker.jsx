import { useState } from 'react'
import { imgSrc, uploadImage } from '../api'
import { Image } from './Icons'

/** Le vendeur choisit une photo sur son ordinateur/téléphone : elle est envoyée automatiquement. */
export default function ImagePicker({ value, onChange, compact = false }) {
  const [busy, setBusy] = useState(false)
  const [err, setErr] = useState('')

  const pick = async (e) => {
    const f = e.target.files[0]
    e.target.value = ''
    if (!f) return
    setBusy(true); setErr('')
    try { onChange(await uploadImage(f)) } catch (x) { setErr(x.message) } finally { setBusy(false) }
  }

  return (
    <div className={compact ? 'imgpick compact' : 'imgpick'}>
      <div className="imgpick-prev">{value ? <img src={imgSrc(value)} alt="" /> : <Image width={compact ? 18 : 28} height={compact ? 18 : 28} />}</div>
      <div className="imgpick-act">
        <label className="btn ghost sm file-btn">
          {busy ? 'Envoi…' : value ? 'Changer' : compact ? 'Photo' : 'Choisir une photo'}
          <input type="file" accept="image/*" onChange={pick} hidden />
        </label>
        {value && !compact && <button type="button" className="link" onClick={() => onChange('')}>Retirer</button>}
        {err && <small className="err-txt">{err}</small>}
      </div>
    </div>
  )
}
