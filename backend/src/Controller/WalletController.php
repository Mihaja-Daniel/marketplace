<?php
namespace App\Controller;

use App\Entity\Demande;
use App\Entity\Mouvement;
use App\Service\WalletService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Portefeuille du client ou du vendeur : solde, dépôts, retraits, historique. */
#[Route('/api/portefeuille')]
class WalletController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private WalletService $wallet,
    ) {}

    #[Route('', methods: ['GET'])]
    public function resume(): JsonResponse
    {
        return $this->json($this->wallet->resume($this->getUser()));
    }

    #[Route('/mouvements', methods: ['GET'])]
    public function mouvements(): JsonResponse
    {
        $list = $this->em->getRepository(Mouvement::class)->findBy(['user' => $this->getUser()], ['id' => 'DESC'], 100);
        return $this->json(array_map(fn (Mouvement $m) => $m->toArray(), $list));
    }

    #[Route('/demandes', methods: ['GET'])]
    public function demandes(): JsonResponse
    {
        $list = $this->em->getRepository(Demande::class)->findBy(['user' => $this->getUser()], ['id' => 'DESC'], 100);
        return $this->json(array_map(fn (Demande $d) => $d->toArray(), $list));
    }

    /** Dépôt : l'utilisateur a envoyé l'argent réel à l'admin et déclare son envoi. */
    #[Route('/depot', methods: ['POST'])]
    public function depot(Request $r): JsonResponse
    {
        $d = $this->body($r);
        try {
            $dem = $this->wallet->creerDepot(
                $this->getUser(), (float) ($d['montant'] ?? 0), (string) ($d['mode'] ?? ''),
                (int) ($d['compteId'] ?? 0), (string) ($d['reference'] ?? '')
            );
        } catch (\InvalidArgumentException $e) {
            return $this->err($e->getMessage(), 422);
        }
        return $this->json($dem->toArray(), 201);
    }

    #[Route('/retrait', methods: ['POST'])]
    public function retrait(Request $r): JsonResponse
    {
        $d = $this->body($r);
        try {
            $dem = $this->wallet->creerRetrait(
                $this->getUser(), (float) ($d['montant'] ?? 0), (string) ($d['mode'] ?? ''), (string) ($d['destination'] ?? ''), (string) ($d['pin'] ?? '')
            );
        } catch (\InvalidArgumentException $e) {
            return $this->err($e->getMessage(), 422);
        }
        return $this->json($dem->toArray(), 201);
    }

    #[Route('/demandes/{id}', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function annuler(int $id): JsonResponse
    {
        $d = $this->em->find(Demande::class, $id);
        if (!$d) return $this->err('Demande introuvable.', 404);
        try {
            $this->wallet->annuler($d, $this->getUser());
        } catch (\InvalidArgumentException $e) {
            return $this->err($e->getMessage(), 409);
        }
        return $this->json(['ok' => true]);
    }
}
