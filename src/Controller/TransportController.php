<?php

namespace App\Controller;

use App\Entity\TransportLocal;
use App\Entity\ReservationTransport;
use App\Service\AviationStackService;
use App\Service\ReservationTransportMailer;
use App\Service\StripeCheckoutService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class TransportController extends AbstractController
{
    #[Route('/transport', name: 'app_transport_list')]
    #[Route('/transports', name: 'app_transports')]
    public function list(EntityManagerInterface $em): Response
    {
        $transports = $em->getRepository(TransportLocal::class)->findAll();
        
        return $this->render('transport/list.html.twig', [
            'transports' => $transports,
        ]);
    }

    #[Route('/transport/{id}', name: 'app_transport_show')]
    public function show(int $id, EntityManagerInterface $em, AviationStackService $aviationStackService): Response
    {
        $transport = $em->getRepository(TransportLocal::class)->find($id);
        if (!$transport) {
            throw $this->createNotFoundException('Transport not found');
        }

        $matchingFlights = [];
        $aviationError = null;
        $isPlaneTransport = in_array(strtoupper($transport->getTypeTransport()), ['VOL', 'AVION', 'PLANE'], true);

        if ($isPlaneTransport) {
            try {
                $matchingFlights = $aviationStackService->searchFlightsByDestination(
                    $transport->getPaysDepart(),
                    $transport->getPaysArrivee()
                );
            } catch (\Throwable $e) {
                $aviationError = $e->getMessage();
            }
        }

        return $this->render('transport/show.html.twig', [
            'transport' => $transport,
            'matchingFlights' => $matchingFlights,
            'aviationError' => $aviationError,
            'isPlaneTransport' => $isPlaneTransport,
        ]);
    }

    #[Route('/transport/{id}/reserve', name: 'app_transport_reserve', methods: ['POST'])]
    public function reserve(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator,
        ReservationTransportMailer $reservationTransportMailer
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $transport = $em->getRepository(TransportLocal::class)->find($id);
        if (!$transport) {
            throw $this->createNotFoundException('Transport not found');
        }

        // Check if places are available
        if ($transport->getNbrPlaces() <= 0) {
            $this->addFlash('error', 'Pas de place disponible');
            return $this->redirectToRoute('app_transport_show', ['id' => $id]);
        }

        $nombrePlaces = (int) $request->request->get('nombrePlaces', 1);
        
        // Validate number of places
        if ($nombrePlaces < 1 || $nombrePlaces > $transport->getNbrPlaces()) {
            $this->addFlash('error', 'Nombre de places invalide');
            return $this->redirectToRoute('app_transport_show', ['id' => $id]);
        }

        // Create reservation
        $reservation = new ReservationTransport();
        $reservation->setUser($this->getUser());
        $reservation->setDateReservation(new \DateTime());
        $reservation->setStatut('EN_ATTENTE');
        
        // Calculate total price
        $prixTotal = (float) $transport->getPrix() * $nombrePlaces;
        $reservation->setPrixTotal((string) $prixTotal);
        
        // Add transport to reservation
        $reservation->addTransport($transport);

        // Validate reservation
        $errors = $validator->validate($reservation);
        if (count($errors) > 0) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error->getMessage());
            }
            return $this->redirectToRoute('app_transport_show', ['id' => $id]);
        }

        // Decrease available places
        $transport->setNbrPlaces($transport->getNbrPlaces() - $nombrePlaces);

        // Persist and flush
        $em->persist($reservation);
        $em->persist($transport);
        $em->flush();

        try {
            $reservationTransportMailer->sendReservationEmail($reservation, 'pending');
        } catch (\Throwable) {
            $this->addFlash('warning', 'La reservation a ete enregistree, mais l email de confirmation n a pas pu etre envoye.');
        }

        $this->addFlash('success', 'Réservation confirmée avec succès');
        return $this->redirectToRoute('app_transport_reservation_confirmation', [
            'id' => $reservation->getIdReservationTransport()
        ]);
    }

    #[Route('/transport/reservation/{id}/confirmation', name: 'app_transport_reservation_confirmation')]
    public function confirmationReservation(
        int $id,
        EntityManagerInterface $em
    ): Response {
        $reservation = $em->getRepository(ReservationTransport::class)->find($id);
        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        return $this->render('transport/reservation_confirmation.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/transport/{id}/checkout', name: 'app_transport_checkout', methods: ['POST'])]
    public function checkout(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator,
        StripeCheckoutService $stripeCheckoutService
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $transport = $em->getRepository(TransportLocal::class)->find($id);
        if (!$transport) {
            throw $this->createNotFoundException('Transport not found');
        }

        if ($transport->getNbrPlaces() <= 0) {
            $this->addFlash('error', 'Pas de place disponible');
            return $this->redirectToRoute('app_transport_show', ['id' => $id]);
        }

        $nombrePlaces = (int) $request->request->get('nombrePlaces', 1);
        if ($nombrePlaces < 1 || $nombrePlaces > $transport->getNbrPlaces()) {
            $this->addFlash('error', 'Nombre de places invalide');
            return $this->redirectToRoute('app_transport_show', ['id' => $id]);
        }

        $reservation = new ReservationTransport();
        $reservation->setUser($this->getUser());
        $reservation->setDateReservation(new \DateTime());
        $reservation->setStatut('EN_ATTENTE');
        $reservation->setPrixTotal((string) ((float) $transport->getPrix() * $nombrePlaces));
        $reservation->addTransport($transport);

        $errors = $validator->validate($reservation);
        if (count($errors) > 0) {
            foreach ($errors as $error) {
                $this->addFlash('error', $error->getMessage());
            }

            return $this->redirectToRoute('app_transport_show', ['id' => $id]);
        }

        try {
            $em->persist($reservation);
            $em->flush();

            $checkoutUrl = $stripeCheckoutService->createTransportCheckoutSession($reservation, $transport, $nombrePlaces);

            return $this->redirect($checkoutUrl);
        } catch (\Throwable $e) {
            if (isset($reservation) && $reservation->getIdReservationTransport() > 0) {
                $em->remove($reservation);
                $em->flush();
            }

            $this->addFlash('error', 'Paiement Stripe impossible: ' . $e->getMessage());

            return $this->redirectToRoute('app_transport_show', ['id' => $id]);
        }
    }

    #[Route('/transport/reservation/{id}/payment-success', name: 'app_transport_payment_success', methods: ['GET'])]
    public function paymentSuccess(
        int $id,
        Request $request,
        EntityManagerInterface $em,
        StripeCheckoutService $stripeCheckoutService,
        ReservationTransportMailer $reservationTransportMailer
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $reservation = $em->getRepository(ReservationTransport::class)->find($id);
        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }

        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You cannot access this payment confirmation');
        }

        $sessionId = trim((string) $request->query->get('session_id', ''));

        try {
            $session = $stripeCheckoutService->retrieveCheckoutSession($sessionId);
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Verification du paiement impossible: ' . $e->getMessage());
            return $this->redirectToRoute('app_transport_reservation_confirmation', ['id' => $id]);
        }

        $metadataReservationId = (int) ($session['metadata']['reservation_id'] ?? 0);
        $paymentStatus = (string) ($session['payment_status'] ?? '');

        if ($metadataReservationId !== $reservation->getIdReservationTransport() || $paymentStatus !== 'paid') {
            $this->addFlash('error', 'Le paiement Stripe n a pas ete valide.');
            return $this->redirectToRoute('app_transport_reservation_confirmation', ['id' => $id]);
        }

        if ($reservation->getStatut() !== 'CONFIRMEE') {
            $transport = $reservation->getTransports()->first();

            if ($transport instanceof TransportLocal) {
                $unitPrice = max((float) $transport->getPrix(), 0.01);
                $quantity = max(1, (int) round(((float) $reservation->getPrixTotal()) / $unitPrice));

                if ($transport->getNbrPlaces() < $quantity) {
                    $this->addFlash('error', 'Le paiement est reussi, mais le transport n a plus assez de places disponibles.');
                    return $this->redirectToRoute('app_transport_reservation_confirmation', ['id' => $id]);
                }

                $transport->setNbrPlaces($transport->getNbrPlaces() - $quantity);
                $em->persist($transport);
            }

            $reservation->setStatut('CONFIRMEE');
            $em->persist($reservation);
            $em->flush();

            try {
                $reservationTransportMailer->sendReservationEmail($reservation, 'confirmed');
            } catch (\Throwable) {
                $this->addFlash('warning', 'Le paiement est confirme, mais l email de confirmation n a pas pu etre envoye.');
            }
        }

        $this->addFlash('success', 'Paiement Stripe confirme. Votre reservation transport est maintenant confirmee.');

        return $this->redirectToRoute('app_transport_reservation_confirmation', ['id' => $id]);
    }
}
