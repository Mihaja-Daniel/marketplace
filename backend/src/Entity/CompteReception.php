<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Comptes réels de l'administrateur qui reçoivent les dépôts (numéro mobile, carte/IBAN, adresse crypto). */
#[ORM\Entity]
#[ORM\Table(name: 'compte_reception')]
class CompteReception
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    /** Mvola | Airtel Money | Orange Money | Carte Bancaire | Crypto */
    #[ORM\Column(length: 30)]
    public string $type = '';

    #[ORM\Column(length: 150)]
    public string $titulaire = '';

    /** Numéro mobile, numéro de carte / IBAN, ou adresse crypto. */
    #[ORM\Column(length: 300)]
    public string $numero = '';

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $instructions = null;

    #[ORM\Column]
    public bool $actif = true;

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'type' => $this->type, 'titulaire' => $this->titulaire,
            'numero' => $this->numero, 'instructions' => $this->instructions, 'actif' => $this->actif,
        ];
    }
}
