<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Journal du portefeuille : chaque variation de solde est tracée. */
#[ORM\Entity]
#[ORM\Table(name: 'mouvement_solde')]
class Mouvement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    /** Depot | Retrait | Achat | Vente | Bonus */
    #[ORM\Column(length: 20)]
    public string $type = '';

    /** Montant signé : positif = crédit, négatif = débit. */
    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2)]
    public string $montant = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2)]
    public string $soldeApres = '0.00';

    #[ORM\Column(length: 255)]
    public string $description = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $date;

    public function __construct()
    {
        $this->date = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'type' => $this->type, 'montant' => (float) $this->montant,
            'soldeApres' => (float) $this->soldeApres, 'description' => $this->description,
            'date' => $this->date->format('Y-m-d H:i'),
        ];
    }
}
