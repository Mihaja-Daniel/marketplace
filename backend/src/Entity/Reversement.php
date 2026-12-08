<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Reversement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Paiement::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Paiement $paiement;

    #[ORM\ManyToOne(targetEntity: Vendeur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Vendeur $vendeur;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $dateReversement;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    public string $montantBrut = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    public string $montantNet = '0.00';

    #[ORM\Column(length: 20)]
    public string $statutReversement = 'Planifié';

    public function __construct()
    {
        $this->dateReversement = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'commandeId' => $this->paiement->commande->id,
            'date' => $this->dateReversement->format('Y-m-d H:i'),
            'montantBrut' => (float) $this->montantBrut, 'montantNet' => (float) $this->montantNet,
            'statut' => $this->statutReversement,
        ];
    }
}
