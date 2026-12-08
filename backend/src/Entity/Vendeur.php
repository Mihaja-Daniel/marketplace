<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Vendeur
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\OneToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column(length: 150)]
    public string $nomEntreprise = '';

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $coordonneesBancaires = null;

    #[ORM\Column(length: 20)]
    public string $statutVendeur = 'Actif';

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'nomEntreprise' => $this->nomEntreprise,
            'statutVendeur' => $this->statutVendeur, 'user' => $this->user->toArray(),
        ];
    }
}
