<?php
namespace App\Controller;

use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\Demande;
use App\Entity\Commission;
use App\Entity\Paiement;
use App\Entity\User;
use App\Entity\Vendeur;
use App\Entity\Reversement;
use App\Service\FinanceService;
use App\Service\ParametreService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Supervision globale : taux de commission, gains, modération, comptes. */
#[Route('/api/admin')]
class AdminController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private ParametreService $parametres,
        private FinanceService $finance,
    ) {}

    #[Route('/stats', methods: ['GET'])]
    public function stats(): JsonResponse
    {
        $this->finance->libererAuto();
        $bloques = $this->em->createQuery('SELECT COALESCE(SUM(r.montantNet),0) FROM '.Reversement::class.' r WHERE r.statutReversement = :s')
            ->setParameter('s', 'Bloqué')->getSingleScalarResult();
        $com = $this->em->createQuery(
            'SELECT COALESCE(SUM(c.montantCommission),0) AS total, COUNT(c.id) AS n FROM '.Commission::class.' c'
        )->getSingleResult();
        $vol = $this->em->createQuery(
            'SELECT COALESCE(SUM(p.montantBrut),0) FROM '.Paiement::class.' p WHERE p.statutPaiement = :s'
        )->setParameter('s', Paiement::VALIDE)->getSingleScalarResult();

        $users = $this->em->getRepository(User::class);
        $demandes = $this->em->getRepository(Demande::class);
        $soldes = $this->em->createQuery('SELECT COALESCE(SUM(u.solde),0) FROM '.User::class.' u')->getSingleScalarResult();
        return $this->json([
            'tauxCommission' => $this->parametres->tauxCommission(),
            'gainsCommissions' => (float) $com['total'],
            'nbVentes' => (int) $com['n'],
            'volumeBrut' => (float) $vol,
            'nbClients' => $users->count(['role' => User::CLIENT]),
            'nbVendeurs' => $users->count(['role' => User::VENDEUR]),
            'nbArticles' => $this->em->getRepository(Article::class)->count([]),
            'soldeTotalUtilisateurs' => (float) $soldes,
            'fondsBloques' => (float) $bloques,
            'depotsEnAttente' => $demandes->count(['type' => Demande::DEPOT, 'statut' => Demande::EN_ATTENTE]),
            'retraitsEnAttente' => $demandes->count(['type' => Demande::RETRAIT, 'statut' => Demande::EN_ATTENTE]),
        ]);
    }

    #[Route('/taux', methods: ['PUT'])]
    public function taux(Request $r): JsonResponse
    {
        $t = $this->body($r)['taux'] ?? null;
        if (!is_numeric($t) || $t < 0 || $t > 100) return $this->err('Taux invalide (0 à 100).');
        $this->parametres->setTauxCommission((float) $t);
        return $this->json(['tauxCommission' => $this->parametres->tauxCommission()]);
    }

    #[Route('/commissions', methods: ['GET'])]
    public function commissions(): JsonResponse
    {
        $list = $this->em->getRepository(Commission::class)->findBy([], ['id' => 'DESC'], 100);
        return $this->json(array_map(fn (Commission $c) => [
            'id' => $c->id, 'commandeId' => $c->paiement->commande->id,
            'reference' => $c->paiement->referenceTransactionApi,
            'montantBrut' => (float) $c->paiement->montantBrut,
            'taux' => (float) $c->tauxApplique,
            'commission' => (float) $c->montantCommission,
            'date' => $c->dateCommission->format('Y-m-d H:i'),
        ], $list));
    }

    #[Route('/transactions', methods: ['GET'])]
    public function transactions(): JsonResponse
    {
        $list = $this->em->getRepository(Paiement::class)->findBy([], ['id' => 'DESC'], 100);
        return $this->json(array_map(fn (Paiement $p) => $p->toArray(), $list));
    }

    #[Route('/utilisateurs', methods: ['GET'])]
    public function utilisateurs(): JsonResponse
    {
        $list = $this->em->getRepository(User::class)->findBy([], ['id' => 'DESC']);
        return $this->json(array_map(fn (User $u) => $u->toArray(), $list));
    }

    #[Route('/utilisateurs/{id}/actif', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function basculer(int $id): JsonResponse
    {
        $u = $this->em->find(User::class, $id);
        if (!$u) return $this->err('Utilisateur introuvable.', 404);
        if ($u->role === User::ADMIN) return $this->err('Un administrateur ne peut pas être suspendu.', 403);
        $u->actif = !$u->actif;
        if ($u->role === User::VENDEUR) {
            $v = $this->em->getRepository(Vendeur::class)->findOneBy(['user' => $u]);
            if ($v) $v->statutVendeur = $u->actif ? 'Actif' : 'Suspendu';
        }
        if (!$u->actif) $u->apiToken = null;
        $this->em->flush();
        return $this->json($u->toArray());
    }

    #[Route('/articles', methods: ['GET'])]
    public function articles(): JsonResponse
    {
        $list = $this->em->getRepository(Article::class)->findBy([], ['id' => 'DESC'], 200);
        return $this->json(array_map(fn (Article $a) => $a->toArray(), $list));
    }

    /** Modération exceptionnelle (litige) : rejeter ou republier un article. */
    #[Route('/articles/{id}/moderation', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function moderer(int $id, Request $r): JsonResponse
    {
        $a = $this->em->find(Article::class, $id);
        if (!$a) return $this->err('Article introuvable.', 404);
        $d = $this->body($r);
        if (($d['statut'] ?? '') === Article::REJETE) {
            $a->statutModeration = Article::REJETE;
            $a->motifRejet = $d['motif'] ?? 'Rejeté par l\'administration';
        } else {
            $a->statutModeration = Article::PUBLIE;
            $a->motifRejet = null;
        }
        $this->em->flush();
        return $this->json($a->toArray());
    }

    #[Route('/categories', methods: ['POST'])]
    public function categorie(Request $r): JsonResponse
    {
        $d = $this->body($r);
        $lib = trim($d['libelle'] ?? '');
        if ($lib === '') return $this->err('Libellé obligatoire.');
        if ($this->em->getRepository(Categorie::class)->findOneBy(['libelle' => $lib])) return $this->err('Catégorie existante.', 409);
        $c = new Categorie();
        $c->libelle = $lib;
        $c->description = $d['description'] ?? null;
        $this->em->persist($c);
        $this->em->flush();
        return $this->json($c->toArray(), 201);
    }
}
