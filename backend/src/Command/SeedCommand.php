<?php
namespace App\Command;

use App\Entity\Article;
use App\Entity\Categorie;
use App\Entity\User;
use App\Entity\Vendeur;
use App\Service\CategorieService;
use App\Service\CommandeService;
use App\Service\FinanceService;
use App\Service\ParametreService;
use App\Service\WalletService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:seed', description: 'Crée admin, catégories, vendeur et clients de démonstration')]
class SeedCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
        private ParametreService $parametres,
        private CommandeService $commandes,
        private FinanceService $finance,
        private WalletService $wallet,
        private CategorieService $categoriesSvc,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $in, OutputInterface $out): int
    {
        if ($this->em->getRepository(User::class)->count([]) > 0) {
            $out->writeln('Base déjà initialisée.');
            return Command::SUCCESS;
        }

        $mk = function (string $nom, string $prenom, string $email, string $role): User {
            $u = new User();
            $u->nom = $nom; $u->prenom = $prenom; $u->email = $email; $u->role = $role;
            $u->password = $this->hasher->hashPassword($u, 'password');
            $this->em->persist($u);
            return $u;
        };

        $mk('Admin', 'Plateforme', 'admin@market.mg', User::ADMIN);
        $client = $mk('Rakoto', 'Jean', 'client@market.mg', User::CLIENT);
        $vu = $mk('Rabe', 'Soa', 'vendeur@market.mg', User::VENDEUR);

        $v = new Vendeur();
        $v->user = $vu;
        $v->nomEntreprise = 'Boutique Soa';
        $this->em->persist($v);

        $cats = [];
        foreach (['Électronique', 'Mode', 'Maison', 'Alimentation'] as $lib) {
            $c = new Categorie();
            $c->libelle = $lib;
            $this->em->persist($c);
            $cats[$lib] = $c;
        }

        $demo = [
            ['Écouteurs Bluetooth', 'Autonomie 20 h', '45000', 30, 'Électronique'],
            ['Chargeur rapide 30W', 'USB-C', '25000', 50, 'Électronique'],
            ['T-shirt coton', 'Taille M/L', '18000', 40, 'Mode'],
            ['Panier en raphia', 'Fait main', '22000', 15, 'Maison'],
            ['Vanille bourbon 100g', 'Sambirano', '35000', 25, 'Alimentation'],
        ];
        $articles = [];
        foreach ($demo as [$t, $d, $p, $s, $c]) {
            $a = new Article();
            $articles[] = $a;
            $a->vendeur = $v; $a->titre = $t; $a->description = $d;
            $a->prixUnitaire = $p; $a->stockActuel = $s; $a->categorie = $cats[$c];
            $this->em->persist($a);
        }

        $this->em->flush();
        $this->parametres->setTauxCommission(5.0);
        $this->categoriesSvc->assurerDefauts();

        // Comptes de réception d'exemple + solde de démonstration du client
        $this->wallet->comptesParDefaut();
        $this->wallet->mouvement($client, 'Bonus', 200000, 'Solde de démonstration');
        $this->em->flush();

        // Une vente de démonstration déjà payée (alimente les tableaux de bord)
        [, $paiement] = $this->commandes->creer($client, [
            ['articleId' => $articles[0]->id, 'quantite' => 2],
            ['articleId' => $articles[2]->id, 'quantite' => 1],
        ], 'Lot II A 12, Analakely, Antananarivo', '034 00 000 01');
        $this->finance->traiterConfirmation($paiement, true);

        $out->writeln('Comptes (mot de passe : password) : admin@market.mg / vendeur@market.mg / client@market.mg');
        return Command::SUCCESS;
    }
}
