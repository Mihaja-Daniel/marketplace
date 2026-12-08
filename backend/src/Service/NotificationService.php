<?php
namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/** Alertes in-app (cloche). Le flush est fait par l'appelant. */
class NotificationService
{
    public function __construct(private EntityManagerInterface $em) {}

    public function notifier(User $u, string $type, string $titre, string $message, ?string $lien = null): void
    {
        $n = new Notification();
        $n->user = $u;
        $n->type = $type;
        $n->titre = mb_substr($titre, 0, 150);
        $n->message = $message;
        $n->lien = $lien;
        $this->em->persist($n);
    }

    public function notifierAdmins(string $type, string $titre, string $message, ?string $lien = null): void
    {
        foreach ($this->em->getRepository(User::class)->findBy(['role' => User::ADMIN, 'actif' => true]) as $admin) {
            $this->notifier($admin, $type, $titre, $message, $lien);
        }
    }
}
