<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'notification')]
class Notification
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column(length: 30)]
    public string $type = 'info';

    #[ORM\Column(length: 150)]
    public string $titre = '';

    #[ORM\Column(type: Types::TEXT)]
    public string $message = '';

    #[ORM\Column(length: 100, nullable: true)]
    public ?string $lien = null;

    #[ORM\Column]
    public bool $lu = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $date;

    public function __construct()
    {
        $this->date = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'type' => $this->type, 'titre' => $this->titre,
            'message' => $this->message, 'lien' => $this->lien, 'lu' => $this->lu,
            'date' => $this->date->format('Y-m-d H:i:s'),
        ];
    }
}
