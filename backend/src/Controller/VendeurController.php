<?php
namespace App\Controller;

use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\LigneCommande;
use App\Entity\Commande;
use App\Entity\Reversement;
use App\Entity\Vendeur;
use App\Service\CategorieService;
use App\Service\FinanceService;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** Espace vendeur : catalogue, import par lot, ventes, reversements. */
#[Route('/api/vendeur')]
class VendeurController extends ApiController
{
    public function __construct(
        private EntityManagerInterface $em,
        private NotificationService $notifs,
        private FinanceService $finance,
        private CategorieService $categories,
    ) {}

    private function vendeur(): Vendeur
    {
        return $this->em->getRepository(Vendeur::class)->findOneBy(['user' => $this->getUser()])
            ?? throw $this->createAccessDeniedException('Profil vendeur introuvable.');
    }

    /** MCT1 : contrôle automatique de complétude et conformité des champs. */
    private function appliquer(Article $a, array $d): ?string
    {
        $titre = trim((string) ($d['titre'] ?? ''));
        $prix = str_replace(',', '.', (string) ($d['prixUnitaire'] ?? ''));
        $stock = $d['stockActuel'] ?? null;

        if ($titre === '') return 'Le titre est obligatoire.';
        if (!is_numeric($prix) || (float) $prix <= 0) return 'Le prix doit être un nombre positif.';
        if (!is_numeric($stock) || (int) $stock < 0) return 'Le stock doit être un entier positif ou nul.';

        $a->titre = mb_substr($titre, 0, 200);
        $a->description = $d['description'] ?? null;
        $img = trim((string) ($d['imageUrl'] ?? ''));
        if ($img !== '' && !preg_match('#^(https?://|/uploads/articles/[a-f0-9]+\.(jpg|png|webp|gif)$)#i', $img)) return 'Image invalide.';
        $a->imageUrl = $img ?: null;
        $a->prixUnitaire = number_format((float) $prix, 2, '.', '');
        $a->stockActuel = (int) $stock;
        if (array_key_exists('categorie', $d)) {
            // catégorie choisie OU tapée librement (créée si elle n'existe pas)
            $a->categorie = $this->categories->trouverOuCreer((string) $d['categorie']);
        } elseif (!empty($d['categorieId'])) {
            $a->categorie = $this->em->find(Categorie::class, (int) $d['categorieId']);
        }
        $a->statutModeration = Article::PUBLIE; // publication instantanée (MOT1 automatisé)
        $a->motifRejet = null;
        return null;
    }

    #[Route('/articles', methods: ['GET'])]
    public function articles(): JsonResponse
    {
        $list = $this->em->getRepository(Article::class)->findBy(['vendeur' => $this->vendeur()], ['id' => 'DESC']);
        return $this->json(array_map(fn (Article $a) => $a->toArray(), $list));
    }

    #[Route('/articles', methods: ['POST'])]
    public function creer(Request $r): JsonResponse
    {
        $a = new Article();
        $a->vendeur = $this->vendeur();
        if ($e = $this->appliquer($a, $this->body($r))) return $this->err($e);
        $this->em->persist($a);
        $this->em->flush();
        return $this->json($a->toArray(), 201);
    }

    #[Route('/articles/{id}', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function modifier(int $id, Request $r): JsonResponse
    {
        $a = $this->em->find(Article::class, $id);
        if (!$a || $a->vendeur->id !== $this->vendeur()->id) return $this->err('Article introuvable.', 404);
        if ($e = $this->appliquer($a, $this->body($r))) return $this->err($e);
        $this->em->flush();
        return $this->json($a->toArray());
    }

    #[Route('/articles/{id}', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function supprimer(int $id): JsonResponse
    {
        $a = $this->em->find(Article::class, $id);
        if (!$a || $a->vendeur->id !== $this->vendeur()->id) return $this->err('Article introuvable.', 404);
        $deja = $this->em->getRepository(LigneCommande::class)->count(['article' => $a]);
        if ($deja) {
            // historique de ventes : on retire du catalogue sans supprimer
            $a->statutModeration = Article::REJETE;
            $a->motifRejet = 'Retiré par le vendeur';
            $a->stockActuel = 0;
        } else {
            $this->em->remove($a);
        }
        $this->em->flush();
        return $this->json(['ok' => true]);
    }

    /** Import CSV : titre;description;prix;stock;categorie (séparateur ; ou ,). */
    #[Route('/articles/import', methods: ['POST'])]
    public function importer(Request $r): JsonResponse
    {
        $file = $r->files->get('fichier');
        if (!$file) return $this->err('Fichier CSV manquant (champ « fichier »).');
        $h = fopen($file->getPathname(), 'r');
        if (!$h) return $this->err('Lecture du fichier impossible.');

        $first = fgets($h);
        rewind($h);
        $sep = substr_count((string) $first, ';') >= substr_count((string) $first, ',') ? ';' : ',';

        $vendeur = $this->vendeur();
        $importes = 0;
        $erreurs = [];
        $ligne = 0;
        $entete = null;

        while (($row = fgetcsv($h, 0, $sep)) !== false) {
            $ligne++;
            if ($row === [null] || $row === []) continue;
            if ($entete === null) {
                $entete = array_map(fn ($c) => mb_strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $c))), $row);
                continue;
            }
            $d = array_combine($entete, array_pad(array_slice($row, 0, count($entete)), count($entete), ''));
            $a = new Article();
            $a->vendeur = $vendeur;
            $err = $this->appliquer($a, [
                'titre' => $d['titre'] ?? '',
                'description' => $d['description'] ?? null,
                'imageUrl' => $d['image'] ?? null,
                'categorie' => $d['categorie'] ?? '',
                'prixUnitaire' => $d['prix'] ?? ($d['prix_unitaire'] ?? ''),
                'stockActuel' => $d['stock'] ?? ($d['quantite'] ?? ''),
            ]);
            if ($err) {
                $erreurs[] = ['ligne' => $ligne, 'message' => $err]; // rejet avec motif
                continue;
            }
            $this->em->persist($a);
            $importes++;
        }
        fclose($h);
        $this->em->flush();
        return $this->json(['importes' => $importes, 'erreurs' => $erreurs]);
    }

    /** Création en lot depuis le tableau du site : [{titre, description, prixUnitaire, stockActuel, categorie, imageUrl}, …] */
    #[Route('/articles/lot', methods: ['POST'])]
    public function lot(Request $r): JsonResponse
    {
        $rows = $this->body($r)['articles'] ?? [];
        if (!is_array($rows) || !$rows) return $this->err('Aucun article à importer.');
        if (count($rows) > 200) return $this->err('200 articles maximum par envoi.');

        $vendeur = $this->vendeur();
        $importes = 0;
        $erreurs = [];
        foreach (array_values($rows) as $i => $d) {
            $a = new Article();
            $a->vendeur = $vendeur;
            if ($err = $this->appliquer($a, is_array($d) ? $d : [])) {
                $erreurs[] = ['ligne' => $i + 1, 'message' => $err];
                continue;
            }
            $this->em->persist($a);
            $importes++;
        }
        $this->em->flush();
        return $this->json(['importes' => $importes, 'erreurs' => $erreurs]);
    }

    #[Route('/ventes', methods: ['GET'])]
    public function ventes(): JsonResponse
    {
        $this->finance->libererAuto();
        $lignes = $this->em->createQueryBuilder()
            ->select('l')->from(LigneCommande::class, 'l')
            ->join('l.article', 'a')->join('l.commande', 'c')
            ->where('a.vendeur = :v')->andWhere('c.statutCommande IN (:s)')
            ->setParameter('v', $this->vendeur())->setParameter('s', [Commande::PAYEE, Commande::LIVREE])
            ->orderBy('c.id', 'DESC')->getQuery()->getResult();

        return $this->json(array_map(fn (LigneCommande $l) => [
            'ligneId' => $l->id,
            'commandeId' => $l->commande->id,
            'date' => $l->commande->dateCommande->format('Y-m-d H:i'),
            'article' => $l->article->titre,
            'quantite' => $l->quantiteCommandee,
            'sousTotal' => $l->sousTotal(),
            'statutLivraison' => $l->statutLivraison,
            'dateLivraison' => $l->dateLivraison?->format('Y-m-d H:i'),
            'confirmeLe' => $l->confirmeLe?->format('Y-m-d H:i'),
            'liberationAuto' => $l->dateLivraison?->modify('+'.FinanceService::DELAI_AUTO_HEURES.' hours')->format('Y-m-d H:i'),
            'client' => [
                'nom' => trim($l->commande->client->prenom.' '.$l->commande->client->nom),
                'telephone' => $l->commande->telephoneLivraison ?: $l->commande->client->telephone,
                'adresse' => $l->commande->adresseLivraison,
            ],
        ], $lignes));
    }

    /** Le vendeur marque un article comme expédié puis livré (le client est prévenu). */
    #[Route('/ventes/{id}/livraison', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function livraison(int $id, Request $r): JsonResponse
    {
        $l = $this->em->find(LigneCommande::class, $id);
        if (!$l || $l->article->vendeur->id !== $this->vendeur()->id) return $this->err('Vente introuvable.', 404);
        if (!in_array($l->commande->statutCommande, [Commande::PAYEE, Commande::LIVREE], true)) {
            return $this->err('Commande non payée.', 409);
        }

        $statut = (string) ($this->body($r)['statut'] ?? '');
        $ordre = [LigneCommande::A_LIVRER => 0, LigneCommande::EXPEDIEE => 1, LigneCommande::LIVREE => 2];
        if (!isset($ordre[$statut]) || $ordre[$statut] <= $ordre[$l->statutLivraison]) {
            return $this->err('Changement de statut invalide.', 422);
        }

        $l->statutLivraison = $statut;
        if ($statut === LigneCommande::LIVREE) $l->dateLivraison = new \DateTimeImmutable();

        // La commande passe à « Livrée » quand tous ses articles le sont
        $actives = array_filter($l->commande->lignes->toArray(), fn (LigneCommande $x) => $x->statutLivraison !== LigneCommande::ANNULEE);
        $tout = $actives && !array_filter($actives, fn (LigneCommande $x) => $x->statutLivraison !== LigneCommande::LIVREE);
        if ($tout) $l->commande->statutCommande = Commande::LIVREE;

        $this->notifs->notifier($l->commande->client, 'livraison',
            $statut === LigneCommande::LIVREE ? 'Article livré' : 'Article expédié',
            '« '.$l->article->titre.' » (commande #'.$l->commande->id.') est '
            .($statut === LigneCommande::LIVREE ? 'livré' : 'en cours d\'expédition').' par '.$l->article->vendeur->nomEntreprise.'.'
            .($statut === LigneCommande::LIVREE ? ' Confirmez la réception pour libérer le paiement au vendeur.' : ''),
            '/commandes');
        $this->em->flush();
        return $this->json(['ok' => true, 'statutLivraison' => $l->statutLivraison]);
    }

    #[Route('/reversements', methods: ['GET'])]
    public function reversements(): JsonResponse
    {
        $list = $this->em->getRepository(Reversement::class)->findBy(['vendeur' => $this->vendeur()], ['id' => 'DESC']);
        return $this->json(array_map(fn (Reversement $r) => $r->toArray(), $list));
    }

    #[Route('/stats', methods: ['GET'])]
    public function stats(): JsonResponse
    {
        $this->finance->libererAuto();
        $v = $this->vendeur();
        $rev = $this->em->createQuery(
            'SELECT COALESCE(SUM(r.montantBrut),0) AS b, COALESCE(SUM(r.montantNet),0) AS n, COUNT(r.id) AS c FROM '.Reversement::class.' r WHERE r.vendeur = :v AND r.statutReversement NOT IN (\'Bloqué\', \'Remboursé\')'
        )->setParameter('v', $v)->getSingleResult();
        $sequestre = (float) $this->em->createQuery(
            'SELECT COALESCE(SUM(r.montantNet),0) FROM '.Reversement::class.' r WHERE r.vendeur = :v AND r.statutReversement = \'Bloqué\''
        )->setParameter('v', $v)->getSingleScalarResult();
        $art = $this->em->createQuery(
            'SELECT COUNT(a.id) AS n, COALESCE(SUM(a.stockActuel),0) AS s FROM '.Article::class.' a WHERE a.vendeur = :v AND a.statutModeration = :p'
        )->setParameter('v', $v)->setParameter('p', Article::PUBLIE)->getSingleResult();

        $aLivrer = (int) $this->em->createQuery(
            'SELECT COUNT(l.id) FROM '.LigneCommande::class.' l JOIN l.article a JOIN l.commande c
             WHERE a.vendeur = :v AND c.statutCommande IN (:s) AND l.statutLivraison NOT IN (:liv)'
        )->setParameter('v', $v)->setParameter('s', [Commande::PAYEE, Commande::LIVREE])
         ->setParameter('liv', [LigneCommande::LIVREE, LigneCommande::ANNULEE])->getSingleScalarResult();

        return $this->json([
            'aLivrer' => $aLivrer,
            'enSequestre' => $sequestre,
            'nomEntreprise' => $v->nomEntreprise,
            'nbArticles' => (int) $art['n'], 'stockTotal' => (int) $art['s'],
            'nbVentes' => (int) $rev['c'],
            'chiffreAffairesBrut' => (float) $rev['b'], 'soldeNet' => (float) $rev['n'],
        ]);
    }
}
