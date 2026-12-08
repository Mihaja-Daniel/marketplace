<?php
namespace App\Controller;

use App\Entity\Notification;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/notifications')]
class NotificationController extends ApiController
{
    public function __construct(private EntityManagerInterface $em) {}

    #[Route('', methods: ['GET'])]
    public function liste(): JsonResponse
    {
        $repo = $this->em->getRepository(Notification::class);
        $items = $repo->findBy(['user' => $this->getUser()], ['id' => 'DESC'], 30);
        return $this->json([
            'nonLues' => $repo->count(['user' => $this->getUser(), 'lu' => false]),
            'items' => array_map(fn (Notification $n) => $n->toArray(), $items),
        ]);
    }

    /** Marque une notification (id) ou toutes comme lues. */
    #[Route('/lire', methods: ['POST'])]
    public function lire(Request $r): JsonResponse
    {
        $id = (int) ($this->body($r)['id'] ?? 0);
        $dql = 'UPDATE '.Notification::class.' n SET n.lu = true WHERE n.user = :u AND n.lu = false'.($id ? ' AND n.id = :id' : '');
        $q = $this->em->createQuery($dql)->setParameter('u', $this->getUser());
        if ($id) $q->setParameter('id', $id);
        $q->execute();
        return $this->json(['ok' => true]);
    }
}
