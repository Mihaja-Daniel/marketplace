<?php
namespace App\Controller;

use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\LigneCommande;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Catalogue global public (RO3 : accessible 24h/24). */
class CatalogueController extends ApiController
{
    public function __construct(private EntityManagerInterface $em) {}

    /** Requête de base : articles publiés, en stock, de vendeurs actifs. */
    private function base()
    {
        return $this->em->createQueryBuilder()
            ->select('a')->from(Article::class, 'a')
            ->join('a.vendeur', 'v')
            ->where('a.statutModeration = :pub')->andWhere("v.statutVendeur = 'Actif'")->andWhere('a.stockActuel > 0')
            ->setParameter('pub', Article::PUBLIE);
    }

    #[Route('/api/catalogue', methods: ['GET'])]
    public function liste(Request $r): JsonResponse
    {
        $qb = $this->base();
        match ($r->query->get('tri')) {
            'prix_asc' => $qb->orderBy('a.prixUnitaire', 'ASC'),
            'prix_desc' => $qb->orderBy('a.prixUnitaire', 'DESC'),
            default => $qb->orderBy('a.id', 'DESC'),
        };

        if ($q = trim((string) $r->query->get('q'))) {
            $qb->andWhere('LOWER(a.titre) LIKE :q OR LOWER(v.nomEntreprise) LIKE :q')->setParameter('q', '%'.mb_strtolower($q).'%');
        }
        if ($cat = (int) $r->query->get('categorie')) {
            $qb->andWhere('a.categorie = :c')->setParameter('c', $cat);
        }
        if ($vendeur = (int) $r->query->get('vendeur')) {
            $qb->andWhere('v.id = :vid')->setParameter('vid', $vendeur);
        }
        return $this->json(array_map(fn (Article $a) => $a->toArray(), $qb->getQuery()->getResult()));
    }

    /** Fiche détaillée : article, boutique du vendeur, autres articles, articles similaires. */
    #[Route('/api/catalogue/{id}', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function detail(int $id): JsonResponse
    {
        $a = $this->em->find(Article::class, $id);
        if (!$a || $a->statutModeration !== Article::PUBLIE) return $this->err('Article introuvable.', 404);

        $v = $a->vendeur;
        $nbArticles = (int) $this->base()->select('COUNT(a.id)')->andWhere('v.id = :vid')->setParameter('vid', $v->id)
            ->getQuery()->getSingleScalarResult();
        $vendus = (int) $this->em->createQuery(
            'SELECT COALESCE(SUM(l.quantiteCommandee), 0) FROM '.LigneCommande::class.' l JOIN l.commande c
             WHERE l.article = :a AND c.statutCommande IN (:s)'
        )->setParameter('a', $a)->setParameter('s', [Commande::PAYEE, Commande::LIVREE])->getSingleScalarResult();

        $autres = $this->base()->andWhere('v.id = :vid')->andWhere('a.id <> :id')
            ->setParameter('vid', $v->id)->setParameter('id', $a->id)->orderBy('a.id', 'DESC')->setMaxResults(4)->getQuery()->getResult();

        $similaires = [];
        if ($a->categorie) {
            $similaires = $this->base()->andWhere('a.categorie = :c')->andWhere('a.id <> :id')->andWhere('v.id <> :vid')
                ->setParameter('c', $a->categorie)->setParameter('id', $a->id)->setParameter('vid', $v->id)
                ->orderBy('a.id', 'DESC')->setMaxResults(4)->getQuery()->getResult();
        }

        return $this->json(array_merge($a->toArray(), [
            'vendeur' => [
                'id' => $v->id, 'nomEntreprise' => $v->nomEntreprise,
                'depuis' => $v->user->dateInscription->format('Y-m-d'),
                'nbArticles' => $nbArticles,
            ],
            'vendus' => $vendus,
            'autres' => array_map(fn (Article $x) => $x->toArray(), $autres),
            'similaires' => array_map(fn (Article $x) => $x->toArray(), $similaires),
        ]));
    }

    /** Toutes les catégories, avec le nombre d'articles disponibles. */
    #[Route('/api/categories', methods: ['GET'])]
    public function categories(): JsonResponse
    {
        $rows = $this->base()->select('IDENTITY(a.categorie) AS cid, COUNT(a.id) AS n')->groupBy('a.categorie')->getQuery()->getArrayResult();
        $compte = [];
        foreach ($rows as $row) {
            if ($row['cid'] !== null) $compte[(int) $row['cid']] = (int) $row['n'];
        }
        $cats = $this->em->getRepository(Categorie::class)->findBy([], ['libelle' => 'ASC']);
        return $this->json(array_map(fn (Categorie $c) => $c->toArray() + ['nbArticles' => $compte[$c->id] ?? 0], $cats));
    }
}
