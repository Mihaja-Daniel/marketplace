<?php
namespace App\Controller;

use App\Entity\CompteReception;
use App\Entity\Demande;
use App\Service\WalletService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** L'administrateur valide les dépôts/retraits et gère ses comptes de réception. */
#[Route('/api/admin')]
class AdminWalletController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private WalletService $wallet,
    ) {}

    #[Route('/demandes', methods: ['GET'])]
    public function demandes(Request $r): JsonResponse
    {
        $crit = [];
        if (in_array($t = $r->query->get('type'), [Demande::DEPOT, Demande::RETRAIT], true)) $crit['type'] = $t;
        if ($s = $r->query->get('statut')) $crit['statut'] = $s;
        $list = $this->em->getRepository(Demande::class)->findBy($crit, ['id' => 'DESC'], 300);
        return $this->json(array_map(fn (Demande $d) => $d->toArray(), $list));
    }

    #[Route('/demandes/{id}/valider', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function valider(int $id, Request $r): JsonResponse
    {
        $d = $this->em->find(Demande::class, $id);
        if (!$d) return $this->err('Demande introuvable.', 404);
        $m = $this->body($r)['montant'] ?? null;
        try {
            $this->wallet->valider($d, $this->getUser(), is_numeric($m) ? (float) $m : null);
        } catch (\DomainException $e) {
            return $this->err($e->getMessage(), 409);
        }
        return $this->json($d->toArray());
    }

    #[Route('/demandes/{id}/rejeter', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function rejeter(int $id, Request $r): JsonResponse
    {
        $d = $this->em->find(Demande::class, $id);
        if (!$d) return $this->err('Demande introuvable.', 404);
        try {
            $this->wallet->rejeter($d, $this->getUser(), (string) ($this->body($r)['motif'] ?? ''));
        } catch (\DomainException $e) {
            return $this->err($e->getMessage(), 409);
        }
        return $this->json($d->toArray());
    }

    // ----- Comptes de réception (vrais numéros / cartes / adresses crypto) -----

    #[Route('/comptes-reception', methods: ['GET'])]
    public function comptes(): JsonResponse
    {
        $list = $this->em->getRepository(CompteReception::class)->findBy([], ['type' => 'ASC', 'id' => 'ASC']);
        return $this->json(array_map(fn (CompteReception $c) => $c->toArray(), $list));
    }

    private function remplir(CompteReception $c, array $d): ?string
    {
        $type = (string) ($d['type'] ?? '');
        if (!in_array($type, WalletService::MODES, true)) return 'Type invalide.';
        if (trim($d['titulaire'] ?? '') === '') return 'Le titulaire est obligatoire.';
        if (trim($d['numero'] ?? '') === '') return 'Le numéro / adresse est obligatoire.';
        $c->type = $type;
        $c->titulaire = mb_substr(trim($d['titulaire']), 0, 150);
        $c->numero = mb_substr(trim($d['numero']), 0, 300);
        $c->instructions = ($d['instructions'] ?? '') !== '' ? (string) $d['instructions'] : null;
        if (array_key_exists('actif', $d)) $c->actif = (bool) $d['actif'];
        return null;
    }

    #[Route('/comptes-reception', methods: ['POST'])]
    public function creerCompte(Request $r): JsonResponse
    {
        $c = new CompteReception();
        if ($e = $this->remplir($c, $this->body($r))) return $this->err($e);
        $this->em->persist($c);
        $this->em->flush();
        return $this->json($c->toArray(), 201);
    }

    #[Route('/comptes-reception/{id}', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function modifierCompte(int $id, Request $r): JsonResponse
    {
        $c = $this->em->find(CompteReception::class, $id);
        if (!$c) return $this->err('Compte introuvable.', 404);
        if ($e = $this->remplir($c, $this->body($r))) return $this->err($e);
        $this->em->flush();
        return $this->json($c->toArray());
    }

    #[Route('/comptes-reception/{id}', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimerCompte(int $id): JsonResponse
    {
        $c = $this->em->find(CompteReception::class, $id);
        if (!$c) return $this->err('Compte introuvable.', 404);
        $this->em->remove($c);
        $this->em->flush();
        return $this->json(['ok' => true]);
    }
}
