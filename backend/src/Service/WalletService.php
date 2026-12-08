<?php
namespace App\Service;

use App\Entity\CompteReception;
use App\Entity\Demande;
use App\Entity\Mouvement;
use App\Entity\Reversement;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Portefeuille virtuel :
 *  - dépôt  : l'utilisateur envoie de l'argent réel à l'admin, l'admin valide -> solde crédité ;
 *  - retrait: l'utilisateur demande, l'admin envoie l'argent réel puis valide -> solde débité ;
 *  - achat  : débit client / crédit vendeur automatique (voir FinanceService).
 */
class WalletService
{
    public const MIN_DEPOT = 2000;
    public const MIN_RETRAIT = 1000;
    public const MODES = ['Mvola', 'Airtel Money', 'Orange Money', 'Carte Bancaire', 'Crypto'];

    public function __construct(
        private EntityManagerInterface $em,
        private NotificationService $notifs,
        private SecuriteService $securite,
    ) {}

    private static function fmt(float $n): string
    {
        return number_format($n, 2, '.', '');
    }

    private static function ar(float $n): string
    {
        return number_format($n, 0, ',', ' ').' Ar';
    }

    /** Somme des retraits demandés mais pas encore traités (fonds bloqués). */
    public function enAttenteRetrait(User $u): float
    {
        $v = $this->em->createQuery(
            'SELECT COALESCE(SUM(d.montant), 0) FROM '.Demande::class.' d
             WHERE d.user = :u AND d.type = :t AND d.statut = :s'
        )->setParameter('u', $u)->setParameter('t', Demande::RETRAIT)
         ->setParameter('s', Demande::EN_ATTENTE)->getSingleScalarResult();
        return (float) $v;
    }

    /** Fonds d'un vendeur bloqués en attente de livraison confirmée. */
    public function enSequestre(User $u): float
    {
        return (float) $this->em->createQuery(
            'SELECT COALESCE(SUM(r.montantNet), 0) FROM '.Reversement::class.' r JOIN r.vendeur v
             WHERE v.user = :u AND r.statutReversement = :s'
        )->setParameter('u', $u)->setParameter('s', 'Bloqué')->getSingleScalarResult();
    }

    public function disponible(User $u): float
    {
        return round((float) $u->solde - $this->enAttenteRetrait($u), 2);
    }

    public function resume(User $u): array
    {
        $comptes = $this->em->getRepository(CompteReception::class)->findBy(['actif' => true], ['type' => 'ASC']);
        return [
            'solde' => (float) $u->solde,
            'disponible' => $this->disponible($u),
            'enAttenteRetrait' => $this->enAttenteRetrait($u),
            'enSequestre' => $this->enSequestre($u),
            'securite' => $this->securite->statut($u),
            'minDepot' => self::MIN_DEPOT,
            'minRetrait' => self::MIN_RETRAIT,
            'modes' => self::MODES,
            'comptes' => array_map(fn (CompteReception $c) => $c->toArray(), $comptes),
        ];
    }

    /** Écrit une ligne de journal et met à jour le solde (le flush est fait par l'appelant). */
    public function mouvement(User $u, string $type, float $montant, string $description): Mouvement
    {
        $nouveau = round((float) $u->solde + $montant, 2);
        $u->solde = self::fmt($nouveau);

        $m = new Mouvement();
        $m->user = $u;
        $m->type = $type;
        $m->montant = self::fmt($montant);
        $m->soldeApres = self::fmt($nouveau);
        $m->description = mb_substr($description, 0, 255);
        $this->em->persist($m);
        return $m;
    }

    // ---------- Demandes côté utilisateur ----------

    public function creerDepot(User $u, float $montant, string $mode, int $compteId, string $reference): Demande
    {
        $montant = round($montant, 2);
        if ($montant < self::MIN_DEPOT) {
            throw new \InvalidArgumentException('Dépôt minimum : '.self::ar(self::MIN_DEPOT).'.');
        }
        if (!in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException('Mode de dépôt invalide.');
        }
        $compte = $this->em->find(CompteReception::class, $compteId);
        if (!$compte || !$compte->actif || $compte->type !== $mode) {
            throw new \InvalidArgumentException('Compte de réception invalide pour ce mode.');
        }
        $reference = trim($reference);
        if (mb_strlen($reference) < 3) {
            throw new \InvalidArgumentException('Indiquez la référence de la transaction ou le numéro utilisé pour l\'envoi.');
        }

        $d = new Demande();
        $d->user = $u;
        $d->type = Demande::DEPOT;
        $d->montant = self::fmt($montant);
        $d->modePaiement = $mode;
        $d->compteInfo = mb_substr($compte->type.' — '.$compte->titulaire.' — '.$compte->numero, 0, 400);
        $d->reference = mb_substr($reference, 0, 200);
        $this->em->persist($d);
        $this->notifs->notifierAdmins('depot', 'Nouveau dépôt à valider',
            $u->prenom.' '.$u->nom.' ('.$u->role.') : '.self::ar($montant).' via '.$mode.' — réf. '.$d->reference, '/admin');
        $this->em->flush();
        return $d;
    }

    public function creerRetrait(User $u, float $montant, string $mode, string $destination, string $pin = ''): Demande
    {
        $montant = round($montant, 2);
        if ($montant < self::MIN_RETRAIT) {
            throw new \InvalidArgumentException('Retrait minimum : '.self::ar(self::MIN_RETRAIT).'.');
        }
        if (!in_array($mode, self::MODES, true)) {
            throw new \InvalidArgumentException('Mode de retrait invalide.');
        }
        $destination = trim($destination);
        if (mb_strlen($destination) < 4) {
            throw new \InvalidArgumentException('Indiquez le numéro, compte ou adresse où recevoir l\'argent.');
        }
        // Sécurité : code PIN, délai après changement sensible, plafond journalier
        $this->securite->verifierPin($u, $pin);
        $this->securite->verifierRetraitAutorise($u, $montant);

        $dispo = $this->disponible($u);
        if ($montant > $dispo) {
            throw new \InvalidArgumentException('Solde disponible insuffisant ('.self::ar($dispo).').');
        }

        $d = new Demande();
        $d->user = $u;
        $d->type = Demande::RETRAIT;
        $d->montant = self::fmt($montant);
        $d->modePaiement = $mode;
        $d->destination = mb_substr($destination, 0, 300);
        $this->em->persist($d);
        $this->notifs->notifier($u, 'securite', 'Demande de retrait enregistrée',
            self::ar($montant).' vers '.$mode.'. Si vous n\'êtes pas à l\'origine de cette demande, annulez-la et changez votre mot de passe.', '/portefeuille');
        $this->notifs->notifierAdmins('retrait', 'Nouveau retrait à traiter',
            $u->prenom.' '.$u->nom.' ('.$u->role.') : '.self::ar($montant).' vers '.$mode.' — '.$d->destination, '/admin');
        $this->em->flush();
        return $d;
    }

    public function annuler(Demande $d, User $u): void
    {
        if ($d->user->id !== $u->id) {
            throw new \InvalidArgumentException('Demande introuvable.');
        }
        if ($d->statut !== Demande::EN_ATTENTE) {
            throw new \InvalidArgumentException('Cette demande est déjà traitée.');
        }
        $d->statut = Demande::ANNULEE;
        $d->dateTraitement = new \DateTimeImmutable();
        $this->em->flush();
    }

    // ---------- Traitement côté administrateur ----------

    /** Valide une demande : crédite (dépôt) ou débite (retrait) le solde virtuel. */
    public function valider(Demande $d, User $admin, ?float $montant = null): Demande
    {
        $conn = $this->em->getConnection();
        $conn->beginTransaction();
        try {
            if ($d->statut !== Demande::EN_ATTENTE) {
                throw new \DomainException('Cette demande est déjà traitée.');
            }
            $u = $this->em->find(User::class, $d->user->id, LockMode::PESSIMISTIC_WRITE);

            if ($d->type === Demande::DEPOT) {
                $m = round($montant ?? (float) $d->montant, 2);
                if ($m <= 0) {
                    throw new \DomainException('Montant à créditer invalide.');
                }
                $this->mouvement($u, 'Depot', $m, 'Dépôt validé #'.$d->id.' ('.$d->modePaiement.')');
            } else {
                $m = (float) $d->montant;
                if ((float) $u->solde < $m) {
                    throw new \DomainException('Le solde de l\'utilisateur est insuffisant pour ce retrait.');
                }
                $this->mouvement($u, 'Retrait', -$m, 'Retrait validé #'.$d->id.' ('.$d->modePaiement.')');
            }

            $d->montantValide = self::fmt($m);
            $d->statut = Demande::VALIDEE;
            $d->dateTraitement = new \DateTimeImmutable();
            $d->motif = 'Traité par '.$admin->email;
            $this->notifs->notifier($u, 'wallet',
                $d->type === Demande::DEPOT ? 'Dépôt validé' : 'Retrait validé',
                $d->type === Demande::DEPOT
                    ? self::ar($m).' ont été crédités sur votre solde.'
                    : self::ar($m).' ont été envoyés vers '.$d->destination.' ('.$d->modePaiement.').',
                '/portefeuille');
            $this->em->flush();
            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
        return $d;
    }

    public function rejeter(Demande $d, User $admin, string $motif): Demande
    {
        if ($d->statut !== Demande::EN_ATTENTE) {
            throw new \DomainException('Cette demande est déjà traitée.');
        }
        $d->statut = Demande::REJETEE;
        $d->motif = mb_substr(trim($motif) ?: 'Rejetée par l\'administration', 0, 255);
        $d->dateTraitement = new \DateTimeImmutable();
        $this->notifs->notifier($d->user, 'wallet', 'Demande rejetée',
            'Votre demande de '.($d->type === Demande::DEPOT ? 'dépôt' : 'retrait').' de '.self::ar((float) $d->montant).' a été rejetée : '.$d->motif, '/portefeuille');
        $this->em->flush();
        return $d;
    }

    // ---------- Données de départ ----------

    /** Crée des comptes de réception d'exemple (à remplacer par les vrais dans l'administration). */
    public function comptesParDefaut(): int
    {
        if ($this->em->getRepository(CompteReception::class)->count([]) > 0) {
            return 0;
        }
        $defauts = [
            ['Mvola', '034 00 000 00', 'Envoyez via Mvola puis indiquez la référence de transaction.'],
            ['Airtel Money', '033 00 000 00', 'Envoyez via Airtel Money puis indiquez la référence.'],
            ['Orange Money', '032 00 000 00', 'Envoyez via Orange Money puis indiquez la référence.'],
            ['Carte Bancaire', 'MG00 0000 0000 0000 0000 0000', 'Virement ou paiement par carte ; indiquez le numéro de reçu.'],
            ['Crypto', 'REMPLACER-PAR-VOTRE-ADRESSE-USDT-TRC20', 'Réseau USDT (TRC20). Indiquez le hash de la transaction.'],
        ];
        foreach ($defauts as [$type, $numero, $instr]) {
            $c = new CompteReception();
            $c->type = $type;
            $c->titulaire = 'ADMIN — À REMPLACER';
            $c->numero = $numero;
            $c->instructions = $instr;
            $this->em->persist($c);
        }
        $this->em->flush();
        return count($defauts);
    }
}
