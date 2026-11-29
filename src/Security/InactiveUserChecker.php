<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Evita que una cuenta desactivada desde /admin pueda iniciar sesión o
 * continuar con una sesión ya abierta.
 */
final class InactiveUserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        $this->assertActive($user);
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        $this->assertActive($user);
    }

    private function assertActive(UserInterface $user): void
    {
        if ($user instanceof User && false === $user->isActive()) {
            throw new CustomUserMessageAuthenticationException('Tu cuenta está desactivada. Contactá al administrador.');
        }
    }
}
