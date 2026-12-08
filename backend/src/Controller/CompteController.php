<?php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Vendeur;
use App\Service\NotificationService;
use App\Service\SecuriteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/** Gestion du compte : profil, mot de passe, code de sécurité du portefeuille, sessions. */
#[Route('/api/compte')]
class CompteController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private SecuriteService $securite,
        private NotificationService $notifs,
    ) {}

    private function vendeur(User $u): ?Vendeur
    {
        return $u->role === User::VENDEUR ? $this->em->getRepository(Vendeur::class)->findOneBy(['user' => $u]) : null;
    }

    private function vue(User $u): array
    {
        return [
            'user' => $u->toArray(),
            'boutique' => $this->vendeur($u)?->nomEntreprise,
            'securite' => $this->securite->statut($u),
        ];
    }

    #[Route('', methods: ['GET'])]
    public function voir(): JsonResponse
    {
        return $this->json($this->vue($this->getUser()));
    }

    #[Route('', methods: ['PUT'])]
    public function modifier(Request $r): JsonResponse
    {
        /** @var User $u */
        $u = $this->getUser();
        $d = $this->body($r);

        $nom = trim((string) ($d['nom'] ?? ''));
        if ($nom === '') return $this->err('Le nom est obligatoire.');
        $tel = trim((string) ($d['telephone'] ?? ''));
        if ($tel !== '' && !preg_match('/^[0-9 +().-]{6,30}$/', $tel)) return $this->err('Numéro de téléphone invalide.');

        $email = strtolower(trim((string) ($d['email'] ?? $u->email)));
        if ($email !== $u->email) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return $this->err('Email invalide.');
            if (!$this->hasher->isPasswordValid($u, (string) ($d['motDePasse'] ?? ''))) {
                return $this->err('Pour changer d\'email, saisissez votre mot de passe actuel.', 403);
            }
            if ($this->em->getRepository(User::class)->findOneBy(['email' => $email])) return $this->err('Cet email est déjà utilisé.', 409);
            $u->email = $email;
            $u->securiteChangeeLe = new \DateTimeImmutable();
            $this->notifs->notifier($u, 'securite', 'Email modifié', 'Votre email de connexion a été modifié. Par sécurité, les retraits sont suspendus '
                .SecuriteService::DELAI_APRES_CHANGEMENT_HEURES.' h.', '/compte');
        }

        $u->nom = mb_substr($nom, 0, 100);
        $u->prenom = mb_substr(trim((string) ($d['prenom'] ?? '')), 0, 100);
        $u->telephone = $tel !== '' ? $tel : null;

        if ($v = $this->vendeur($u)) {
            $boutique = trim((string) ($d['nomEntreprise'] ?? ''));
            if ($boutique === '') return $this->err('Le nom de la boutique est obligatoire.');
            $v->nomEntreprise = mb_substr($boutique, 0, 150);
        }
        $this->em->flush();
        return $this->json($this->vue($u));
    }

    #[Route('/mot-de-passe', methods: ['POST'])]
    public function motDePasse(Request $r): JsonResponse
    {
        /** @var User $u */
        $u = $this->getUser();
        $d = $this->body($r);
        $nouveau = (string) ($d['nouveau'] ?? '');

        if (!$this->hasher->isPasswordValid($u, (string) ($d['actuel'] ?? ''))) return $this->err('Mot de passe actuel incorrect.', 403);
        if (strlen($nouveau) < 8) return $this->err('Le nouveau mot de passe doit contenir au moins 8 caractères.');
        if ($nouveau === ($d['actuel'] ?? '')) return $this->err('Le nouveau mot de passe doit être différent de l\'ancien.');

        $u->password = $this->hasher->hashPassword($u, $nouveau);
        $u->apiToken = bin2hex(random_bytes(32)); // déconnecte les autres appareils
        $u->mdpTemporaire = false;
        $u->securiteChangeeLe = new \DateTimeImmutable();
        $this->notifs->notifier($u, 'securite', 'Mot de passe modifié',
            'Votre mot de passe a été changé. Par sécurité, les retraits sont suspendus '.SecuriteService::DELAI_APRES_CHANGEMENT_HEURES.' h. Si ce n\'est pas vous, contactez l\'administration.', '/compte');
        $this->em->flush();
        return $this->json(['token' => $u->apiToken] + $this->vue($u));
    }

    /** Définit ou change le code de sécurité (PIN) exigé pour les retraits. */
    #[Route('/pin', methods: ['POST'])]
    public function pin(Request $r): JsonResponse
    {
        /** @var User $u */
        $u = $this->getUser();
        $d = $this->body($r);
        if (!$this->hasher->isPasswordValid($u, (string) ($d['motDePasse'] ?? ''))) return $this->err('Mot de passe incorrect.', 403);
        $existait = $u->pinHash !== null;
        try {
            $this->securite->definirPin($u, (string) ($d['pin'] ?? ''));
        } catch (\InvalidArgumentException $e) {
            return $this->err($e->getMessage(), 422);
        }
        $this->notifs->notifier($u, 'securite', $existait ? 'Code de sécurité modifié' : 'Code de sécurité défini',
            $existait ? 'Votre code de sécurité a été changé. Par sécurité, les retraits sont suspendus '.SecuriteService::DELAI_APRES_CHANGEMENT_HEURES.' h.'
                      : 'Votre code de sécurité protège désormais vos retraits.', '/compte');
        $this->em->flush();
        return $this->json($this->vue($u));
    }

    /** Déconnecte tous les autres appareils (nouveau jeton pour la session actuelle). */
    #[Route('/deconnexion-globale', methods: ['POST'])]
    public function deconnexionGlobale(): JsonResponse
    {
        /** @var User $u */
        $u = $this->getUser();
        $u->apiToken = bin2hex(random_bytes(32));
        $this->em->flush();
        return $this->json(['token' => $u->apiToken]);
    }
}
