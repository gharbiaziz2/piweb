<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserStatusChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        $status = strtoupper(trim($user->getStatut()));

        if ($status === 'BANNED' || $user->getBadWordCount() > 2) {
            throw new CustomUserMessageAccountStatusException('Your account has been banned for repeated insults.');
        }

        if ($status === 'INACTIVE') {
            throw new CustomUserMessageAccountStatusException('Your account is inactive.');
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
    }
}
