<?php
namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/** Tant que le mot de passe temporaire n'est pas changé, seule la page « Mon compte » est utilisable. */
class MdpTemporaireSubscriber implements EventSubscriberInterface
{
    private const AUTORISE = ['/api/me', '/api/compte', '/api/notifications'];

    public function __construct(private TokenStorageInterface $tokens) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 4]]; // après le pare-feu (priorité 8)
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) return;
        $path = $event->getRequest()->getPathInfo();
        if (!str_starts_with($path, '/api/')) return;

        $user = $this->tokens->getToken()?->getUser();
        if (!$user instanceof User || !$user->mdpTemporaire) return;

        foreach (self::AUTORISE as $p) {
            if ($path === $p || str_starts_with($path, $p.'/')) return;
        }
        $event->setResponse(new JsonResponse([
            'error' => 'Vous devez d\'abord remplacer votre mot de passe temporaire (Mon compte).',
            'code' => 'MDP_TEMPORAIRE',
        ], 403));
    }
}
