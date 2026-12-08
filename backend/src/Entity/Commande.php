<?php
namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Commande
{
    public const EN_ATTENTE = 'En attente';
    public const PAYEE = 'Payée - En cours de préparation';
    public const ECHOUEE = 'Paiement échoué';
    public const LIVREE = 'Livrée';
    public const ANNULEE = 'Annulée';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    public User $client;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $dateCommande;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    public string $montantTotalBrut = '0.00';

    #[ORM\Column(length: 40)]
    public string $statutCommande = self::EN_ATTENTE;

    // RG7 : un et un seul mode de paiement par commande
    #[ORM\Column(length: 30)]
    public string $modePaiement = '';

    #[ORM\Column(length: 300, nullable: true)]
    public ?string $adresseLivraison = null;

    #[ORM\Column(length: 30, nullable: true)]
    public ?string $telephoneLivraison = null;

    /** @var Collection<int, LigneCommande> */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'commande', cascade: ['persist'])]
    public Collection $lignes;

    public function __construct()
    {
        $this->lignes = new ArrayCollection();
        $this->dateCommande = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'dateCommande' => $this->dateCommande->format('Y-m-d H:i'),
            'montantTotalBrut' => (float) $this->montantTotalBrut,
            'statutCommande' => $this->statutCommande,
            'modePaiement' => $this->modePaiement,
            'adresseLivraison' => $this->adresseLivraison, 'telephoneLivraison' => $this->telephoneLivraison,
            'lignes' => array_map(fn (LigneCommande $l) => $l->toArray(), $this->lignes->toArray()),
        ];
    }
}
