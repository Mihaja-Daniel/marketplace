<?php
namespace App\Service;

use App\Entity\Article;
use App\Entity\LigneCommande;
use App\Entity\Vendeur;
use App\Entity\Commande;
use App\Entity\Commission;
use App\Entity\Paiement;
use App\Entity\Reversement;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * MCT3 / algorithme « Traiter_Finances_Post_Paiement » :
 *  - décrémente le stock (verrou pessimiste, anti-survente) ;
 *  - calcule la commission sur le montant BRUT (RG9) ;
 *  - crée les reversements nets par vendeur (RG6) ;
 *  - passe la commande au statut « Payée » (RG8).
 */
class FinanceService
{
    /** Libération automatique des fonds si le client ne confirme pas après la livraison. */
    public const DELAI_AUTO_HEURES = 72;

    public function __construct(
        private EntityManagerInterface $em,
        private ParametreService $parametres,
        private WalletService $wallet,
        private NotificationService $notifs,
    ) {}

    public function traiterConfirmation(Paiement $paiement, bool $succes): Paiement
    {
        if ($paiement->statutPaiement !== Paiement::EN_ATTENTE) {
            return $paiement; // idempotence : le webhook peut être rejoué
        }
        if (!$succes) {
            return $this->echouer($paiement);
        }
        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        try {
            $this->valider($paiement);
            $conn->commit();
        } catch (\DomainException $e) {
            // rupture de stock détectée tardivement : journaliser + marquer échec
            $conn->rollBack();
            error_log('[FINANCE] '.$e->getMessage());
            $id = $paiement->id;
            $this->em->clear(); // abandonne les modifications de stock non flushées
            return $this->echouer($this->em->find(Paiement::class, $id));
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
        return $paiement;
    }

    private function valider(Paiement $paiement): void
    {
        $commande = $paiement->commande;

        // Le client doit avoir le solde (verrou anti double dépense)
        $client = $this->em->find(User::class, $commande->client->id, LockMode::PESSIMISTIC_WRITE);
        $total = (float) $paiement->montantBrut;
        if ($this->wallet->disponible($client) < $total) {
            throw new \DomainException('Solde insuffisant pour la commande '.$commande->id);
        }

        foreach ($commande->lignes as $ligne) {
            $article = $this->em->find(Article::class, $ligne->article->id, LockMode::PESSIMISTIC_WRITE);
            if ($article->stockActuel < $ligne->quantiteCommandee) {
                throw new \DomainException("Rupture de stock critique sur l'article ID : ".$article->id);
            }
            $article->stockActuel -= $ligne->quantiteCommandee;
        }

        $taux = $this->parametres->tauxCommission();

        // sous-total brut par vendeur
        $parVendeur = [];
        foreach ($commande->lignes as $ligne) {
            $v = $ligne->article->vendeur;
            $parVendeur[$v->id]['vendeur'] = $v;
            $parVendeur[$v->id]['brut'] = ($parVendeur[$v->id]['brut'] ?? 0) + $ligne->sousTotal();
            $parVendeur[$v->id]['articles'][] = $ligne->quantiteCommandee.'× '.$ligne->article->titre;
        }

        $commissionTotale = 0.0;
        foreach ($parVendeur as $g) {
            $commission = round($g['brut'] * $taux / 100, 2);
            $commissionTotale += $commission;

            $rev = new Reversement();
            $rev->paiement = $paiement;
            $rev->vendeur = $g['vendeur'];
            $rev->montantBrut = number_format($g['brut'], 2, '.', '');
            $net = round($g['brut'] - $commission, 2);
            $rev->montantNet = number_format($net, 2, '.', '');
            // SÉQUESTRE : l'argent est bloqué, le vendeur n'est crédité qu'après livraison confirmée
            $rev->statutReversement = 'Bloqué';
            $this->em->persist($rev);

            // Alerte au vendeur : paiement reçu (en séquestre), article(s) à livrer
            $this->notifs->notifier($g['vendeur']->user, 'vente',
                'Paiement reçu — à livrer',
                'Commande #'.$commande->id.' : '.implode(', ', $g['articles']).'. '
                .number_format($net, 0, ',', ' ').' Ar (net) bloqués jusqu\'à la livraison confirmée. Livrer à '
                .$commande->client->prenom.' '.$commande->client->nom
                .' — '.$commande->telephoneLivraison.' — '.$commande->adresseLivraison,
                '/vendeur');
        }

        $this->notifs->notifier($client, 'achat', 'Paiement confirmé',
            'Commande #'.$commande->id.' payée : '.number_format($total, 0, ',', ' ').' Ar. Votre argent est bloqué en sécurité et ne sera versé aux vendeurs qu\'après confirmation de la livraison.', '/commandes');

        // Débit automatique du solde du client
        $this->wallet->mouvement($client, 'Achat', -$total, 'Achat commande #'.$commande->id);

        $com = new Commission();
        $com->paiement = $paiement;
        $com->tauxApplique = number_format($taux, 2, '.', '');
        $com->montantCommission = number_format($commissionTotale, 2, '.', '');
        $this->em->persist($com);

        $paiement->statutPaiement = Paiement::VALIDE;
        $commande->statutCommande = Commande::PAYEE;
        $this->em->flush();
    }

    private function echouer(Paiement $paiement): Paiement
    {
        $paiement->statutPaiement = Paiement::ECHOUE;
        $paiement->commande->statutCommande = Commande::ECHOUEE;
        $this->em->flush();
        return $paiement;
    }

    // =====================  SÉQUESTRE  =====================

    /** @return LigneCommande[] */
    public function lignesDuVendeur(Commande $c, Vendeur $v): array
    {
        return array_values(array_filter(
            $c->lignes->toArray(),
            fn (LigneCommande $l) => $l->article->vendeur->id === $v->id
        ));
    }

    private function reversementPour(LigneCommande $l): ?Reversement
    {
        return $this->em->createQuery(
            'SELECT r FROM '.Reversement::class.' r JOIN r.paiement p WHERE p.commande = :c AND r.vendeur = :v'
        )->setParameter('c', $l->commande)->setParameter('v', $l->article->vendeur)
         ->setMaxResults(1)->getOneOrNullResult();
    }

    /**
     * Libère les fonds bloqués vers le solde du vendeur si TOUS ses articles de la commande sont
     * livrés ET confirmés par le client (ou livrés depuis plus de 72 h). $force : décision admin.
     */
    public function tenterLiberation(Reversement $rev, bool $force = false): bool
    {
        if ($rev->statutReversement !== 'Bloqué') {
            return false;
        }
        if (!$force) {
            $limite = new \DateTimeImmutable('-'.self::DELAI_AUTO_HEURES.' hours');
            foreach ($this->lignesDuVendeur($rev->paiement->commande, $rev->vendeur) as $l) {
                if ($l->statutLivraison === LigneCommande::ANNULEE) continue;
                if ($l->statutLivraison !== LigneCommande::LIVREE) return false;
                if ($l->confirmeLe === null && ($l->dateLivraison === null || $l->dateLivraison > $limite)) return false;
            }
        }

        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        try {
            $rev = $this->em->find(Reversement::class, $rev->id, LockMode::PESSIMISTIC_WRITE);
            if ($rev->statutReversement !== 'Bloqué') { // déjà traité entre-temps
                $conn->rollBack();
                return false;
            }
            $vendeurUser = $this->em->find(User::class, $rev->vendeur->user->id, LockMode::PESSIMISTIC_WRITE);
            $net = (float) $rev->montantNet;
            $cid = $rev->paiement->commande->id;
            $this->wallet->mouvement($vendeurUser, 'Vente', $net, 'Fonds libérés — commande #'.$cid);
            $rev->statutReversement = 'Crédité';
            $rev->dateReversement = new \DateTimeImmutable();
            $this->notifs->notifier($vendeurUser, 'wallet', 'Fonds libérés',
                number_format($net, 0, ',', ' ').' Ar ont été versés sur votre solde (commande #'.$cid.').', '/portefeuille');
            $this->em->flush();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
        return true;
    }

    /** Traite les libérations automatiques en attente (appelé à l'ouverture des écrans). */
    public function libererAuto(): int
    {
        $n = 0;
        foreach ($this->em->getRepository(Reversement::class)->findBy(['statutReversement' => 'Bloqué'], ['id' => 'ASC'], 100) as $rev) {
            if ($this->tenterLiberation($rev)) $n++;
        }
        return $n;
    }

    /** Le client confirme avoir reçu l'article : les fonds du vendeur peuvent être libérés. */
    public function confirmerReception(LigneCommande $l, User $client): void
    {
        if ($l->commande->client->id !== $client->id) {
            throw new \DomainException('Commande introuvable.');
        }
        if ($l->statutLivraison !== LigneCommande::LIVREE) {
            throw new \DomainException('Le vendeur n\'a pas encore marqué cet article comme livré.');
        }
        if ($l->confirmeLe !== null) {
            return;
        }
        $l->confirmeLe = new \DateTimeImmutable();
        $this->notifs->notifier($l->article->vendeur->user, 'livraison', 'Réception confirmée',
            'Le client confirme avoir reçu « '.$l->article->titre.' » (commande #'.$l->commande->id.').', '/vendeur');
        $this->em->flush();

        if ($rev = $this->reversementPour($l)) {
            $this->tenterLiberation($rev);
        }
    }

    /** Litige : l'admin rembourse le client avec l'argent bloqué (stock remis en vente). */
    public function rembourser(Reversement $rev, User $admin): void
    {
        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        try {
            $rev = $this->em->find(Reversement::class, $rev->id, LockMode::PESSIMISTIC_WRITE);
            if ($rev->statutReversement !== 'Bloqué') {
                throw new \DomainException('Fonds déjà libérés ou remboursés.');
            }
            $commande = $rev->paiement->commande;
            $client = $this->em->find(User::class, $commande->client->id, LockMode::PESSIMISTIC_WRITE);
            $brut = (float) $rev->montantBrut;
            $partCommission = round($brut - (float) $rev->montantNet, 2);

            foreach ($this->lignesDuVendeur($commande, $rev->vendeur) as $l) {
                if ($l->statutLivraison === LigneCommande::ANNULEE) continue;
                $a = $this->em->find(Article::class, $l->article->id, LockMode::PESSIMISTIC_WRITE);
                $a->stockActuel += $l->quantiteCommandee;
                $l->statutLivraison = LigneCommande::ANNULEE;
            }
            $this->wallet->mouvement($client, 'Remboursement', $brut,
                'Remboursement commande #'.$commande->id.' ('.$rev->vendeur->nomEntreprise.')');
            $rev->statutReversement = 'Remboursé';

            // la commission correspondante n'est plus due
            if ($com = $this->em->getRepository(Commission::class)->findOneBy(['paiement' => $rev->paiement])) {
                $com->montantCommission = number_format(max(0, (float) $com->montantCommission - $partCommission), 2, '.', '');
            }

            // statut global de la commande
            $actives = array_filter($commande->lignes->toArray(), fn (LigneCommande $x) => $x->statutLivraison !== LigneCommande::ANNULEE);
            if (!$actives) {
                $commande->statutCommande = Commande::ANNULEE;
            } elseif (!array_filter($actives, fn (LigneCommande $x) => $x->statutLivraison !== LigneCommande::LIVREE)) {
                $commande->statutCommande = Commande::LIVREE;
            }

            $this->notifs->notifier($client, 'wallet', 'Remboursement effectué',
                number_format($brut, 0, ',', ' ').' Ar ont été recrédités sur votre solde (commande #'.$commande->id.').', '/portefeuille');
            $this->notifs->notifier($rev->vendeur->user, 'wallet', 'Paiement remboursé au client',
                'Les fonds bloqués de la commande #'.$commande->id.' ont été remboursés au client par l\'administration.', '/vendeur');
            $this->em->flush();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }
}
