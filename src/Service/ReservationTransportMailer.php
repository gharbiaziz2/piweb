<?php

namespace App\Service;

use App\Entity\ReservationTransport;
use App\Entity\TransportLocal;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class ReservationTransportMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        #[Autowire(env: 'string:MAILER_FROM')]
        private readonly string $fromAddress,
    ) {
    }

    public function sendReservationEmail(ReservationTransport $reservation, string $mode = 'pending'): void
    {
        $user = $reservation->getUser();
        $transport = $reservation->getTransports()->first();

        if (!$transport instanceof TransportLocal) {
            throw new \RuntimeException('Transport details are missing for this reservation.');
        }

        $email = (new Email())
            ->from($this->fromAddress !== '' ? $this->fromAddress : 'no-reply@carthagevoyage.local')
            ->to($user->getEmail())
            ->subject($mode === 'confirmed'
                ? 'Confirmation de votre reservation transport - Carthage Voyage'
                : 'Votre reservation transport est enregistree - Carthage Voyage')
            ->text($this->buildTextBody($reservation, $transport, $mode))
            ->html($this->buildHtmlBody($reservation, $transport, $mode));

        $this->mailer->send($email);
    }

    private function buildTextBody(ReservationTransport $reservation, TransportLocal $transport, string $mode): string
    {
        $intro = $mode === 'confirmed'
            ? 'Votre reservation transport est maintenant confirmee.'
            : 'Votre reservation transport a bien ete enregistree et reste en attente de confirmation.';

        return implode("\n", [
            'Bonjour ' . $reservation->getUser()->getFirstName() . ',',
            '',
            $intro,
            '',
            'Details de votre reservation :',
            '- Reservation #' . $reservation->getIdReservationTransport(),
            '- Compagnie : ' . $transport->getCompagnie(),
            '- Type : ' . $transport->getTypeTransport(),
            '- Route : ' . $transport->getPaysDepart() . ' -> ' . $transport->getPaysArrivee(),
            '- Date de depart : ' . $transport->getDateDepart()->format('d/m/Y'),
            '- Date de retour : ' . $transport->getDateRetour()->format('d/m/Y'),
            '- Prix total : ' . number_format((float) $reservation->getPrixTotal(), 2, ',', ' ') . ' TND',
            '- Statut : ' . $reservation->getStatut(),
            $reservation->getPhoneNumber() ? '- Telephone : ' . $reservation->getPhoneNumber() : '',
            '',
            'Merci de votre confiance.',
            'Carthage Voyage',
        ]);
    }

    private function buildHtmlBody(ReservationTransport $reservation, TransportLocal $transport, string $mode): string
    {
        $title = $mode === 'confirmed'
            ? 'Votre reservation transport est confirmee'
            : 'Votre reservation transport est bien enregistree';

        $message = $mode === 'confirmed'
            ? 'Votre transport est confirme. Retrouvez ci-dessous le recapitulatif complet , Payer visa strip in website.'
            : 'Votre reservation a bien ete prise en compte. Retrouvez ci-dessous tous les details utiles.';

        return '
            <div style="margin:0;padding:32px 16px;background:#f3f7fb;font-family:Verdana,Geneva,sans-serif;color:#10243e;line-height:1.6;">
                <div style="max-width:680px;margin:0 auto;background:#ffffff;border-radius:24px;overflow:hidden;box-shadow:0 18px 45px rgba(16,36,62,0.12);">
                    <div style="padding:32px 36px;background:linear-gradient(135deg,#0f4c81 0%,#1a936f 100%);color:#ffffff;">
                        <p style="margin:0 0 10px;font-size:12px;letter-spacing:0.18em;text-transform:uppercase;opacity:0.82;">Carthage Voyage</p>
                        <h1 style="margin:0 0 12px;font-size:28px;line-height:1.2;">' . $this->escape($title) . '</h1>
                        <p style="margin:0;font-size:16px;color:rgba(255,255,255,0.88);">' . $this->escape($message) . '</p>
                    </div>
                    <div style="padding:32px 36px 24px;">
                        <p style="margin:0 0 20px;font-size:16px;">Bonjour ' . $this->escape($reservation->getUser()->getFirstName()) . ',</p>
                        <div style="margin-bottom:24px;padding:22px 24px;background:linear-gradient(180deg,#f7fbff 0%,#eef6fb 100%);border:1px solid #d8e6f2;border-radius:18px;">
                            <table style="width:100%;border-collapse:collapse;">
                                <tr>
                                    <td style="padding:0 0 12px;font-size:13px;color:#6a7f95;">Reservation</td>
                                    <td style="padding:0 0 12px;font-size:13px;color:#6a7f95;">Compagnie</td>
                                    <td style="padding:0 0 12px;font-size:13px;color:#6a7f95;">Montant</td>
                                </tr>
                                <tr>
                                    <td style="padding:0;font-size:22px;font-weight:700;color:#10243e;">#' . $reservation->getIdReservationTransport() . '</td>
                                    <td style="padding:0;font-size:18px;font-weight:700;color:#10243e;">' . $this->escape($transport->getCompagnie()) . '</td>
                                    <td style="padding:0;font-size:22px;font-weight:700;color:#11795c;">' . number_format((float) $reservation->getPrixTotal(), 2, ',', ' ') . ' TND</td>
                                </tr>
                            </table>
                        </div>
                        <div style="padding:22px 24px;background:#fffdf7;border:1px solid #f2e7b8;border-radius:18px;">
                            <p style="margin:0 0 10px;"><strong>Type :</strong> ' . $this->escape($transport->getTypeTransport()) . '</p>
                            <p style="margin:0 0 10px;"><strong>Route :</strong> ' . $this->escape($transport->getPaysDepart() . ' -> ' . $transport->getPaysArrivee()) . '</p>
                            <p style="margin:0 0 10px;"><strong>Date de depart :</strong> ' . $transport->getDateDepart()->format('d/m/Y') . '</p>
                            <p style="margin:0 0 10px;"><strong>Date de retour :</strong> ' . $transport->getDateRetour()->format('d/m/Y') . '</p>
                            <p style="margin:0 0 10px;"><strong>Date de reservation :</strong> ' . $reservation->getDateReservation()->format('d/m/Y') . '</p>
                            <p style="margin:0 0 10px;"><strong>Statut :</strong> ' . $this->escape($reservation->getStatut()) . '</p>
                            ' . ($reservation->getPhoneNumber() ? '<p style="margin:0;"><strong>Telephone :</strong> ' . $this->escape($reservation->getPhoneNumber()) . '</p>' : '') . '
                        </div>
                    </div>
                </div>
            </div>
        ';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
