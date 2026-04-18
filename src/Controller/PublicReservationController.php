<?php

namespace App\Controller;

use App\Entity\ReservationVoyage;
use App\Service\ReservationVoyageMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/reservation/public')]
class PublicReservationController extends AbstractController
{
    #[Route('/{reservationId<\d+>}', name: 'app_reservation_public_show', methods: ['GET'])]
    public function show(
        int $reservationId,
        Request $request,
        EntityManagerInterface $entityManager,
        UriSigner $uriSigner
    ): Response {
        if (!$uriSigner->checkRequest($request)) {
            throw $this->createAccessDeniedException('Lien de reservation invalide ou expire.');
        }

        $reservation = $entityManager->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        if ($reservation->getStatut() === 'EN_ATTENTE') {
            $reservation->setStatut('CONFIRMEE');
            $entityManager->persist($reservation);
            $entityManager->flush();
        }

        return $this->render('reservation/public_show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{reservationId<\d+>}/download-html', name: 'app_reservation_public_download_html', methods: ['GET'])]
    public function downloadHtml(
        int $reservationId,
        Request $request,
        EntityManagerInterface $entityManager,
        UriSigner $uriSigner,
        ReservationVoyageMailer $reservationVoyageMailer
    ): Response {
        if (!$uriSigner->checkRequest($request)) {
            throw $this->createAccessDeniedException('Lien de reservation invalide ou expire.');
        }

        $reservation = $entityManager->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        $htmlDocument = $reservationVoyageMailer->renderReservationHtmlDocument($reservation);
        $filename = sprintf('reservation-voyage-%d.html', $reservation->getIdReservationVoyage());

        $response = new Response($htmlDocument);
        $response->headers->set('Content-Type', 'text/html; charset=UTF-8');
        $response->headers->set(
            'Content-Disposition',
            HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $filename)
        );

        return $response;
    }
}
