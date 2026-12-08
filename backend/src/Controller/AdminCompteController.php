<?php
namespace App\Controller;

use App\Entity\JournalAdmin;
use App\Entity\User;
use App\Service\NotificationService;
use App\Service\SecuriteService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/** Récupération de compte : l'admin réinitialise un mot de passe oublié (mot de passe temporaire à usage unique). */
#[Route('/api/admin')]
class AdminCompteController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private NotificationService $notifs,
    ) {}

    /** 10 caractères lisibles (sans 0/O/1/l/I), au moins 3 chiffres. */
    private function genererMotDePasse(): string
    {
        $lettres = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz';
        $chiffres = '23456789';
        $c = [];
        for ($i = 0; $i < 7; $i++) $c[] = $lettres[random_int(0, strlen($lettres) - 1)];
        for ($i = 0; $i < 3; $i++) $c[] = $chiffres[random_int(0, strlen($chiffres) - 1)];
        for ($i = count($c) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$c[$i], $c[$j]] = [$c[$j], $c[$i]];
        }
        return implode('', $c);
    }

    #[Route('/utilisateurs/{id}/reinitialiser-mdp', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reinitialiser(int $id, Request $r): JsonResponse
    {
        $u = $this->em->find(User::class, $id);
        if (!$u) return $this->err('Utilisateur introuvable.', 404);
        if ($u->role === User::ADMIN) return $this->err('Le mot de passe d\'un administrateur se change depuis « Mon compte ».', 403);

        $aussiPin = (bool) ($this->body($r)['pin'] ?? false);
        $mdp = $this->genererMotDePasse();

        $u->password = $this->hasher->hashPassword($u, $mdp);
        $u->mdpTemporaire = true;                       // doit être changé à la prochaine connexion
        $u->apiToken = null;                            // déconnecte tous ses appareils
        $u->echecsConnexion = 0;                        // débloque le compte
        $u->connexionBloqueJusqua = null;
        $u->securiteChangeeLe = new \DateTimeImmutable(); // retraits suspendus (anti prise de contrôle)
        if ($aussiPin) {
            $u->pinHash = null;
            $u->pinEchecs = 0;
            $u->pinBloqueJusqua = null;
        }

        $this->notifs->notifier($u, 'securite', 'Mot de passe réinitialisé',
            'L\'administration a réinitialisé votre mot de passe. Changez-le dès maintenant. Par sécurité, les retraits sont suspendus '
            .SecuriteService::DELAI_APRES_CHANGEMENT_HEURES.' h'.($aussiPin ? ' et votre code de sécurité doit être redéfini.' : '.'), '/compte');

        $j = new JournalAdmin();
        $j->adminEmail = $this->getUser()->getUserIdentifier();
        $j->cibleEmail = $u->email;
        $j->action = 'Réinitialisation mot de passe';
        $j->detail = $aussiPin ? 'Code PIN réinitialisé également' : null;
        $this->em->persist($j);
        $this->em->flush();

        return $this->json(['motDePasseTemporaire' => $mdp, 'user' => $u->toArray()]);
    }

    #[Route('/journal', methods: ['GET'])]
    public function journal(): JsonResponse
    {
        $list = $this->em->getRepository(JournalAdmin::class)->findBy([], ['id' => 'DESC'], 100);
        return $this->json(array_map(fn (JournalAdmin $j) => $j->toArray(), $list));
    }
}
