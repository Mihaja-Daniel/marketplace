<?php
namespace App\Service;

use App\Entity\Parametre;
use Doctrine\ORM\EntityManagerInterface;

/** Paramètres modifiables par l'administrateur (taux de commission). */
class ParametreService
{
    public const TAUX = 'taux_commission';

    public function __construct(private EntityManagerInterface $em) {}

    public function get(string $cle, string $defaut = ''): string
    {
        $p = $this->em->find(Parametre::class, $cle);
        return $p ? $p->valeur : $defaut;
    }

    public function set(string $cle, string $valeur): void
    {
        $p = $this->em->find(Parametre::class, $cle);
        if (!$p) {
            $p = new Parametre();
            $p->cle = $cle;
            $this->em->persist($p);
        }
        $p->valeur = mb_substr($valeur, 0, 100);
        $this->em->flush();
    }

    /** Taux en pourcentage (ex : 5.0 pour 5 %). */
    public function tauxCommission(): float
    {
        $p = $this->em->find(Parametre::class, self::TAUX);
        return $p ? (float) $p->valeur : 5.0;
    }

    public function setTauxCommission(float $taux): void
    {
        $p = $this->em->find(Parametre::class, self::TAUX);
        if (!$p) {
            $p = new Parametre();
            $p->cle = self::TAUX;
            $this->em->persist($p);
        }
        $p->valeur = number_format($taux, 2, '.', '');
        $this->em->flush();
    }
}
