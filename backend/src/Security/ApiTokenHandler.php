<?php
namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/** Authentification stateless par jeton (Authorization: Bearer <token>). */
class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private EntityManagerInterface $em) {}

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['apiToken' => $accessToken]);
        if (!$user || !$user->actif) {
            throw new BadCredentialsException('Jeton invalide ou compte désactivé.');
        }
        return new UserBadge($user->getUserIdentifier());
    }
}
