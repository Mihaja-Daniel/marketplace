<?php
namespace App\Command;

use App\Entity\User;
use App\Service\WalletService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:init-wallet', description: 'Crée les comptes de réception par défaut (et un solde de démo avec --demo)')]
class InitWalletCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private WalletService $wallet)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('demo', null, InputOption::VALUE_NONE, 'Crédite 200 000 Ar au client de démo (client@market.mg)');
    }

    protected function execute(InputInterface $in, OutputInterface $out): int
    {
        $n = $this->wallet->comptesParDefaut();
        $out->writeln($n ? "$n comptes de réception d'exemple créés (à remplacer dans Administration)." : 'Comptes de réception déjà présents.');

        if ($in->getOption('demo')) {
            $c = $this->em->getRepository(User::class)->findOneBy(['email' => 'client@market.mg']);
            if ($c && (float) $c->solde == 0.0) {
                $this->wallet->mouvement($c, 'Bonus', 200000, 'Solde de démonstration');
                $this->em->flush();
                $out->writeln('200 000 Ar crédités à client@market.mg (démo).');
            }
        }
        return Command::SUCCESS;
    }
}
