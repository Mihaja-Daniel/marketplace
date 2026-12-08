<?php
namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'utilisateur')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const CLIENT = 'Client';
    public const VENDEUR = 'Vendeur';
    public const ADMIN = 'Administrateur';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 100)]
    public string $nom = '';

    #[ORM\Column(length: 100)]
    public string $prenom = '';

    #[ORM\Column(length: 180, unique: true)]
    public string $email = '';

    #[ORM\Column]
    public string $password = '';

    #[ORM\Column(length: 30, nullable: true)]
    public ?string $telephone = null;

    #[ORM\Column(length: 20)]
    public string $role = self::CLIENT;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    public ?string $apiToken = null;

    #[ORM\Column]
    public bool $actif = true;

    /** Solde virtuel en Ariary (portefeuille). */
    #[ORM\Column(type: Types::DECIMAL, precision: 14, scale: 2, options: ['default' => '0.00'])]
    public string $solde = '0.00';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $dateInscription;

    /** Code de sécurité du portefeuille (haché), exigé pour les retraits. */
    #[ORM\Column(length: 255, nullable: true)]
    public ?string $pinHash = null;

    #[ORM\Column(options: ['default' => 0])]
    public int $pinEchecs = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $pinBloqueJusqua = null;

    /** Dernier changement sensible (mot de passe, code, email) : suspend les retraits quelques heures. */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $securiteChangeeLe = null;

    #[ORM\Column(options: ['default' => 0])]
    public int $echecsConnexion = 0;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $connexionBloqueJusqua = null;

    /** Mot de passe défini par l'admin : l'utilisateur doit le changer avant tout autre usage. */
    #[ORM\Column(options: ['default' => false])]
    public bool $mdpTemporaire = false;

    public function __construct()
    {
        $this->dateInscription = new \DateTimeImmutable();
    }

    public function getUserIdentifier(): string { return $this->email; }
    public function getPassword(): string { return $this->password; }
    public function eraseCredentials(): void {}

    public function getRoles(): array
    {
        return match ($this->role) {
            self::ADMIN => ['ROLE_ADMIN', 'ROLE_USER'],
            self::VENDEUR => ['ROLE_VENDEUR', 'ROLE_USER'],
            default => ['ROLE_CLIENT', 'ROLE_USER'],
        };
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'nom' => $this->nom, 'prenom' => $this->prenom,
            'email' => $this->email, 'telephone' => $this->telephone,
            'role' => $this->role, 'actif' => $this->actif, 'pinDefini' => $this->pinHash !== null, 'mdpTemporaire' => $this->mdpTemporaire, 'solde' => (float) $this->solde,
            'dateInscription' => $this->dateInscription->format('Y-m-d H:i'),
        ];
    }
}
