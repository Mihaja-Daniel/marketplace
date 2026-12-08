<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Categorie
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    public string $libelle = '';

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $description = null;

    public function toArray(): array
    {
        return ['id' => $this->id, 'libelle' => $this->libelle, 'description' => $this->description];
    }
}
