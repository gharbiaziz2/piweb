<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Voyage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class VoyageOfferMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly VoyageDiscountService $voyageDiscountService,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire(env: 'string:MAILER_FROM')]
        private readonly string $fromAddress,
    ) {
    }

    /**
     * @param User[] $users
     */
    public function sendOfferToUsers(Voyage $voyage, array $users): int
    {
        $pricing = $this->voyageDiscountService->getPricingDetails($voyage);

        if (!$pricing['hasDiscount']) {
            return 0;
        }

        $sentCount = 0;
        $offerUrl = $this->urlGenerator->generate('app_voyage_show', [
            'voyageId' => $voyage->getIdVoyage(),
        ], UrlGeneratorInterface::ABSOLUTE_URL);

        $from = $this->fromAddress !== '' ? $this->fromAddress : 'no-reply@carthagevoyage.local';

        foreach ($users as $user) {
            if (!$user instanceof User || trim($user->getEmail()) === '' || $user->getStatut() !== 'ACTIVE') {
                continue;
            }

            $email = (new Email())
                ->from($from)
                ->to($user->getEmail())
                ->subject(sprintf('Offre speciale: %s a -%d%%', $voyage->getTypeVoyage(), $pricing['discountPercent']))
                ->text($this->buildTextBody($user, $voyage, $pricing, $offerUrl))
                ->html($this->buildHtmlBody($user, $voyage, $pricing, $offerUrl));

            $this->mailer->send($email);
            $sentCount++;
        }

        return $sentCount;
    }

    private function buildTextBody(User $user, Voyage $voyage, array $pricing, string $offerUrl): string
    {
        return implode("\n", [
            'Bonjour ' . $user->getFirstName() . ',',
            '',
            'Une offre speciale est disponible sur le voyage ' . $voyage->getTypeVoyage() . '.',
            sprintf('Ancien prix: %.2f TND', $pricing['originalPrice']),
            sprintf('Nouveau prix: %.2f TND (-%d%%)', $pricing['discountedPrice'], $pricing['discountPercent']),
            'Date de depart: ' . $voyage->getDateDepart()->format('d/m/Y'),
            'Date de retour: ' . $voyage->getDateRetour()->format('d/m/Y'),
            'Voir le voyage: ' . $offerUrl,
        ]);
    }

    private function buildHtmlBody(User $user, Voyage $voyage, array $pricing, string $offerUrl): string
    {
        $firstName = htmlspecialchars($user->getFirstName(), ENT_QUOTES);
        $type = htmlspecialchars($voyage->getTypeVoyage(), ENT_QUOTES);
        $depart = $voyage->getDateDepart()->format('d/m/Y');
        $retour = $voyage->getDateRetour()->format('d/m/Y');

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<body style="margin:0;padding:0;background:#f4f8fc;font-family:Arial,sans-serif;color:#1b2430;">
  <div style="max-width:680px;margin:0 auto;padding:32px 20px;">
    <div style="background:linear-gradient(135deg,#0d6efd,#20c997);color:#fff;border-radius:20px;padding:28px;">
      <div style="font-size:13px;letter-spacing:.08em;text-transform:uppercase;opacity:.85;">Offre speciale voyage</div>
      <h1 style="margin:10px 0 8px;font-size:30px;">{$type} a -{$pricing['discountPercent']}%</h1>
      <p style="margin:0;font-size:16px;line-height:1.6;">Bonjour {$firstName}, profitez d un prix promotionnel sur ce voyage avant le depart.</p>
    </div>
    <div style="background:#fff;border-radius:20px;padding:28px;margin-top:18px;box-shadow:0 14px 35px rgba(13,110,253,.08);">
      <p style="margin-top:0;">Le voyage <strong>{$type}</strong> est actuellement en promotion.</p>
      <p style="font-size:15px;line-height:1.7;margin:0 0 16px;">
        <span style="text-decoration:line-through;color:#6c757d;">{$pricing['originalPrice']} TND</span>
        <span style="font-size:24px;font-weight:700;color:#198754;margin-left:12px;">{$pricing['discountedPrice']} TND</span>
      </p>
      <p style="margin:0 0 8px;">Depart: <strong>{$depart}</strong></p>
      <p style="margin:0 0 20px;">Retour: <strong>{$retour}</strong></p>
      <a href="{$offerUrl}" style="display:inline-block;background:#0d6efd;color:#fff;text-decoration:none;padding:13px 20px;border-radius:999px;font-weight:700;">Voir l offre</a>
    </div>
  </div>
</body>
</html>
HTML;
    }
}
