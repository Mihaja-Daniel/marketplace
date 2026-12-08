import { Link } from 'react-router-dom'
import ContactAdmin from '../components/ContactAdmin'

const FAQ = [
  ['J’ai oublié mon mot de passe', 'Contactez l’administration (ci-dessous). Après vérification de votre identité, elle vous remet un mot de passe temporaire que vous devrez remplacer dès votre connexion.'],
  ['J’ai oublié mon email', 'Connectez-vous avec votre numéro de téléphone (onglet « Avec mon téléphone »), à condition qu’il soit enregistré dans votre profil.'],
  ['J’ai oublié mon code de sécurité (PIN)', 'Connectez-vous, ouvrez « Mon compte » et définissez un nouveau code avec votre mot de passe. Les retraits sont alors suspendus 24 h par sécurité.'],
  ['Mon compte est bloqué', 'Après 5 mots de passe erronés, la connexion est bloquée 15 minutes. Attendez ou contactez l’administration.'],
  ['Quand le vendeur est-il payé ?', 'Votre argent est bloqué en sécurité jusqu’à la livraison. Confirmez la réception de l’article pour libérer le paiement au vendeur.'],
  ['Comment retirer mon argent ?', 'Portefeuille → Retirer, avec votre code de sécurité. L’administration vous envoie l’argent puis valide la demande.'],
]

export default function Aide() {
  return (
    <div className="account">
      <div className="page-head"><h1>Aide et contact</h1><p className="muted">Réponses rapides et moyens de joindre l’administration.</p></div>
      <ContactAdmin sujet="demande d'aide" />
      <section className="panel">
        <h3>Questions fréquentes</h3>
        {FAQ.map(([q, r]) => <details key={q} className="faq"><summary>{q}</summary><p>{r}</p></details>)}
      </section>
      <p className="muted"><Link to="/login">← Retour à la connexion</Link></p>
    </div>
  )
}
