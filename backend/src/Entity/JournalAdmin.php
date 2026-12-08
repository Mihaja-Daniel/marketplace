<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Trace des actions sensibles de l'administration (qui, quand, sur quel compte). */
#[ORM\Entity]
#[ORM\Table(name: 'journal_admin')]
class JournalAdmin
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 180)]
    public string $adminEmail = '';

    #[ORM\Column(length: 180)]
    public string $cibleEmail = '';

    #[ORM\Column(length: 40)]
    public string $action = '';

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $detail = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $date;

    public function __construct()
    {
        $this->date = new \DateTimeImmutable();
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'admin' => $this->adminEmail, 'cible' => $this->cibleEmail,
            'action' => $this->action, 'detail' => $this->detail, 'date' => $this->date->format('Y-m-d H:i'),
        ];
    }
}
