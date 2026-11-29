<?php

namespace App\Twig;

use App\Entity\User;
use App\Repository\NotificationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Expone el contador de notificaciones sin obligar a cada controlador a pasarlo.
 */
final class NotificationExtension extends AbstractExtension
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly Security $security,
    ) {
    }

    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('notification_count', [$this, 'countUnread']),
        ];
    }

    public function countUnread(): int
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return 0;
        }

        return $this->notifications->countUnread($user);
    }
}
