<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

class PasswordResetMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        #[Autowire(env: 'string:MAILER_FROM')]
        private readonly string $fromEmail,
    ) {
    }

    public function sendResetLink(User $user, string $resetUrl): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address($this->fromEmail, 'Carthage Voyage'))
            ->to($user->getEmail())
            ->subject('Reset your password')
            ->htmlTemplate('auth/emails/reset_password.html.twig')
            ->context([
                'user' => $user,
                'resetUrl' => $resetUrl,
                'expiresInMinutes' => 60,
            ]);

        $this->mailer->send($email);
    }
}
