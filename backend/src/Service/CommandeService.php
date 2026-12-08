<?php
namespace App\Service;

use App\Entity\Article;
use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Paiement;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/** Valider le panier, vérifier stock ET solde, enregistrer la commande et son paiement. */
class CommandeService
{
    public const MODE = 'Solde virtuel';

    public function __construct(
        private EntityManagerInterface $em,
        private WalletService $wallet,
    ) {}

    /**
     * @param array<int, array{articleId:int, quantite:int}> $lignes
     * @return array{Commande, Paiement}
     */
    public function creer(User $client, array $lignes, string $adresse = '', string $telephone = ''): array
    {
        if (!$lignes) {
            throw new \InvalidArgumentException('Le panier est vide.');
        }

        $adresse = trim($adresse);
        $telephone = trim($telephone);
        if (mb_strlen($adresse) < 5) {
            throw new \InvalidArgumentException('Indiquez une adresse de livraison complète.');
        }
        if (mb_strlen($telephone) < 6) {
            throw new \InvalidArgumentException('Indiquez un numéro de téléphone pour la livraison.');
        }

        $commande = new Commande();
        $commande->client = $client;
        $commande->adresseLivraison = mb_substr($adresse, 0, 300);
        $commande->telephoneLivraison = mb_substr($telephone, 0, 30);
        $commande->modePaiement = self::MODE;
        $total = 0.0;
        $vus = [];

        foreach ($lignes as $l) {
            $qte = (int) ($l['quantite'] ?? 0);
            $article = $this->em->find(Article::class, (int) ($l['articleId'] ?? 0));
            if (!$article || $article->statutModeration !== Article::PUBLIE || $article->vendeur->statutVendeur !== 'Actif') {
                throw new \InvalidArgumentException('Article indisponible.');
            }
            if (isset($vus[$article->id])) {
                throw new \InvalidArgumentException('Article en double dans le panier.');
            }
            $vus[$article->id] = true;
            if ($qte < 1) {
                throw new \InvalidArgumentException('Quantité invalide pour « '.$article->titre.' ».');
            }
            if ($article->stockActuel < $qte) {
                throw new \InvalidArgumentException('Stock insuffisant pour « '.$article->titre.' » (reste '.$article->stockActuel.').');
            }
            $ligne = new LigneCommande();
            $ligne->commande = $commande;
            $ligne->article = $article;
            $ligne->quantiteCommandee = $qte;
            $ligne->prixVenteUnitaire = $article->prixUnitaire;
            $commande->lignes->add($ligne);
            $total += $ligne->sousTotal();
        }

        $dispo = $this->wallet->disponible($client);
        if ($dispo < $total) {
            throw new \InvalidArgumentException(
                'Solde insuffisant : il vous manque '.number_format($total - $dispo, 0, ',', ' ').' Ar. Rechargez votre portefeuille.'
            );
        }
        $commande->montantTotalBrut = number_format($total, 2, '.', '');

        $paiement = new Paiement();
        $paiement->commande = $commande;
        $paiement->modePaiement = self::MODE;
        $paiement->montantBrut = $commande->montantTotalBrut;
        $paiement->referenceTransactionApi = 'SOL-'.strtoupper(bin2hex(random_bytes(6)));

        $this->em->persist($commande);
        $this->em->persist($paiement);
        $this->em->flush();

        return [$commande, $paiement];
    }
}
