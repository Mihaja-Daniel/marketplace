<?php
namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/** CORS minimal pour autoriser le front React. */
class CorsSubscriber implements EventSubscriberInterface
{
    public function __construct(private string $frontOrigin) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onRequest', 250],
            KernelEvents::RESPONSE => ['onResponse', 0],
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) return;
        if ($event->getRequest()->getMethod() === 'OPTIONS') {
            $event->setResponse(new Response('', 204));
        }
    }

    public function onResponse(ResponseEvent $event): void
    {
        $origin = (string) $event->getRequest()->headers->get('Origin');
        $local = (bool) preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#', $origin);
        $allowed = $local || in_array($origin, array_map('trim', explode(',', $this->frontOrigin)), true);
        $h = $event->getResponse()->headers;
        $h->set('Access-Control-Allow-Origin', $allowed ? $origin : trim(explode(',', $this->frontOrigin)[0]));
        $h->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $h->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        $h->set('Vary', 'Origin');
    }
}
