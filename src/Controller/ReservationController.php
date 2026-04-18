<?php

namespace App\Controller;

use App\Entity\ReservationVoyage;
use App\Entity\ReservationActivite;
use App\Entity\ReservationHotel;
use App\Entity\ReservationTransport;
use App\Entity\ReservationChambre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ReservationController extends AbstractController
{
    #[Route('/reservation', name: 'app_reservation')]
    public function listUserReservations(EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $user = $this->getUser();
        
        // Refresh user to get latest data
        $em->refresh($user);
        
        // Get hotel room, voyage, activity, and transport reservations with fresh data
        $chambreReservations = $em->getRepository(ReservationChambre::class)->findBy(
            ['user' => $user],
            ['date_reservation' => 'DESC']
        );
        
        $voyageReservations = $em->getRepository(ReservationVoyage::class)->findBy(
            ['user' => $user],
            ['date_reservation' => 'DESC']
        );
        
        $activiteReservations = $em->getRepository(ReservationActivite::class)->findBy(
            ['user' => $user],
            ['date_reservation' => 'DESC']
        );
        
        $transportReservations = $em->getRepository(ReservationTransport::class)->findBy(
            ['user' => $user],
            ['date_reservation' => 'DESC']
        );
        
        return $this->render('reservation/list.html.twig', [
            'chambreReservations' => $chambreReservations,
            'voyageReservations' => $voyageReservations,
            'activiteReservations' => $activiteReservations,
            'transportReservations' => $transportReservations,
        ]);
    }

    #[Route('/reservations/voyages', name: 'app_reservations_voyages')]
    public function listVoyageReservations(EntityManagerInterface $em): Response
    {
        $reservations = $em->getRepository(ReservationVoyage::class)->findAll();
        
        return $this->render('reservation/voyage_list.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/reservations/voyages/{id}', name: 'app_reservation_voyage_show')]
    public function showVoyageReservation(ReservationVoyage $reservation): Response
    {
        return $this->render('reservation/voyage_show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/reservations/activites', name: 'app_reservations_activites')]
    public function listActiviteReservations(EntityManagerInterface $em): Response
    {
        $reservations = $em->getRepository(ReservationActivite::class)->findAll();
        
        return $this->render('reservation/activite_list.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/reservations/hotels', name: 'app_reservations_hotels')]
    public function listHotelReservations(EntityManagerInterface $em): Response
    {
        $reservations = $em->getRepository(ReservationHotel::class)->findAll();
        
        return $this->render('reservation/hotel_list.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/reservations/transports', name: 'app_reservations_transports')]
    public function listTransportReservations(EntityManagerInterface $em): Response
    {
        $reservations = $em->getRepository(ReservationTransport::class)->findAll();
        
        return $this->render('reservation/transport_list.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/reservation/{id}/cancel-chambre', name: 'app_reservation_chambre_cancel', methods: ['POST'])]
    public function cancelReservation(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $reservation = $em->getRepository(ReservationChambre::class)->find($id);
        
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation non trouvée');
        }
        
        // Check if the reservation belongs to the current user
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas annuler cette réservation');
        }

        // Check CSRF token
        if (!$this->isCsrfTokenValid('cancel' . $id, $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('app_reservation');
        }
        
        // Only allow cancellation if the reservation is confirmed
        if ($reservation->getStatut() === 'confirmée') {
            $reservation->setStatut('annulée');
            $em->flush();
            $this->addFlash('success', 'Réservation annulée avec succès');
        } else {
            $this->addFlash('warning', 'Cette réservation ne peut pas être annulée');
        }
        
        return $this->redirectToRoute('app_reservation');
    }
}
