<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:send-test-mail', description: 'Send a test email using the configured mailer')]
class SendTestMailCommand extends Command
{
    public function __construct(
        private readonly MailerInterface $mailer,
        #[Autowire(env: 'string:MAILER_FROM')]
        private readonly string $fromAddress,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('to', InputArgument::REQUIRED, 'Recipient email address');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $to = (string) $input->getArgument('to');
        $from = $this->fromAddress !== '' ? $this->fromAddress : 'no-reply@carthagevoyage.local';

        $email = (new Email())
            ->from($from)
            ->to($to)
            ->subject('Carthage Voyage test email')
            ->text('This is a test email from Carthage Voyage.');

        $this->mailer->send($email);

        $output->writeln('Test email sent to ' . $to);

        return Command::SUCCESS;
    }
}
