<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Paiement
{
    public const EN_ATTENTE = 'En attente';
    public const VALIDE = 'Validé';
    public const ECHOUE = 'Echoué';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Commande::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Commande $commande;

    #[ORM\Column(length: 30)]
    public string $modePaiement = '';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $datePaiement;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    public string $montantBrut = '0.00';

    #[ORM\Column(length: 80, unique: true)]
    public string $referenceTransactionApi = '';

    #[ORM\Column(length: 20)]
    public string $statutPaiement = self::EN_ATTENTE;

    public function __construct()
    {
        $this->datePaiement = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'commandeId' => $this->commande->id,
            'modePaiement' => $this->modePaiement, 'montantBrut' => (float) $this->montantBrut,
            'reference' => $this->referenceTransactionApi, 'statut' => $this->statutPaiement,
            'date' => $this->datePaiement->format('Y-m-d H:i'),
        ];
    }
}
