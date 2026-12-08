<?php
namespace App\Command;

use App\Service\CategorieService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:init-categories', description: 'Ajoute les catégories par défaut (Automobile, Soins & Beauté, …)')]
class InitCategoriesCommand extends Command
{
    public function __construct(private CategorieService $categories)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $in, OutputInterface $out): int
    {
        $n = $this->categories->assurerDefauts();
        $out->writeln($n.' catégorie(s) ajoutée(s).');
        return Command::SUCCESS;
    }
}
