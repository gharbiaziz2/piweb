<?php

namespace App\Service;

use App\Entity\ReservationVoyage;
use Dompdf\Dompdf;
use Dompdf\Options;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ReservationVoyageMailer
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly UriSigner $uriSigner,
        #[Autowire(env: 'string:MAILER_FROM')]
        private readonly string $fromAddress,
    ) {
    }

    public function sendConfirmationEmail(ReservationVoyage $reservation): void
    {
        $user = $reservation->getUser();
        $confirmationUrl = $this->buildReservationConfirmationUrl($reservation);
        $htmlDocument = $this->renderReservationHtmlDocument($reservation);
        $qrCodePng = $this->generateQrCode($confirmationUrl);
        $pdfDocument = $this->generateReservationPdf($reservation, $confirmationUrl, $qrCodePng);

        $email = (new Email())
            ->from($this->fromAddress !== '' ? $this->fromAddress : 'no-reply@carthagevoyage.local')
            ->to($user->getEmail())
            ->subject('Confirmation de votre voyage - Carthage Voyage')
            ->text($this->buildTextBody($reservation, $confirmationUrl))
            ->html($this->buildHtmlBody($reservation, $confirmationUrl, $qrCodePng))
            ->attach($htmlDocument, sprintf('reservation-voyage-%d.html', $reservation->getIdReservationVoyage()), 'text/html')
            ->attach($pdfDocument, sprintf('reservation-voyage-%d.pdf', $reservation->getIdReservationVoyage()), 'application/pdf');

        $this->mailer->send($email);
    }

    public function renderReservationHtmlDocument(ReservationVoyage $reservation): string
    {
        $confirmationUrl = $this->buildReservationConfirmationUrl($reservation);
        $qrCodePng = $this->generateQrCode($confirmationUrl);

        return $this->buildReservationHtmlDocument($reservation, $confirmationUrl, base64_encode($qrCodePng));
    }

    private function buildTextBody(ReservationVoyage $reservation, string $confirmationUrl): string
    {
        $user = $reservation->getUser();
        $voyage = $reservation->getVoyage();

        return implode("\n", array_filter([
            'Bonjour ' . $user->getFirstName() . ',',
            '',
            'Votre reservation de voyage est maintenant confirmee.',
            '',
            'Details du voyage :',
            '- Reservation #' . $reservation->getIdReservationVoyage(),
            '- Voyage : ' . $voyage->getTypeVoyage(),
            '- Depart : ' . $voyage->getDateDepart()->format('d/m/Y'),
            '- Retour : ' . $voyage->getDateRetour()->format('d/m/Y'),
            '- Montant total : ' . number_format((float) $reservation->getMontantTotal(), 2, ',', ' ') . ' TND',
            $reservation->getNumeroClient() ? '- Numero client : ' . $reservation->getNumeroClient() : null,
            $reservation->getBagageWeight() ? '- Poids bagage : ' . $reservation->getBagageWeight() . ' kg' : null,
            '',
            'Lien de confirmation de reservation : ' . $confirmationUrl,
            'Le fichier HTML complet du voyage est joint a cet email.',
            'Le recapitulatif PDF est joint a cet email.',
            '',
            'Merci de votre confiance.',
            'Carthage Voyage',
        ]));
    }

    private function buildHtmlBody(ReservationVoyage $reservation, string $confirmationUrl, string $qrCodePng): string
    {
        $user = $reservation->getUser();
        $voyage = $reservation->getVoyage();
        $qrDataUri = 'data:image/png;base64,' . base64_encode($qrCodePng);
        $reservationNumber = $reservation->getIdReservationVoyage();
        $amount = number_format((float) $reservation->getMontantTotal(), 2, ',', ' ') . ' TND';
        $numeroClient = $reservation->getNumeroClient();
        $bagageWeight = $reservation->getBagageWeight();

        return '
            <div style="margin: 0; padding: 32px 16px; background: #f3f7fb; font-family: Verdana, Geneva, sans-serif; color: #10243e; line-height: 1.6;">
                <div style="max-width: 680px; margin: 0 auto; background: #ffffff; border-radius: 24px; overflow: hidden; box-shadow: 0 18px 45px rgba(16, 36, 62, 0.12);">
                    <div style="padding: 32px 36px; background: linear-gradient(135deg, #0f4c81 0%, #1a936f 100%); color: #ffffff;">
                        <p style="margin: 0 0 10px; font-size: 12px; letter-spacing: 0.18em; text-transform: uppercase; opacity: 0.82;">Carthage Voyage</p>
                        <h1 style="margin: 0 0 12px; font-size: 30px; line-height: 1.2;">Votre reservation est prete</h1>
                        <p style="margin: 0; font-size: 16px; max-width: 520px; color: rgba(255, 255, 255, 0.88);">Retrouvez ci-dessous tous les details utiles pour consulter votre confirmation et preparer votre voyage.</p>
                    </div>

                    <div style="padding: 32px 36px 18px;">
                        <p style="margin: 0 0 18px; font-size: 16px;">Bonjour ' . $this->escape($user->getFirstName()) . ',</p>
                        <p style="margin: 0 0 24px; color: #41556d;">Votre reservation de voyage est bien enregistree. Utilisez le lien de confirmation ci-dessous pour consulter votre fiche de reservation.</p>

                        <div style="margin-bottom: 26px; padding: 22px 24px; background: linear-gradient(180deg, #f7fbff 0%, #eef6fb 100%); border: 1px solid #d8e6f2; border-radius: 18px;">
                            <table style="width: 100%; border-collapse: collapse;">
                                <tr>
                                    <td style="padding: 0 0 14px; font-size: 13px; color: #6a7f95;">Reservation</td>
                                    <td style="padding: 0 0 14px; font-size: 13px; color: #6a7f95;">Voyage</td>
                                    <td style="padding: 0 0 14px; font-size: 13px; color: #6a7f95;">Montant</td>
                                </tr>
                                <tr>
                                    <td style="padding: 0; font-size: 22px; font-weight: 700; color: #10243e;">#' . $reservationNumber . '</td>
                                    <td style="padding: 0; font-size: 18px; font-weight: 700; color: #10243e;">' . $this->escape($voyage->getTypeVoyage()) . '</td>
                                    <td style="padding: 0; font-size: 22px; font-weight: 700; color: #11795c;">' . $amount . '</td>
                                </tr>
                            </table>
                        </div>

                        <div style="margin-bottom: 28px;">
                            <table style="width: 100%; border-collapse: separate; border-spacing: 0 12px;">
                                <tr>
                                    <td style="width: 50%; padding: 16px 18px; background: #f8fafc; border: 1px solid #e4ecf3; border-radius: 14px;">
                                        <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; color: #73879b; margin-bottom: 6px;">Depart</div>
                                        <div style="font-size: 18px; font-weight: 700; color: #10243e;">' . $voyage->getDateDepart()->format('d/m/Y') . '</div>
                                    </td>
                                    <td style="width: 50%; padding: 16px 18px; background: #f8fafc; border: 1px solid #e4ecf3; border-radius: 14px;">
                                        <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; color: #73879b; margin-bottom: 6px;">Retour</div>
                                        <div style="font-size: 18px; font-weight: 700; color: #10243e;">' . $voyage->getDateRetour()->format('d/m/Y') . '</div>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div style="padding: 22px 24px; background: #fffdf7; border: 1px solid #f2e7b8; border-radius: 18px; margin-bottom: 28px;">
                            <h2 style="margin: 0 0 16px; font-size: 18px; color: #10243e;">Informations de reservation</h2>
                            <p style="margin: 0 0 10px;"><strong>Guide :</strong> ' . $this->escape($voyage->getGuide()->getFirstName() . ' ' . $voyage->getGuide()->getLastName()) . '</p>
                            <p style="margin: 0 0 10px;"><strong>Date de reservation :</strong> ' . $reservation->getDateReservation()->format('d/m/Y H:i') . '</p>
                            ' . ($numeroClient ? '<p style="margin: 0 0 10px;"><strong>Numero client :</strong> ' . $this->escape($numeroClient) . '</p>' : '') . '
                            ' . ($bagageWeight ? '<p style="margin: 0;"><strong>Poids bagage :</strong> ' . $this->escape($bagageWeight) . ' kg</p>' : '') . '
                        </div>

                        <div style="text-align: center; padding: 26px 24px; background: #f8fbff; border: 1px solid #d9e8f5; border-radius: 20px; margin-bottom: 24px;">
                            <p style="margin: 0 0 12px; font-size: 17px; font-weight: 700; color: #10243e;">Confirmer</p>
                            <p style="margin: 0 0 18px; color: #5a6f86;">Le lien ci-dessous vous permet d ouvrir votre confirmation de reservation en toute securite.</p>
                            <a href="' . $this->escape($confirmationUrl) . '" style="display: inline-block; padding: 14px 28px; border-radius: 999px; background: linear-gradient(135deg, #1a936f 0%, #0f7b5b 100%); color: #ffffff; text-decoration: none; font-size: 15px; font-weight: 700;">Confirmer</a>
                        </div>

                        <div style="text-align: center; padding: 24px; background: #ffffff; border: 1px dashed #c8d8e8; border-radius: 20px; margin-bottom: 24px;">
                            <p style="margin: 0 0 10px; font-size: 16px; font-weight: 700; color: #10243e;">Confirmation par QR code</p>
                            <p style="margin: 0 0 18px; color: #5a6f86;">Scannez ce QR code pour ouvrir directement votre page de confirmation depuis votre telephone.</p>
                            <img src="' . $qrDataUri . '" alt="QR code reservation" style="width: 190px; height: 190px; display: block; margin: 0 auto 14px; border-radius: 16px; background: #ffffff; padding: 10px; box-shadow: 0 10px 24px rgba(16, 36, 62, 0.08);">
                            <p style="margin: 0; font-size: 12px; color: #73879b;">Lien securise valable pendant 90 jours.</p>
                        </div>

                        <div style="padding: 18px 20px; background: #f6f8fa; border-radius: 16px; color: #55697e; font-size: 14px;">
                            <p style="margin: 0 0 8px;"><strong>Pieces jointes incluses :</strong></p>
                            <p style="margin: 0;">Un fichier HTML complet et un recapitulatif PDF sont joints a cet email pour garder une copie locale de votre reservation.</p>
                        </div>
                    </div>

                    <div style="padding: 22px 36px 32px; background: #fbfdff; border-top: 1px solid #e7eef5;">
                        <p style="margin: 0 0 8px; color: #506578;">Merci de votre confiance.</p>
                        <p style="margin: 0; font-size: 16px; font-weight: 700; color: #10243e;">Carthage Voyage</p>
                    </div>
                </div>
            </div>
        ';
    }

    private function buildReservationConfirmationUrl(ReservationVoyage $reservation): string
    {
        $unsignedUrl = $this->urlGenerator->generate(
            'app_reservation_public_show',
            ['reservationId' => $reservation->getIdReservationVoyage()],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        return $this->uriSigner->sign($unsignedUrl, new \DateInterval('P90D'));
    }

    private function generateQrCode(string $reservationUrl): string
    {
        $builder = new Builder(
            writer: new PngWriter(),
            writerOptions: [],
            data: $reservationUrl,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 320,
            margin: 16,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        $result = $builder->build();

        return $result->getString();
    }

    private function generateReservationPdf(ReservationVoyage $reservation, string $reservationUrl, string $qrCodePng): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->buildPdfHtml($reservation, $reservationUrl, base64_encode($qrCodePng)));
        $dompdf->setPaper('A4');
        $dompdf->render();

        return $dompdf->output();
    }

    private function buildReservationHtmlDocument(ReservationVoyage $reservation, string $reservationUrl, string $qrCodeBase64): string
    {
        $voyage = $reservation->getVoyage();
        $user = $reservation->getUser();
        $destinationsListHtml = $this->buildDestinationsListHtml($reservation);
        $destinationsTableHtml = $this->buildDestinationsTableHtml($reservation);

        return '
            <html lang="fr">
                <head>
                    <meta charset="UTF-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Reservation voyage #' . $reservation->getIdReservationVoyage() . '</title>
                </head>
                <body style="font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 14px; line-height: 1.55;">
                    <div style="border-bottom: 3px solid #0d6efd; padding-bottom: 14px; margin-bottom: 24px;">
                        <h1 style="margin: 0 0 6px; font-size: 24px;">Confirmation de voyage</h1>
                        <p style="margin: 0; color: #4b5563;">Reservation #' . $reservation->getIdReservationVoyage() . ' - Carthage Voyage</p>
                    </div>
                    <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                        <tr>
                            <td style="width: 62%; vertical-align: top; padding-right: 18px;">
                                <h2 style="font-size: 18px; margin: 0 0 10px;">Voyage confirme</h2>
                                <p><strong>Client :</strong> ' . $this->escape($user->getFirstName() . ' ' . $user->getLastName()) . '</p>
                                <p><strong>Email :</strong> ' . $this->escape($user->getEmail()) . '</p>
                                <p><strong>Voyage :</strong> ' . $this->escape($voyage->getTypeVoyage()) . '</p>
                                <p><strong>Guide :</strong> ' . $this->escape($voyage->getGuide()->getFirstName() . ' ' . $voyage->getGuide()->getLastName()) . '</p>
                                <p><strong>Date de reservation :</strong> ' . $reservation->getDateReservation()->format('d/m/Y H:i') . '</p>
                                <p><strong>Date de depart :</strong> ' . $voyage->getDateDepart()->format('d/m/Y') . '</p>
                                <p><strong>Date de retour :</strong> ' . $voyage->getDateRetour()->format('d/m/Y') . '</p>
                                <p><strong>Statut :</strong> ' . $this->escape($reservation->getStatut()) . '</p>
                                <p><strong>Montant total :</strong> ' . $this->formatAmount($reservation->getMontantTotal()) . ' TND</p>
                                ' . ($reservation->getNumeroClient() ? '<p><strong>Numero client :</strong> ' . $this->escape($reservation->getNumeroClient()) . '</p>' : '') . '
                                ' . ($reservation->getBagageWeight() ? '<p><strong>Poids bagage :</strong> ' . $this->escape($reservation->getBagageWeight()) . ' kg</p>' : '') . '
                            </td>
                            <td style="width: 38%; vertical-align: top; text-align: center;">
                                <div style="border: 1px solid #dbe3f0; border-radius: 12px; padding: 16px;">
                                    <p style="margin-top: 0; margin-bottom: 10px;"><strong>QR code de consultation</strong></p>
                                    <img src="data:image/png;base64,' . $qrCodeBase64 . '" alt="QR code reservation" style="width: 180px; height: 180px;">
                                    <p style="font-size: 11px; color: #4b5563; margin-bottom: 0;">Scannez pour telecharger le fichier HTML complet de la reservation.</p>
                                </div>
                            </td>
                        </tr>
                    </table>
                    <div style="background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; margin-bottom: 18px;">
                        <h3 style="font-size: 16px; margin-top: 0;">Destinations</h3>
                        ' . $destinationsTableHtml . '
                    </div>
                    <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 10px; padding: 16px;">
                        <p style="margin: 0 0 8px;"><strong>Lien de telechargement :</strong></p>
                        <p style="margin: 0; color: #1d4ed8; word-break: break-all;">' . $this->escape($reservationUrl) . '</p>
                    </div>
                    <div style="margin-top: 18px; color: #4b5563;">
                        <p style="margin: 0 0 8px;"><strong>Resume rapide des destinations :</strong></p>
                        <ul style="padding-left: 18px; margin: 0;">
                            ' . $destinationsListHtml . '
                        </ul>
                    </div>
                </body>
            </html>
        ';
    }

    private function buildPdfHtml(ReservationVoyage $reservation, string $reservationUrl, string $qrCodeBase64): string
    {
        return $this->buildReservationHtmlDocument($reservation, $reservationUrl, $qrCodeBase64);
    }

    private function buildDestinationsListHtml(ReservationVoyage $reservation): string
    {
        $items = '';

        foreach ($reservation->getVoyage()->getDestinations() as $destination) {
            $items .= '<li>' . $this->escape(sprintf(
                '%s -> %s%s',
                $destination->getPaysDepart(),
                $destination->getPaysArrivee(),
                $destination->getDescription() ? ' (' . $destination->getDescription() . ')' : ''
            )) . '</li>';
        }

        return $items !== '' ? $items : '<li>Aucune destination detaillee.</li>';
    }

    private function buildDestinationsTableHtml(ReservationVoyage $reservation): string
    {
        $rows = '';

        foreach ($reservation->getVoyage()->getDestinations() as $destination) {
            $rows .= '
                <tr>
                    <td style="border: 1px solid #dbe3f0; padding: 10px;">' . $this->escape($destination->getPaysDepart()) . '</td>
                    <td style="border: 1px solid #dbe3f0; padding: 10px;">' . $this->escape($destination->getPaysArrivee()) . '</td>
                    <td style="border: 1px solid #dbe3f0; padding: 10px;">' . $this->escape($destination->getDescription() ?: '-') . '</td>
                </tr>
            ';
        }

        if ($rows === '') {
            return '<p style="margin: 0;">Aucune destination detaillee.</p>';
        }

        return '
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #e0ecff;">
                        <th style="border: 1px solid #dbe3f0; padding: 10px; text-align: left;">Pays de depart</th>
                        <th style="border: 1px solid #dbe3f0; padding: 10px; text-align: left;">Pays d&apos;arrivee</th>
                        <th style="border: 1px solid #dbe3f0; padding: 10px; text-align: left;">Description</th>
                    </tr>
                </thead>
                <tbody>' . $rows . '</tbody>
            </table>
        ';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    private function formatAmount(float|string $amount): string
    {
        return number_format((float) $amount, 2, ',', ' ');
    }
}
