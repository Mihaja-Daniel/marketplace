<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Article
{
    public const PUBLIE = 'Publié';
    public const REJETE = 'Rejeté';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    // RG2 : un article est publié par un et un seul vendeur
    #[ORM\ManyToOne(targetEntity: Vendeur::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Vendeur $vendeur;

    #[ORM\ManyToOne(targetEntity: Categorie::class)]
    public ?Categorie $categorie = null;

    #[ORM\Column(length: 200)]
    public string $titre = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $description = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    public string $prixUnitaire = '0.00';

    #[ORM\Column]
    public int $stockActuel = 0;

    #[ORM\Column(length: 20)]
    public string $statutModeration = self::PUBLIE;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $motifRejet = null;

    #[ORM\Column(length: 500, nullable: true)]
    public ?string $imageUrl = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $dateImportation;

    public function __construct()
    {
        $this->dateImportation = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'titre' => $this->titre, 'description' => $this->description,
            'prixUnitaire' => (float) $this->prixUnitaire, 'stockActuel' => $this->stockActuel,
            'statutModeration' => $this->statutModeration, 'motifRejet' => $this->motifRejet, 'imageUrl' => $this->imageUrl,
            'categorie' => $this->categorie?->toArray(),
            'vendeur' => ['id' => $this->vendeur->id, 'nomEntreprise' => $this->vendeur->nomEntreprise],
            'dateImportation' => $this->dateImportation->format('Y-m-d'),
        ];
    }
}
