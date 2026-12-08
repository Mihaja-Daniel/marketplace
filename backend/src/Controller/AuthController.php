<?php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Vendeur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
    ) {}

    #[Route('/api/register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $d = $this->body($request);
        $email = strtolower(trim($d['email'] ?? ''));
        $role = $d['role'] ?? User::CLIENT;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return $this->err('Email invalide.');
        if (strlen($d['password'] ?? '') < 8) return $this->err('Mot de passe : 8 caractères minimum.');
        if (trim($d['nom'] ?? '') === '') return $this->err('Le nom est obligatoire.');
        // RG1 : seuls Client et Vendeur peuvent s'inscrire
        if (!in_array($role, [User::CLIENT, User::VENDEUR], true)) return $this->err('Rôle invalide.');
        if ($this->em->getRepository(User::class)->findOneBy(['email' => $email])) {
            return $this->err('Cet email est déjà utilisé.', 409);
        }

        $u = new User();
        $u->nom = trim($d['nom']);
        $u->prenom = trim($d['prenom'] ?? '');
        $u->email = $email;
        $u->telephone = $d['telephone'] ?? null;
        $u->role = $role;
        $u->password = $this->hasher->hashPassword($u, $d['password']);
        $u->apiToken = bin2hex(random_bytes(32));
        $this->em->persist($u);

        if ($role === User::VENDEUR) {
            $v = new Vendeur();
            $v->user = $u;
            $v->nomEntreprise = trim($d['nomEntreprise'] ?? '') ?: $u->nom;
            $this->em->persist($v);
        }
        $this->em->flush();

        return $this->json(['token' => $u->apiToken, 'user' => $u->toArray()], 201);
    }

    /** Trouve le compte par email ou par numéro de téléphone (uniquement si le numéro est unique). */
    private function trouver(string $ident): ?User
    {
        $repo = $this->em->getRepository(User::class);
        if (str_contains($ident, '@')) {
            return $repo->findOneBy(['email' => strtolower($ident)]);
        }
        $chiffres = preg_replace('/\D/', '', $ident);
        if (strlen($chiffres) < 9) {
            return null;
        }
        $ids = $this->em->getConnection()->fetchFirstColumn(
            "SELECT id FROM utilisateur WHERE telephone IS NOT NULL AND right(regexp_replace(telephone, '\\D', '', 'g'), 9) = ?",
            [substr($chiffres, -9)]
        );
        return count($ids) === 1 ? $repo->find($ids[0]) : null;
    }

    #[Route('/api/login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $d = $this->body($request);
        $u = $this->trouver(trim((string) ($d['identifiant'] ?? $d['email'] ?? '')));
        $now = new \DateTimeImmutable();
        if ($u && $u->connexionBloqueJusqua && $u->connexionBloqueJusqua > $now) {
            $min = (int) ceil(($u->connexionBloqueJusqua->getTimestamp() - $now->getTimestamp()) / 60);
            return $this->err('Trop de tentatives échouées. Réessayez dans '.$min.' min.', 429);
        }
        if (!$u || !$this->hasher->isPasswordValid($u, $d['password'] ?? '')) {
            if ($u) {
                $u->echecsConnexion++;
                if ($u->echecsConnexion >= 5) { // anti force brute : blocage 15 min
                    $u->connexionBloqueJusqua = $now->modify('+15 minutes');
                    $u->echecsConnexion = 0;
                }
                $this->em->flush();
            }
            return $this->err('Identifiants incorrects.', 401);
        }
        if (!$u->actif) return $this->err('Compte suspendu.', 403);
        $u->echecsConnexion = 0;
        $u->connexionBloqueJusqua = null;

        $u->apiToken = bin2hex(random_bytes(32));
        $this->em->flush();
        return $this->json(['token' => $u->apiToken, 'user' => $u->toArray()]);
    }

    #[Route('/api/me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        return $this->json($this->getUser()->toArray());
    }
}
