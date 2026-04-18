<?php

namespace App\Twig;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AdminNotificationExtension extends AbstractExtension
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Security $security,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('admin_unread_notifications_count', [$this, 'getUnreadNotificationsCount']),
            new TwigFunction('admin_recent_notifications', [$this, 'getRecentNotifications']),
        ];
    }

    public function getUnreadNotificationsCount(): int
    {
        $admin = $this->getCurrentAdmin();
        if ($admin === null) {
            return 0;
        }

        return $this->em->getRepository(Notification::class)->count([
            'user' => $admin,
            'lu' => false,
        ]);
    }

    public function getRecentNotifications(int $limit = 5): array
    {
        $admin = $this->getCurrentAdmin();
        if ($admin === null) {
            return [];
        }

        return $this->em->getRepository(Notification::class)->findBy(
            ['user' => $admin],
            ['date_creation' => 'DESC'],
            $limit
        );
    }

    private function getCurrentAdmin(): ?User
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return null;
        }

        if (!in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return null;
        }

        return $user;
    }
}
