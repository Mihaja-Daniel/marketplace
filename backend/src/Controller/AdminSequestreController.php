<?php
namespace App\Controller;

use App\Entity\LigneCommande;
use App\Entity\Reversement;
use App\Service\FinanceService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/** Fonds en séquestre : suivi et arbitrage des litiges par l'administrateur. */
#[Route('/api/admin/sequestres')]
class AdminSequestreController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private FinanceService $finance,
    ) {}

    #[Route('', methods: ['GET'])]
    public function liste(): JsonResponse
    {
        $this->finance->libererAuto();
        $list = $this->em->getRepository(Reversement::class)->findBy(['statutReversement' => 'Bloqué'], ['id' => 'DESC'], 200);
        return $this->json(array_map(function (Reversement $r) {
            $c = $r->paiement->commande;
            return [
                'id' => $r->id, 'commandeId' => $c->id,
                'date' => $c->dateCommande->format('Y-m-d H:i'),
                'vendeur' => $r->vendeur->nomEntreprise,
                'client' => trim($c->client->prenom.' '.$c->client->nom),
                'montantBrut' => (float) $r->montantBrut, 'montantNet' => (float) $r->montantNet,
                'lignes' => array_map(fn (LigneCommande $l) => [
                    'titre' => $l->article->titre, 'quantite' => $l->quantiteCommandee,
                    'statutLivraison' => $l->statutLivraison, 'confirme' => $l->confirmeLe !== null,
                ], $this->finance->lignesDuVendeur($c, $r->vendeur)),
            ];
        }, $list));
    }

    /** Litige tranché en faveur du client : remboursement. */
    #[Route('/{id}/rembourser', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function rembourser(int $id): JsonResponse
    {
        $r = $this->em->find(Reversement::class, $id);
        if (!$r) return $this->err('Introuvable.', 404);
        try {
            $this->finance->rembourser($r, $this->getUser());
        } catch (\DomainException $e) {
            return $this->err($e->getMessage(), 409);
        }
        return $this->json(['ok' => true]);
    }

    /** Litige tranché en faveur du vendeur : libération immédiate. */
    #[Route('/{id}/liberer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function liberer(int $id): JsonResponse
    {
        $r = $this->em->find(Reversement::class, $id);
        if (!$r) return $this->err('Introuvable.', 404);
        if (!$this->finance->tenterLiberation($r, true)) return $this->err('Fonds déjà libérés ou remboursés.', 409);
        return $this->json(['ok' => true]);
    }
}
