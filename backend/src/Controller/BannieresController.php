<?php
namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Bannières du défilement de l'accueil : jusqu'à 5 photos importées par l'admin.
 * Stockées comme simples fichiers (public/uploads/bannieres) : aucune table en base.
 */
class BannieresController extends ApiController
{
    private const MAX = 5;
    private const MOTIF = '/^[0-9]+-[a-f0-9]{8}\.(jpg|png|webp|gif)$/';

    private string $dir;

    public function __construct(#[Autowire('%kernel.project_dir%')] string $projectDir)
    {
        $this->dir = $projectDir.'/public/uploads/bannieres';
    }

    /** @return string[] noms de fichiers triés (ordre d'import) */
    private function noms(): array
    {
        if (!is_dir($this->dir)) return [];
        $noms = array_filter(scandir($this->dir) ?: [], fn ($f) => preg_match(self::MOTIF, $f));
        sort($noms);
        return array_values($noms);
    }

    private function vue(): array
    {
        return array_map(fn ($n) => ['nom' => $n, 'url' => '/uploads/bannieres/'.$n], $this->noms());
    }

    #[Route('/api/bannieres', methods: ['GET'])]
    public function liste(): JsonResponse
    {
        return $this->json($this->vue());
    }

    #[Route('/api/admin/bannieres', methods: ['POST'])]
    public function ajouter(Request $r): JsonResponse
    {
        if (count($this->noms()) >= self::MAX) {
            return $this->err('5 bannières maximum : supprimez-en une avant d\'en ajouter.', 409);
        }
        $f = $r->files->get('image');
        if (!$f || !$f->isValid()) return $this->err('Image manquante ou trop lourde.');
        if ($f->getSize() > 5 * 1024 * 1024) return $this->err('Image trop lourde (5 Mo maximum).');

        $info = @getimagesize($f->getPathname());
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        if (!$info || !isset($types[$info[2]])) return $this->err('Format non supporté (JPG, PNG, WEBP ou GIF).');

        if (!is_dir($this->dir) && !mkdir($this->dir, 0775, true) && !is_dir($this->dir)) {
            return $this->err('Impossible de créer le dossier des bannières.', 500);
        }
        $f->move($this->dir, sprintf('%010d-%s.%s', time(), bin2hex(random_bytes(4)), $types[$info[2]]));
        return $this->json($this->vue(), 201);
    }

    #[Route('/api/admin/bannieres/{nom}', requirements: ['nom' => '[^/]+'], methods: ['DELETE'])]
    public function supprimer(string $nom): JsonResponse
    {
        if (!preg_match(self::MOTIF, $nom) || !is_file($this->dir.'/'.$nom)) return $this->err('Bannière introuvable.', 404);
        unlink($this->dir.'/'.$nom);
        return $this->json($this->vue());
    }
}
