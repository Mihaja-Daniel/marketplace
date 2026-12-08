<?php
namespace App\Controller;

use App\Service\ParametreService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Coordonnées de l'administration (affichées sur l'écran de connexion et la page d'aide). */
class ContactController extends ApiController
{
    public function __construct(private ParametreService $parametres) {}

    private function lire(): array
    {
        return [
            'telephone' => $this->parametres->get('contact_telephone', '034 00 000 00'),
            'whatsapp' => $this->parametres->get('contact_whatsapp', ''),
            'email' => $this->parametres->get('contact_email', 'admin@market.mg'),
            'horaires' => $this->parametres->get('contact_horaires', 'Lundi au samedi, 8h–18h'),
        ];
    }

    /** Public : visible même sans être connecté. */
    #[Route('/api/contact', methods: ['GET'])]
    public function voir(): JsonResponse
    {
        return $this->json($this->lire());
    }

    #[Route('/api/admin/contact', methods: ['PUT'])]
    public function modifier(Request $r): JsonResponse
    {
        $d = $this->body($r);
        $tel = trim((string) ($d['telephone'] ?? ''));
        $wa = trim((string) ($d['whatsapp'] ?? ''));
        $email = trim((string) ($d['email'] ?? ''));
        foreach (['Téléphone' => $tel, 'WhatsApp' => $wa] as $nom => $v) {
            if ($v !== '' && !preg_match('/^[0-9 +().-]{6,30}$/', $v)) return $this->err($nom.' invalide.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return $this->err('Email invalide.');
        if ($tel === '' && $wa === '' && $email === '') return $this->err('Renseignez au moins un moyen de contact.');

        $this->parametres->set('contact_telephone', $tel);
        $this->parametres->set('contact_whatsapp', $wa);
        $this->parametres->set('contact_email', $email);
        $this->parametres->set('contact_horaires', trim((string) ($d['horaires'] ?? '')));
        return $this->json($this->lire());
    }
}
