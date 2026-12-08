<?php
namespace App\Service;

use App\Entity\Categorie;
use Doctrine\ORM\EntityManagerInterface;

/** Catégories : liste par défaut + création libre par les vendeurs (sans doublons). */
class CategorieService
{
    public const DEFAUTS = [
        'Électronique', 'Informatique', 'Téléphonie', 'Mode', 'Soins & Beauté', 'Maison',
        'Alimentation', 'Automobile', 'Sport & Loisirs', 'Bébé & Enfants', 'Santé',
        'Jardin & Outils', 'Livres & Papeterie', 'Divers',
    ];

    public function __construct(private EntityManagerInterface $em) {}

    /** Retrouve une catégorie par son nom (insensible à la casse) ou la crée. */
    public function trouverOuCreer(?string $nom): ?Categorie
    {
        $nom = trim((string) preg_replace('/\s+/u', ' ', (string) $nom));
        if ($nom === '') {
            return null;
        }
        $nom = mb_substr($nom, 0, 100);
        $cle = mb_strtolower($nom);

        foreach ($this->em->getRepository(Categorie::class)->findAll() as $c) {
            if (mb_strtolower($c->libelle) === $cle) {
                return $c;
            }
        }
        $c = new Categorie();
        $c->libelle = mb_strtoupper(mb_substr($nom, 0, 1)).mb_substr($nom, 1);
        $this->em->persist($c);
        $this->em->flush();
        return $c;
    }

    public function assurerDefauts(): int
    {
        $avant = $this->em->getRepository(Categorie::class)->count([]);
        foreach (self::DEFAUTS as $nom) {
            $this->trouverOuCreer($nom);
        }
        return $this->em->getRepository(Categorie::class)->count([]) - $avant;
    }
}
