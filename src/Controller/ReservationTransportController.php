<?php

namespace App\Controller;

use App\Entity\ReservationTransport;
use App\Service\ReservationTransportMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation-transport')]
#[IsGranted('ROLE_USER')]
class ReservationTransportController extends AbstractController
{
    /**
     * Confirm a transport reservation with phone number
     */
    #[Route('/{reservationId<\d+>}/confirm', name: 'app_reservation_transport_confirm', methods: ['POST'])]
    public function confirm(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em,
        ReservationTransportMailer $reservationTransportMailer
    ): Response {
        $reservation = $em->getRepository(ReservationTransport::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot confirm this reservation');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('confirm_transport' . $reservationId, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        if ($reservation->getStatut() !== 'EN_ATTENTE') {
            $this->addFlash('error', 'This reservation cannot be confirmed');
            return $this->redirectToRoute('app_reservation_list');
        }

        // Get phone number
        $phoneNumber = $request->request->get('phone_number');
        
        if ($phoneNumber) {
            $reservation->setPhoneNumber($phoneNumber);
        }

        $reservation->setStatut('CONFIRMEE');

        $em->persist($reservation);
        $em->flush();

        try {
            $reservationTransportMailer->sendReservationEmail($reservation, 'confirmed');
        } catch (\Throwable) {
            $this->addFlash('warning', 'Transport reservation confirmed, but the confirmation email could not be sent.');
        }

        $this->addFlash('success', 'Transport reservation confirmed!');
        return $this->redirectToRoute('app_reservation_list');
    }

    /**
     * Cancel a transport reservation
     */
    #[Route('/{reservationId<\d+>}/cancel', name: 'app_reservation_transport_cancel', methods: ['POST'])]
    public function cancel(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationTransport::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot cancel this reservation');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('cancel_transport' . $reservationId, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        if ($reservation->getStatut() === 'ANNULEE' || $reservation->getStatut() === 'COMPLETEE') {
            $this->addFlash('error', 'You cannot cancel this reservation');
            return $this->redirectToRoute('app_reservation_list');
        }

        $reservation->setStatut('ANNULEE');

        $em->persist($reservation);
        $em->flush();

        $this->addFlash('success', 'Transport reservation cancelled!');
        return $this->redirectToRoute('app_reservation_list');
    }
}
