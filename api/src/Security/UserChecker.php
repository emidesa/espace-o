<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Vérifications faites par Symfony à chaque authentification (connexion et jeton).
 */
class UserChecker implements UserCheckerInterface
{
    /** Avant la vérification du mot de passe ou du jeton */
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof User && $user->isBlocked()) {
            throw new CustomUserMessageAccountStatusException('Ton compte est bloqué.');
        }
    }

    /** Après : rien à vérifier pour l'instant */
    public function checkPostAuth(UserInterface $user): void
    {
    }
}
