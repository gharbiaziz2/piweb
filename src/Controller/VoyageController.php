<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\ReservationTransport;
use App\Entity\TransportLocal;
use App\Entity\Voyage;
use App\Entity\ReservationVoyage;
use App\Entity\ProgrammeVoyage;
use App\Entity\User;
use App\Entity\VoyageSuggestion;
use App\Service\CurrencyConverterService;
use App\Service\VoyageDiscountService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/voyage')]
class VoyageController extends AbstractController
{
    /**
     * List all voyages
     */
    #[Route('', name: 'app_voyage', methods: ['GET'])]
    #[Route('/liste', name: 'app_voyages', methods: ['GET'])]
    public function list(EntityManagerInterface $em, VoyageDiscountService $voyageDiscountService): Response
    {
        $voyageDiscountService->ensureAdminNotifications($em);

        $voyages = $em->getRepository(Voyage::class)->findBy(
            [],
            ['date_depart' => 'ASC']
        );

        $voyagePricing = [];
        foreach ($voyages as $voyage) {
            $voyagePricing[$voyage->getIdVoyage()] = $voyageDiscountService->getPricingDetails($voyage);
        }
        
        return $this->render('voyage/list.html.twig', [
            'voyages' => $voyages,
            'voyagePricing' => $voyagePricing,
        ]);
    }

    #[Route('/suggest', name: 'app_voyage_suggest', methods: ['POST'])]
    public function suggest(Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('voyage_suggestion', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'La demande n a pas pu etre envoyee.');
            return $this->redirectToRoute('app_voyages');
        }

        $fullName = trim((string) $request->request->get('full_name', ''));
        $email = trim((string) $request->request->get('email', ''));
        $destination = trim((string) $request->request->get('destination', ''));
        $departureCity = trim((string) $request->request->get('departure_city', ''));
        $desiredDateInput = trim((string) $request->request->get('desired_date', ''));
        $budgetInput = trim((string) $request->request->get('budget', ''));
        $message = trim((string) $request->request->get('message', ''));

        if ($fullName === '' || $email === '' || $destination === '' || $message === '') {
            $this->addFlash('error', 'Veuillez remplir le nom, l email, la destination et le message.');
            return $this->redirectToRoute('app_voyages');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->addFlash('error', 'Veuillez saisir une adresse email valide.');
            return $this->redirectToRoute('app_voyages');
        }

        $desiredDate = null;
        if ($desiredDateInput !== '') {
            $desiredDate = \DateTime::createFromFormat('Y-m-d', $desiredDateInput) ?: null;
            if ($desiredDate === null) {
                $this->addFlash('error', 'La date souhaitee est invalide.');
                return $this->redirectToRoute('app_voyages');
            }
        }

        $budget = null;
        if ($budgetInput !== '') {
            if (!is_numeric($budgetInput) || (float) $budgetInput < 0) {
                $this->addFlash('error', 'Le budget doit etre un nombre valide.');
                return $this->redirectToRoute('app_voyages');
            }

            $budget = number_format((float) $budgetInput, 2, '.', '');
        }

        $suggestion = new VoyageSuggestion();
        $currentUser = $this->getUser();
        if ($currentUser instanceof User) {
            $suggestion->setUser($currentUser);
        }

        $suggestion
            ->setFullName($fullName)
            ->setEmail($email)
            ->setDestination($destination)
            ->setDepartureCity($departureCity !== '' ? $departureCity : null)
            ->setDesiredDate($desiredDate)
            ->setBudget($budget)
            ->setMessage($message)
            ->setStatus('NEW')
            ->setCreatedAt(new \DateTime());

        $em->persist($suggestion);

        $admins = $em->getRepository(User::class)->findBy(['role' => 'ADMIN']);
        foreach ($admins as $admin) {
            $notification = new Notification();
            $notification
                ->setUser($admin)
                ->setMessage(sprintf('Nouvelle suggestion de voyage de %s pour %s.', $fullName, $destination))
                ->setDateCreation(new \DateTime())
                ->setLu(false);

            $em->persist($notification);
        }

        $em->flush();

        $this->addFlash('success', 'Votre suggestion de voyage a bien ete envoyee.');

        return $this->redirectToRoute('app_voyages');
    }

    #[Route('/my-suggestions', name: 'app_voyage_my_suggestions', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function mySuggestions(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        $suggestions = $em->getRepository(VoyageSuggestion::class)->findBy(
            ['user' => $user],
            ['created_at' => 'DESC']
        );

        return $this->render('voyage/my_suggestions.html.twig', [
            'suggestions' => $suggestions,
        ]);
    }

    /**
     * View a single voyage with details
     */
    #[Route('/{voyageId<\d+>}', name: 'app_voyage_show', methods: ['GET'])]
    public function show(int $voyageId, EntityManagerInterface $em, VoyageDiscountService $voyageDiscountService): Response
    {
        $voyageDiscountService->ensureAdminNotifications($em);

        $voyage = $em->getRepository(Voyage::class)->find($voyageId);
        
        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        $reservations = $em->getRepository(ReservationVoyage::class)->findBy(
            ['voyage' => $voyage],
            ['date_reservation' => 'DESC']
        );

        // Fetch programmes for this voyage sorted by day
        $programmes = $em->getRepository(ProgrammeVoyage::class)->findBy(
            ['voyage' => $voyage],
            ['jour' => 'ASC']
        );

        // Check if current user already has a reservation for this voyage
        $alreadyBooked = false;
        if ($this->getUser()) {
            $existingReservation = $em->getRepository(ReservationVoyage::class)->findOneBy([
                'voyage' => $voyage,
                'user' => $this->getUser(),
            ]);
            $alreadyBooked = $existingReservation !== null;
        }

        $availableTransports = $this->findMatchingTransports($voyage, $em);

        return $this->render('voyage/show.html.twig', [
            'voyage' => $voyage,
            'voyagePricing' => $voyageDiscountService->getPricingDetails($voyage),
            'availableTransports' => $availableTransports,
            'reservations' => $reservations,
            'totalReservations' => count($reservations),
            'alreadyBooked' => $alreadyBooked,
            'programmes' => $programmes,
            'supportedCurrencies' => ['EUR', 'USD', 'GBP', 'AED', 'CAD', 'JPY'],
        ]);
    }

    #[Route('/{voyageId<\d+>}/convert-price', name: 'app_voyage_convert_price', methods: ['GET'])]
    public function convertPrice(
        int $voyageId,
        Request $request,
        EntityManagerInterface $em,
        CurrencyConverterService $currencyConverterService,
        VoyageDiscountService $voyageDiscountService
    ): JsonResponse {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);

        if (!$voyage) {
            return $this->json(['message' => 'Voyage not found'], Response::HTTP_NOT_FOUND);
        }

        $currency = strtoupper(trim((string) $request->query->get('currency', '')));
        if ($currency === '') {
            return $this->json(['message' => 'Currency is required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $pricing = $voyageDiscountService->getPricingDetails($voyage);
            $result = $currencyConverterService->convert((float) $pricing['discountedPrice'], $currency);
        } catch (\Throwable $e) {
            return $this->json([
                'message' => $e->getMessage(),
            ], Response::HTTP_BAD_GATEWAY);
        }

        return $this->json($result);
    }

    /**
     * Book a voyage (create reservation)
     */
    #[Route('/{voyageId<\d+>}/book', name: 'app_voyage_book', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function book(
        int $voyageId,
        Request $request,
        EntityManagerInterface $em,
        VoyageDiscountService $voyageDiscountService
    ): Response {
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);
        
        if (!$voyage) {
            throw $this->createNotFoundException('Voyage not found');
        }

        // Check if user already has a reservation for this voyage
        $existingReservation = $em->getRepository(ReservationVoyage::class)->findOneBy([
            'voyage' => $voyage,
            'user' => $this->getUser(),
        ]);

        if ($existingReservation) {
            $this->addFlash('danger', 'Ce voyage a déjà été réservé. Vous ne pouvez pas réserver le même voyage deux fois.');
            return $this->redirectToRoute('app_voyage_show', ['voyageId' => $voyageId]);
        }

        // Check if places are available
        if ($voyage->getPlacesDisponibles() <= 0) {
            $this->addFlash('error', 'No more places available for this voyage');
            return $this->redirectToRoute('app_voyage_show', ['voyageId' => $voyageId]);
        }

        $availableTransports = $this->findMatchingTransports($voyage, $em);

        if ($request->isMethod('POST')) {
            $pricing = $voyageDiscountService->getPricingDetails($voyage);
            $selectedTransportId = (int) $request->request->get('transport_id', 0);
            $selectedTransport = null;

            if ($selectedTransportId > 0) {
                foreach ($availableTransports as $transport) {
                    if ($transport->getIdTransport() === $selectedTransportId) {
                        $selectedTransport = $transport;
                        break;
                    }
                }

                if (!$selectedTransport instanceof TransportLocal) {
                    $this->addFlash('error', 'Le transport selectionne ne correspond pas a ce voyage.');
                    return $this->redirectToRoute('app_voyage_book', ['voyageId' => $voyageId]);
                }

                if ($selectedTransport->getNbrPlaces() <= 0) {
                    $this->addFlash('error', 'Le transport selectionne n a plus de places disponibles.');
                    return $this->redirectToRoute('app_voyage_book', ['voyageId' => $voyageId]);
                }
            }

            // Create new reservation
            $reservation = new ReservationVoyage();
            $reservation->setUser($this->getUser());
            $reservation->setVoyage($voyage);
            $reservation->setDateReservation(new \DateTime());
            $reservation->setMontantTotal((string) $pricing['discountedPrice']);
            $reservation->setStatut('EN_ATTENTE');

            if ($selectedTransport instanceof TransportLocal) {
                $existingTransportReservation = $em->getRepository(ReservationTransport::class)
                    ->createQueryBuilder('r')
                    ->join('r.transports', 't')
                    ->where('r.user = :user')
                    ->andWhere('t.id_transport = :transportId')
                    ->setParameter('user', $this->getUser())
                    ->setParameter('transportId', $selectedTransport->getIdTransport())
                    ->setMaxResults(1)
                    ->getQuery()
                    ->getOneOrNullResult();

                if (!$existingTransportReservation instanceof ReservationTransport) {
                    $transportReservation = new ReservationTransport();
                    $transportReservation->setUser($this->getUser());
                    $transportReservation->setDateReservation(new \DateTime());
                    $transportReservation->setStatut('EN_ATTENTE');
                    $transportReservation->setPrixTotal($selectedTransport->getPrix());
                    $transportReservation->addTransport($selectedTransport);

                    $selectedTransport->setNbrPlaces($selectedTransport->getNbrPlaces() - 1);

                    $em->persist($transportReservation);
                    $em->persist($selectedTransport);
                }
            }

            // Decrease available places
            $voyage->setPlacesDisponibles($voyage->getPlacesDisponibles() - 1);

            $em->persist($reservation);
            $em->persist($voyage);
            $em->flush();

            $this->addFlash('success', 'Reservation created successfully!');
            return $this->redirectToRoute('app_reservation_list');
        }

        return $this->render('voyage/book.html.twig', [
            'voyage' => $voyage,
            'voyagePricing' => $voyageDiscountService->getPricingDetails($voyage),
            'availableTransports' => $availableTransports,
        ]);
    }



    /**
     * My reservations
     */
    #[Route('/my-reservations', name: 'app_my_reservations', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function myReservations(EntityManagerInterface $em): Response
    {
        $reservations = $em->getRepository(ReservationVoyage::class)->findBy(
            ['user' => $this->getUser()],
            ['date_reservation' => 'DESC']
        );

        return $this->render('voyage/my_reservations.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    /**
     * Search voyages
     */
    #[Route('/search', name: 'app_voyage_search', methods: ['GET'])]
    public function search(Request $request, EntityManagerInterface $em): Response
    {
        $keyword = $request->query->get('q', '');
        $voyages = [];

        if (strlen($keyword) >= 2) {
            $voyages = $em->getRepository(Voyage::class)->createQueryBuilder('v')
                ->where('v.type_voyage LIKE :keyword')
                ->orWhere('v.statut LIKE :keyword')
                ->setParameter('keyword', '%' . $keyword . '%')
                ->orderBy('v.date_depart', 'ASC')
                ->getQuery()
                ->getResult();
        }

        return $this->render('voyage/search.html.twig', [
            'voyages' => $voyages,
            'keyword' => $keyword,
        ]);
    }

    /**
     * Filter voyages by date range
     */
    #[Route('/filter', name: 'app_voyage_filter', methods: ['GET'])]
    public function filter(Request $request, EntityManagerInterface $em): Response
    {
        $dateFrom = $request->query->get('from');
        $dateTo = $request->query->get('to');
        $voyages = [];

        $qb = $em->getRepository(Voyage::class)->createQueryBuilder('v');

        if ($dateFrom) {
            $qb->andWhere('v.date_depart >= :dateFrom')
                ->setParameter('dateFrom', new \DateTime($dateFrom));
        }

        if ($dateTo) {
            $qb->andWhere('v.date_retour <= :dateTo')
                ->setParameter('dateTo', new \DateTime($dateTo));
        }

        $voyages = $qb->orderBy('v.date_depart', 'ASC')->getQuery()->getResult();

        return $this->render('voyage/filter.html.twig', [
            'voyages' => $voyages,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    /**
     * @return TransportLocal[]
     */
    private function findMatchingTransports(Voyage $voyage, EntityManagerInterface $em): array
    {
        $transports = $em->getRepository(TransportLocal::class)->findBy([], ['date_depart' => 'ASC']);
        $routes = [];

        foreach ($voyage->getDestinations() as $destination) {
            $routes[$this->normalizeRouteValue($destination->getPaysDepart()) . '|' . $this->normalizeRouteValue($destination->getPaysArrivee())] = true;
        }

        $matching = [];

        foreach ($transports as $transport) {
            if ($transport->getNbrPlaces() <= 0) {
                continue;
            }

            if ($transport->getVoyage() && $transport->getVoyage()->getIdVoyage() === $voyage->getIdVoyage()) {
                $matching[$transport->getIdTransport()] = $transport;
                continue;
            }

            $routeKey = $this->normalizeRouteValue($transport->getPaysDepart()) . '|' . $this->normalizeRouteValue($transport->getPaysArrivee());
            if (isset($routes[$routeKey])) {
                $matching[$transport->getIdTransport()] = $transport;
            }
        }

        return array_values($matching);
    }

    private function normalizeRouteValue(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
