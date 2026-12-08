import { useId } from 'react'

/** Logo MarketMada : un sac de courses (marketplace) portant un « M », avec un point orange (le soleil). */
export function LogoMark({ size = 40 }) {
  const id = useId()
  return (
    <svg width={size} height={size} viewBox="0 0 48 48" role="img" aria-label="MarketMada">
      <defs>
        <linearGradient id={id} x1="0" y1="0" x2="1" y2="1">
          <stop offset="0" stopColor="#6366f1" /><stop offset="1" stopColor="#8b5cf6" />
        </linearGradient>
      </defs>
      <path d="M17 17v-3a7 7 0 0 1 14 0v3" fill="none" stroke={`url(#${id})`} strokeWidth="3.6" strokeLinecap="round" />
      <path d="M8 17h32l-2.3 22.2a4 4 0 0 1-4 3.6H14.3a4 4 0 0 1-4-3.6z" fill={`url(#${id})`} />
      <path d="M16 36V25.5l8 7.2 8-7.2V36" fill="none" stroke="#fff" strokeWidth="3.2" strokeLinecap="round" strokeLinejoin="round" />
      <circle cx="38" cy="10" r="3.4" fill="#fb923c" />
    </svg>
  )
}

/** Logo + nom. `clair` = pour fond sombre. */
export default function Logo({ clair = false, size = 38 }) {
  return (
    <span className={clair ? 'logo-full clair' : 'logo-full'}>
      <LogoMark size={size} />
      <span className="logo-txt">
        <b>Market<em>Mada</em></b>
        <small>marketplace</small>
      </span>
    </span>
  )
}
