<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

abstract class ApiController extends AbstractController
{
    protected function body(Request $r): array
    {
        $d = json_decode($r->getContent() ?: '[]', true);
        return is_array($d) ? $d : [];
    }

    protected function err(string $message, int $code = 400): JsonResponse
    {
        return new JsonResponse(['error' => $message], $code);
    }
}
