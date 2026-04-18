<?php

namespace App\Controller;

use App\Entity\ReservationActivite;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation-activite')]
#[IsGranted('ROLE_USER')]
class ReservationActiviteController extends AbstractController
{
    /**
     * Confirm an activity reservation with phone number
     */
    #[Route('/{reservationId<\d+>}/confirm', name: 'app_reservation_activite_confirm', methods: ['POST'])]
    public function confirm(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationActivite::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot confirm this reservation');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('confirm_activite' . $reservationId, $request->request->get('_token'))) {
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

        $this->addFlash('success', 'Activity reservation confirmed!');
        return $this->redirectToRoute('app_reservation_list');
    }

    /**
     * Cancel an activity reservation
     */
    #[Route('/{reservationId<\d+>}/cancel', name: 'app_reservation_activite_cancel', methods: ['POST'])]
    public function cancel(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationActivite::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot cancel this reservation');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('cancel_activite' . $reservationId, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        if ($reservation->getStatut() === 'ANNULEE' || $reservation->getStatut() === 'COMPLETEE') {
            $this->addFlash('error', 'You cannot cancel this reservation');
            return $this->redirectToRoute('app_reservation_list');
        }

        $reservation->setStatut('ANNULEE');

        $em->persist($reservation);
        $em->flush();

        $this->addFlash('success', 'Activity reservation cancelled!');
        return $this->redirectToRoute('app_reservation_list');
    }
}
