<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Demande de dépôt ou de retrait, à valider par l'administrateur. */
#[ORM\Entity]
#[ORM\Table(name: 'demande_solde')]
class Demande
{
    public const DEPOT = 'Depot';
    public const RETRAIT = 'Retrait';
    public const EN_ATTENTE = 'En attente';
    public const VALIDEE = 'Validée';
    public const REJETEE = 'Rejetée';
    public const ANNULEE = 'Annulée';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column(length: 10)]
    public string $type = self::DEPOT;

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2)]
    public string $montant = '0.00';

    /** Montant réellement crédité par l'admin (peut différer du montant déclaré). */
    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2, nullable: true)]
    public ?string $montantValide = null;

    #[ORM\Column(length: 30)]
    public string $modePaiement = '';

    /** Dépôt : description du compte admin choisi (copie figée). */
    #[ORM\Column(length: 400, nullable: true)]
    public ?string $compteInfo = null;

    /** Dépôt : référence de transaction / numéro expéditeur fourni par l'utilisateur. */
    #[ORM\Column(length: 200, nullable: true)]
    public ?string $reference = null;

    /** Retrait : numéro mobile / compte bancaire / adresse crypto de destination. */
    #[ORM\Column(length: 300, nullable: true)]
    public ?string $destination = null;

    #[ORM\Column(length: 20)]
    public string $statut = self::EN_ATTENTE;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $motif = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $dateDemande;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $dateTraitement = null;

    public function __construct()
    {
        $this->dateDemande = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'type' => $this->type,
            'montant' => (float) $this->montant,
            'montantValide' => $this->montantValide !== null ? (float) $this->montantValide : null,
            'modePaiement' => $this->modePaiement, 'compteInfo' => $this->compteInfo,
            'reference' => $this->reference, 'destination' => $this->destination,
            'statut' => $this->statut, 'motif' => $this->motif,
            'dateDemande' => $this->dateDemande->format('Y-m-d H:i'),
            'dateTraitement' => $this->dateTraitement?->format('Y-m-d H:i'),
            'user' => [
                'id' => $this->user->id, 'nom' => $this->user->nom, 'prenom' => $this->user->prenom,
                'email' => $this->user->email, 'role' => $this->user->role,
                'solde' => (float) $this->user->solde,
            ],
        ];
    }
}
