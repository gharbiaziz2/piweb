<?php

namespace App\Controller;

use App\Entity\ReservationVoyage;
use App\Entity\Voyage;
use App\Service\ReservationVoyageMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation')]
#[IsGranted('ROLE_USER')]
class ReservationVoyageController extends AbstractController
{
    /**
     * List all reservations for the current user
     */
    #[Route('', name: 'app_reservation_list', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $reservations = $em->getRepository(ReservationVoyage::class)->findBy(
            ['user' => $this->getUser()],
            ['date_reservation' => 'DESC']
        );

        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    /**
     * View a single reservation
     */
    #[Route('/{reservationId<\d+>}', name: 'app_reservation_show', methods: ['GET'])]
    public function show(int $reservationId, EntityManagerInterface $em): Response
    {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot access this reservation');
        }

        return $this->render('reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    /**
     * Edit a reservation
     */
    #[Route('/{reservationId<\d+>}/edit', name: 'app_reservation_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot edit this reservation');
        }

        // Check if reservation can be edited (not confirmed or completed)
        if ($reservation->getStatut() !== 'EN_ATTENTE') {
            $this->addFlash('error', 'You can only edit pending reservations');
            return $this->redirectToRoute('app_reservation_show', ['reservationId' => $reservationId]);
        }

        if ($request->isMethod('POST')) {
            $montantTotal = $request->request->get('montant_total');

            if ($montantTotal) {
                $reservation->setMontantTotal((float)$montantTotal);
            }

            $em->persist($reservation);
            $em->flush();

            $this->addFlash('success', 'Reservation updated successfully!');
            return $this->redirectToRoute('app_reservation_show', ['reservationId' => $reservationId]);
        }

        return $this->render('reservation/edit.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    /**
     * Cancel a reservation
     */
    #[Route('/{reservationId<\d+>}/cancel', name: 'app_reservation_voyage_cancel', methods: ['POST'])]
    public function cancel(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot cancel this reservation');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('cancel' . $reservationId, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        // Check if reservation can be cancelled
        if ($reservation->getStatut() === 'ANNULEE' || $reservation->getStatut() === 'COMPLETEE') {
            $this->addFlash('error', 'You cannot cancel this reservation');
            return $this->redirectToRoute('app_reservation_show', ['reservationId' => $reservationId]);
        }

        // Restore available places
        $voyage = $reservation->getVoyage();
        $voyage->setPlacesDisponibles($voyage->getPlacesDisponibles() + 1);

        $reservation->setStatut('ANNULEE');

        $em->persist($voyage);
        $em->persist($reservation);
        $em->flush();

        $this->addFlash('success', 'Reservation cancelled successfully!');
        return $this->redirectToRoute('app_reservation_list');
    }

    /**
     * Confirm a reservation (for admin/system)
     */
    #[Route('/{reservationId<\d+>}/confirm', name: 'app_reservation_confirm', methods: ['POST'])]
    public function confirm(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em,
        ReservationVoyageMailer $reservationVoyageMailer
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot confirm this reservation');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('confirm' . $reservationId, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        if ($reservation->getStatut() !== 'EN_ATTENTE') {
            $this->addFlash('error', 'This reservation cannot be confirmed');
            return $this->redirectToRoute('app_reservation_show', ['reservationId' => $reservationId]);
        }

        // Get and set numero_client and bagage_weight
        $numeroClient = $request->request->get('numero_client');
        $bagageWeight = $request->request->get('bagage_weight');

        if ($numeroClient) {
            $reservation->setNumeroClient($numeroClient);
        }
        if ($bagageWeight) {
            $reservation->setBagageWeight((string)$bagageWeight);
        }

        $em->persist($reservation);
        $em->flush();

        try {
            $reservationVoyageMailer->sendConfirmationEmail($reservation);
        } catch (\Throwable $e) {
            $this->addFlash('warning', 'La demande de confirmation a ete enregistree, mais l email de confirmation n a pas pu etre envoye.');
            return $this->redirectToRoute('app_reservation_list');
        }

        $this->addFlash('success', 'Email de confirmation envoye. Le statut passera a CONFIRMEE apres validation via votre email.');
        return $this->redirectToRoute('app_reservation_list');
    }

    /**
     * Delete a reservation
     */
    #[Route('/{reservationId<\d+>}/delete', name: 'app_reservation_delete', methods: ['POST'])]
    public function delete(
        int $reservationId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationVoyage::class)->find($reservationId);

        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        // Check if user owns this reservation (or is admin)
        if ($reservation->getUser() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You cannot delete this reservation');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('delete' . $reservationId, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        // Restore available places
        $voyage = $reservation->getVoyage();
        $voyage->setPlacesDisponibles($voyage->getPlacesDisponibles() + 1);

        $em->persist($voyage);
        $em->remove($reservation);
        $em->flush();

        $this->addFlash('success', 'Reservation deleted successfully!');
        return $this->redirectToRoute('app_reservation_list');
    }
}
