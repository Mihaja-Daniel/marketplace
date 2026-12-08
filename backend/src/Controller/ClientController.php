<?php
namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Commission;
use App\Entity\Paiement;
use App\Service\CommandeService;
use App\Service\FinanceService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Espace client : commandes, paiement, facture. */
#[Route('/api/client')]
class ClientController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private CommandeService $commandes,
        private FinanceService $finance,
    ) {}

    /** Achat : débit automatique du solde du client, crédit automatique des vendeurs. */
    #[Route('/commandes', methods: ['POST'])]
    public function commander(Request $r): JsonResponse
    {
        $d = $this->body($r);
        try {
            [$commande, $paiement] = $this->commandes->creer(
                $this->getUser(), $d['lignes'] ?? [], (string) ($d['adresse'] ?? ''), (string) ($d['telephone'] ?? '')
            );
        } catch (\InvalidArgumentException $e) {
            return $this->err($e->getMessage(), 422);
        }
        $paiement = $this->finance->traiterConfirmation($paiement, true);
        if ($paiement->statutPaiement !== Paiement::VALIDE) {
            return $this->err('Le paiement a échoué (solde ou stock devenu insuffisant). Réessayez.', 409);
        }
        return $this->json(['commande' => $commande->toArray(), 'paiement' => $paiement->toArray()], 201);
    }

    #[Route('/commandes', methods: ['GET'])]
    public function mesCommandes(): JsonResponse
    {
        $this->finance->libererAuto();
        $list = $this->em->getRepository(Commande::class)->findBy(['client' => $this->getUser()], ['id' => 'DESC']);
        return $this->json(array_map(fn (Commande $c) => $c->toArray(), $list));
    }

    /** Le client confirme la réception : les fonds bloqués sont versés au vendeur. */
    #[Route('/lignes/{id}/confirmer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function confirmer(int $id): JsonResponse
    {
        $l = $this->em->find(\App\Entity\LigneCommande::class, $id);
        if (!$l) return $this->err('Article introuvable.', 404);
        try {
            $this->finance->confirmerReception($l, $this->getUser());
        } catch (\DomainException $e) {
            return $this->err($e->getMessage(), 409);
        }
        return $this->json(['ok' => true]);
    }

    /** Facture numérique (F8) : JSON rendu et imprimable côté React. */
    #[Route('/commandes/{id}/facture', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function facture(int $id): JsonResponse
    {
        $c = $this->em->find(Commande::class, $id);
        if (!$c || $c->client->id !== $this->getUser()->id) return $this->err('Commande introuvable.', 404);
        if (!in_array($c->statutCommande, [Commande::PAYEE, Commande::LIVREE, Commande::ANNULEE], true)) return $this->err('Facture disponible après paiement validé.', 409);

        $p = $this->em->getRepository(Paiement::class)->findOneBy(['commande' => $c, 'statutPaiement' => Paiement::VALIDE]);
        return $this->json([
            'numero' => sprintf('FAC-%s-%05d', $c->dateCommande->format('Y'), $c->id),
            'client' => $c->client->toArray(),
            'commande' => $c->toArray(),
            'paiement' => $p?->toArray(),
        ]);
    }
}
