<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Commission
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Paiement::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Paiement $paiement;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    public string $tauxApplique = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    public string $montantCommission = '0.00';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $dateCommission;

    public function __construct()
    {
        $this->dateCommission = new \DateTimeImmutable();
    }
}
