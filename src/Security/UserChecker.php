<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Refuse la connexion (formulaire ou Google) aux comptes désactivés
 * depuis l'admin et aux comptes dont l'e-mail n'est pas confirmé.
 */
final class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        if ($user->isInactive()) {
            throw new CustomUserMessageAccountStatusException('Ce compte a été désactivé.');
        }

        if (!$user->isVerified()) {
            throw new CustomUserMessageAccountStatusException(
                'Confirme ton adresse e-mail avec le lien reçu à l\'inscription avant de te connecter.'
            );
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
    }
}
