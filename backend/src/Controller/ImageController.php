<?php
namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Envoi direct des photos d'articles par le vendeur (stockées dans public/uploads/articles). */
class ImageController extends ApiController
{
    public function __construct(#[Autowire('%kernel.project_dir%')] private string $projectDir) {}

    #[Route('/api/vendeur/images', methods: ['POST'])]
    public function upload(Request $r): JsonResponse
    {
        $f = $r->files->get('image');
        if (!$f || !$f->isValid()) {
            return $this->err('Image manquante ou trop lourde.');
        }
        if ($f->getSize() > 5 * 1024 * 1024) {
            return $this->err('Image trop lourde (5 Mo maximum).');
        }
        $info = @getimagesize($f->getPathname());
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        if (!$info || !isset($types[$info[2]])) {
            return $this->err('Format non supporté (JPG, PNG, WEBP ou GIF).');
        }

        $dir = $this->projectDir.'/public/uploads/articles';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return $this->err('Impossible de créer le dossier des images.', 500);
        }
        $name = bin2hex(random_bytes(12)).'.'.$types[$info[2]];
        $f->move($dir, $name);

        return $this->json(['url' => '/uploads/articles/'.$name], 201);
    }
}
