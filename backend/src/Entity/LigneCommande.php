<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class LigneCommande
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Commande::class, inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Commande $commande;

    #[ORM\ManyToOne(targetEntity: Article::class)]
    #[ORM\JoinColumn(nullable: false)]
    public Article $article;

    #[ORM\Column]
    public int $quantiteCommandee = 1;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    public string $prixVenteUnitaire = '0.00';

    public const A_LIVRER = 'A livrer';
    public const EXPEDIEE = 'Expédiée';
    public const LIVREE = 'Livrée';
    public const ANNULEE = 'Annulée';

    #[ORM\Column(length: 20, options: ['default' => 'A livrer'])]
    public string $statutLivraison = self::A_LIVRER;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $dateLivraison = null;

    /** Date à laquelle le client a confirmé la réception (libère les fonds du vendeur). */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $confirmeLe = null;

    public function sousTotal(): float
    {
        return round($this->quantiteCommandee * (float) $this->prixVenteUnitaire, 2);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'statutLivraison' => $this->statutLivraison,
            'dateLivraison' => $this->dateLivraison?->format('Y-m-d H:i'),
            'confirmeLe' => $this->confirmeLe?->format('Y-m-d H:i'),
            'liberationAuto' => $this->dateLivraison?->modify('+'.\App\Service\FinanceService::DELAI_AUTO_HEURES.' hours')->format('Y-m-d H:i'),
            'articleId' => $this->article->id, 'titre' => $this->article->titre,
            'vendeur' => $this->article->vendeur->nomEntreprise,
            'quantite' => $this->quantiteCommandee,
            'prixUnitaire' => (float) $this->prixVenteUnitaire,
            'sousTotal' => $this->sousTotal(),
        ];
    }
}
