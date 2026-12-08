<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Parametre
{
    #[ORM\Id, ORM\Column(length: 50)]
    public string $cle = '';

    #[ORM\Column(length: 100)]
    public string $valeur = '';
}
