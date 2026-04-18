<?php

namespace App\Controller;

use App\Entity\Hotel;
use App\Entity\HotelChambre;
use App\Entity\HotelReaction;
use App\Entity\ReservationChambre;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/hotels', name: 'app_hotels_')]
class HotelController extends AbstractController
{
    public function __construct(
        #[Autowire(env: 'string:MAPBOX_PUBLIC_TOKEN')]
        private readonly string $mapboxPublicToken = '',
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(EntityManagerInterface $em): Response
    {
        $hotels = $em->getRepository(Hotel::class)->findAll();
        
        return $this->render('hotels/list.html.twig', [
            'hotels' => $hotels,
            'favoriteHotelIds' => $this->getFavoriteHotelIds(),
            'hotelReactionMap' => $this->getHotelReactionMap($hotels, $em),
        ]);
    }

    #[Route('/{hotelId<\d+>}', name: 'show', methods: ['GET'])]
    public function show(
        int $hotelId,
        EntityManagerInterface $em
    ): Response {
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        
        if (!$hotel) {
            throw $this->createNotFoundException('Hôtel introuvable');
        }
        
        $chambres = $hotel->getChambres();
        $hotelCoordinates = $this->resolveHotelCoordinates($hotel);
        $nearbyTransportServices = $this->findNearbyTransportServices($hotelCoordinates);
        $mapboxStaticUrl = $this->buildHotelMapUrl($hotelCoordinates);
        
        return $this->render('hotels/show.html.twig', [
            'hotel' => $hotel,
            'chambres' => $chambres,
            'isFavorite' => in_array($hotel->getIdHotel(), $this->getFavoriteHotelIds(), true),
            'hotelReaction' => $this->getHotelReactionValue($hotel, $em),
            'mapboxToken' => $this->mapboxPublicToken,
            'hotelCoordinates' => $hotelCoordinates,
            'nearbyTransportServices' => $nearbyTransportServices,
            'mapboxStaticUrl' => $mapboxStaticUrl,
        ]);
    }

    #[Route('/favorites', name: 'favorites', methods: ['GET'])]
    public function favorites(EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var User $user */
        $user = $this->getUser();

        return $this->render('hotels/favorites.html.twig', [
            'hotels' => $user->getFavoriteHotels(),
            'favoriteHotelIds' => $this->getFavoriteHotelIds(),
            'hotelReactionMap' => $this->getHotelReactionMap($user->getFavoriteHotels()->toArray(), $em),
        ]);
    }

    #[Route('/{hotelId<\d+>}/favorite', name: 'toggle_favorite', methods: ['POST'])]
    public function toggleFavorite(
        int $hotelId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $hotel = $em->getRepository(Hotel::class)->find($hotelId);

        if (!$hotel) {
            throw $this->createNotFoundException('Hotel introuvable');
        }

        if (!$this->isCsrfTokenValid('hotel_favorite_' . $hotelId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        /** @var User $user */
        $user = $this->getUser();

        if ($user->getFavoriteHotels()->contains($hotel)) {
            $user->removeFavoriteHotel($hotel);
            $this->addFlash('success', 'Hotel removed from your favorites.');
        } else {
            $user->addFavoriteHotel($hotel);
            $this->addFlash('success', 'Hotel added to your favorites.');
        }

        $em->persist($user);
        $em->flush();

        $redirectTo = $request->request->get('redirect_to');
        if (is_string($redirectTo) && $redirectTo !== '') {
            return $this->redirect($redirectTo);
        }

        return $this->redirectToRoute('app_hotels_show', ['hotelId' => $hotelId]);
    }

    #[Route('/{hotelId<\d+>}/react', name: 'react', methods: ['POST'])]
    public function react(
        int $hotelId,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $hotel = $em->getRepository(Hotel::class)->find($hotelId);

        if (!$hotel) {
            throw $this->createNotFoundException('Hotel introuvable');
        }

        if (!$this->isCsrfTokenValid('hotel_react_' . $hotelId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token');
        }

        $reactionValue = (int) $request->request->get('reaction');
        if (!in_array($reactionValue, [1, -1], true)) {
            return $this->buildReactionResponse($request, $hotel, Response::HTTP_BAD_REQUEST);
        }

        /** @var User $user */
        $user = $this->getUser();
        $existingReaction = $em->getRepository(HotelReaction::class)->findOneBy([
            'hotel' => $hotel,
            'user' => $user,
        ]);

        if ($existingReaction) {
            if ($existingReaction->getReaction() === $reactionValue) {
                $em->remove($existingReaction);
            } else {
                $existingReaction->setReaction($reactionValue);
            }
        } else {
            $reaction = new HotelReaction();
            $reaction->setHotel($hotel);
            $reaction->setUser($user);
            $reaction->setReaction($reactionValue);
            $em->persist($reaction);
        }

        $em->flush();

        return $this->buildReactionResponse($request, $hotel);
    }

    #[Route('/{hotelId<\d+>}/chambres/{chambreId<\d+>}/reserve', name: 'reserve', methods: ['GET', 'POST'])]
    public function reserve(
        int $hotelId,
        int $chambreId,
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $hotel = $em->getRepository(Hotel::class)->find($hotelId);
        $chambre = $em->getRepository(HotelChambre::class)->find($chambreId);
        
        if (!$hotel || !$chambre) {
            throw $this->createNotFoundException('Hôtel ou chambre introuvable');
        }
        
        if ($chambre->getHotel()->getIdHotel() !== $hotelId) {
            throw $this->createNotFoundException('Chambre non trouvée dans cet hôtel');
        }
        
        $errors = [];
        
        if ($request->isMethod('POST')) {
            try {
                // Check CSRF token
                $csrfToken = $request->request->get('_token');
                if (!$this->isCsrfTokenValid('hotel_reserve_' . $hotelId . '_' . $chambreId, $csrfToken)) {
                    throw $this->createAccessDeniedException('Invalid CSRF token');
                }
                
                $dateCheckinStr = $request->request->get('date_checkin');
                $dateCheckoutStr = $request->request->get('date_checkout');
                
                $reservation = new ReservationChambre();
                $reservation->setUser($this->getUser());
                $reservation->setChambre($chambre);
                $reservation->setDateReservation(new \DateTime());
                
                // Try to set dates if provided
                $dateCheckinSet = false;
                $dateCheckoutSet = false;
                
                if (!empty($dateCheckinStr)) {
                    try {
                        $dateCheckin = new \DateTime($dateCheckinStr);
                        $reservation->setDateCheckin($dateCheckin);
                        $dateCheckinSet = true;
                    } catch (\Exception $e) {
                        $errors['date_checkin'] = 'Format de date invalide';
                    }
                } else {
                    $errors['date_checkin'] = 'La date d\'arrivée est requise';
                }
                
                if (!empty($dateCheckoutStr)) {
                    try {
                        $dateCheckout = new \DateTime($dateCheckoutStr);
                        $reservation->setDateCheckout($dateCheckout);
                        $dateCheckoutSet = true;
                    } catch (\Exception $e) {
                        $errors['date_checkout'] = 'Format de date invalide';
                    }
                } else {
                    $errors['date_checkout'] = 'La date de départ est requise';
                }
                
                // If both dates are set, proceed with validation and business logic
                if ($dateCheckinSet && $dateCheckoutSet && empty($errors)) {
                    // Additional business logic validation
                    $dateCheckin = $reservation->getDateCheckin();
                    $dateCheckout = $reservation->getDateCheckout();
                    
                    if ($dateCheckin >= $dateCheckout) {
                        $errors['dates'] = 'La date d\'arrivée doit être avant la date de départ';
                    } elseif ($dateCheckin < new \DateTime('today')) {
                        $errors['dates'] = 'La date d\'arrivée doit être dans le futur';
                    } else {
                        // Calculate nights and total price BEFORE validation
                        $nights = $dateCheckout->diff($dateCheckin)->days;
                        $pricePerNight = (float)$chambre->getPrixChambre();
                        $pricing = $this->calculateReservationPricing($nights, $pricePerNight);
                        
                        $reservation->setDiscount(number_format($pricing['discountPercentage'], 2, '.', ''));
                        $reservation->setPrixTotal(number_format($pricing['finalTotal'], 2, '.', ''));
                        $reservation->setStatut('confirmée');
                        
                        // Validate entity with Assert constraints (now that prix_total is set)
                        $validationErrors = $validator->validate($reservation);
                        if (count($validationErrors) > 0) {
                            foreach ($validationErrors as $error) {
                                $errors[$error->getPropertyPath()] = $error->getMessage();
                            }
                        } else {
                            // All validations passed, save the reservation
                            $em->persist($reservation);
                            $em->flush();
                            
                            $this->addFlash('success', 'Réservation créée avec succès! Votre numéro de réservation: #' . $reservation->getIdReservationChambre());
                            return $this->redirectToRoute('app_hotels_show', ['hotelId' => $hotelId]);
                        }
                    }
                }
                
            } catch (\Exception $e) {
                $errors['general'] = 'Erreur lors de la réservation: ' . $e->getMessage();
            }
        }
        
        return $this->render('hotels/reserve.html.twig', [
            'hotel' => $hotel,
            'chambre' => $chambre,
            'errors' => $errors,
        ]);
    }

    private function getFavoriteHotelIds(): array
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return [];
        }

        return $user->getFavoriteHotels()
            ->map(static fn (Hotel $hotel): int => $hotel->getIdHotel())
            ->toArray();
    }

    private function getHotelReactionMap(array $hotels, EntityManagerInterface $em): array
    {
        $user = $this->getUser();

        if (!$user instanceof User || $hotels === []) {
            return [];
        }

        $hotelIds = array_values(array_unique(array_map(
            static fn (Hotel $hotel): int => $hotel->getIdHotel(),
            $hotels
        )));

        $reactions = $em->getRepository(HotelReaction::class)->createQueryBuilder('hr')
            ->join('hr.hotel', 'h')
            ->where('hr.user = :user')
            ->andWhere('h.id_hotel IN (:hotelIds)')
            ->setParameter('user', $user)
            ->setParameter('hotelIds', $hotelIds)
            ->getQuery()
            ->getResult();

        $map = [];
        foreach ($reactions as $reaction) {
            $map[$reaction->getHotel()->getIdHotel()] = $reaction->getReaction();
        }

        return $map;
    }

    private function getHotelReactionValue(Hotel $hotel, EntityManagerInterface $em): ?int
    {
        $map = $this->getHotelReactionMap([$hotel], $em);

        return $map[$hotel->getIdHotel()] ?? null;
    }

    private function buildReactionResponse(Request $request, Hotel $hotel, int $status = Response::HTTP_OK): Response
    {
        if ($request->isXmlHttpRequest()) {
            return new JsonResponse([
                'likes' => $hotel->getLikeCount(),
                'dislikes' => $hotel->getDislikeCount(),
            ], $status);
        }

        $redirectTo = $request->request->get('redirect_to');
        if (is_string($redirectTo) && $redirectTo !== '') {
            return $this->redirect($redirectTo, $status === Response::HTTP_OK ? Response::HTTP_FOUND : Response::HTTP_SEE_OTHER);
        }

        return $this->redirectToRoute('app_hotels_show', ['hotelId' => $hotel->getIdHotel()]);
    }

    private function calculateReservationPricing(int $nights, float $pricePerNight): array
    {
        $baseTotal = $nights * $pricePerNight;
        $discountPercentage = $this->resolveDiscountPercentage($nights);
        $discountAmount = $baseTotal * ($discountPercentage / 100);
        $finalTotal = max(0, $baseTotal - $discountAmount);

        return [
            'baseTotal' => $baseTotal,
            'discountPercentage' => $discountPercentage,
            'discountAmount' => $discountAmount,
            'finalTotal' => $finalTotal,
        ];
    }

    private function resolveDiscountPercentage(int $nights): float
    {
        return match (true) {
            $nights >= 15 => 20.0,
            $nights >= 8 => 15.0,
            $nights >= 5 => 10.0,
            $nights >= 3 => 5.0,
            default => 0.0,
        };
    }

    /**
     * @return array{latitude: float, longitude: float, source: string}|null
     */
    private function resolveHotelCoordinates(Hotel $hotel): ?array
    {
        if ($hotel->getLatitude() !== null && $hotel->getLongitude() !== null) {
            return [
                'latitude' => $hotel->getLatitude(),
                'longitude' => $hotel->getLongitude(),
                'source' => 'saved',
            ];
        }

        if ($this->mapboxPublicToken === '') {
            return null;
        }

        $queries = array_filter([
            trim(implode(', ', array_filter([
                $hotel->getNom(),
                $hotel->getVille(),
                $hotel->getPays(),
            ]))),
            trim(implode(', ', array_filter([
                $hotel->getVille(),
                $hotel->getPays(),
            ]))),
        ]);

        foreach ($queries as $index => $query) {
            $coordinates = $this->geocodeLocationQuery($query);
            if ($coordinates === null) {
                continue;
            }

            return [
                'latitude' => $coordinates['latitude'],
                'longitude' => $coordinates['longitude'],
                'source' => $index === 0 ? 'name' : 'city',
            ];
        }

        return null;
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    private function geocodeLocationQuery(string $query): ?array
    {
        if ($query === '' || $this->mapboxPublicToken === '') {
            return null;
        }

        $geocodingUrl = sprintf(
            'https://api.mapbox.com/geocoding/v5/mapbox.places/%s.json?access_token=%s&limit=1&autocomplete=false',
            rawurlencode($query),
            rawurlencode($this->mapboxPublicToken),
        );

        $payload = $this->fetchJson($geocodingUrl);
        $feature = $payload['features'][0] ?? null;

        if (is_array($feature)) {
            $center = $feature['center'] ?? null;
            if (is_array($center) && isset($center[0], $center[1]) && is_numeric($center[0]) && is_numeric($center[1])) {
                return [
                    'latitude' => (float) $center[1],
                    'longitude' => (float) $center[0],
                ];
            }

            $geometry = $feature['geometry']['coordinates'] ?? null;
            if (is_array($geometry) && isset($geometry[0], $geometry[1]) && is_numeric($geometry[0]) && is_numeric($geometry[1])) {
                return [
                    'latitude' => (float) $geometry[1],
                    'longitude' => (float) $geometry[0],
                ];
            }
        }

        $searchBoxUrl = sprintf(
            'https://api.mapbox.com/search/searchbox/v1/forward?q=%s&access_token=%s&language=en&limit=1&types=address,poi,place',
            rawurlencode($query),
            rawurlencode($this->mapboxPublicToken),
        );

        $searchPayload = $this->fetchJson($searchBoxUrl);
        $searchFeature = $searchPayload['features'][0] ?? null;
        $properties = is_array($searchFeature) ? ($searchFeature['properties'] ?? null) : null;
        $coordinates = is_array($properties) ? ($properties['coordinates'] ?? null) : null;

        if (!is_array($coordinates)) {
            return null;
        }

        $latitude = $coordinates['latitude'] ?? null;
        $longitude = $coordinates['longitude'] ?? null;

        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            return null;
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }

    /**
     * @param array{latitude: float, longitude: float, source: string}|null $hotelCoordinates
     */
    private function findNearbyTransportServices(?array $hotelCoordinates, float $radiusKm = 5.0, int $limitPerSearch = 5): array
    {
        if ($hotelCoordinates === null || $this->mapboxPublicToken === '') {
            return [];
        }

        $latitude = $hotelCoordinates['latitude'];
        $longitude = $hotelCoordinates['longitude'];
        $bbox = $this->buildBoundingBox($latitude, $longitude, $radiusKm);
        $searches = [
            'transport' => 'Transport',
            'bus station' => 'Bus station',
            'train station' => 'Train station',
            'taxi' => 'Taxi',
            'airport' => 'Airport',
            'ferry terminal' => 'Ferry terminal',
            'car rental' => 'Car rental',
            'metro station' => 'Metro station',
            'tram stop' => 'Tram stop',
        ];

        $services = [];

        foreach ($searches as $query => $categoryLabel) {
            $url = sprintf(
                'https://api.mapbox.com/search/searchbox/v1/forward?q=%s&access_token=%s&language=en&limit=%d&proximity=%s,%s&bbox=%s&types=poi',
                rawurlencode($query),
                rawurlencode($this->mapboxPublicToken),
                $limitPerSearch,
                rawurlencode((string) $longitude),
                rawurlencode((string) $latitude),
                rawurlencode($bbox),
            );

            $payload = $this->fetchJson($url);
            if (!is_array($payload) || !isset($payload['features']) || !is_array($payload['features'])) {
                continue;
            }

            foreach ($payload['features'] as $feature) {
                if (!is_array($feature)) {
                    continue;
                }

                $properties = $feature['properties'] ?? null;
                $coordinates = $properties['coordinates'] ?? null;

                if (!is_array($properties) || !is_array($coordinates)) {
                    continue;
                }

                $serviceLatitude = $coordinates['latitude'] ?? null;
                $serviceLongitude = $coordinates['longitude'] ?? null;
                $name = trim((string) ($properties['name'] ?? ''));

                if (!is_numeric($serviceLatitude) || !is_numeric($serviceLongitude) || $name === '') {
                    continue;
                }

                $distanceKm = $this->calculateDistanceKm(
                    $latitude,
                    $longitude,
                    (float) $serviceLatitude,
                    (float) $serviceLongitude,
                );

                if ($distanceKm > $radiusKm) {
                    continue;
                }

                $mapboxId = (string) ($properties['mapbox_id'] ?? '');
                $serviceKey = $mapboxId !== ''
                    ? $mapboxId
                    : sprintf('%s:%0.6f:%0.6f', strtolower($name), $serviceLatitude, $serviceLongitude);

                if (isset($services[$serviceKey]) && $services[$serviceKey]['distanceKm'] <= round($distanceKm, 1)) {
                    continue;
                }

                $fullAddress = trim((string) ($properties['full_address'] ?? $properties['place_formatted'] ?? ''));
                $poiCategories = $properties['poi_category'] ?? [];
                $maki = trim((string) ($properties['maki'] ?? 'marker'));

                $services[$serviceKey] = [
                    'name' => $name,
                    'category' => $categoryLabel,
                    'categories' => is_array($poiCategories) ? array_values(array_filter(array_map('strval', $poiCategories))) : [],
                    'fullAddress' => $fullAddress,
                    'distanceKm' => round($distanceKm, 1),
                    'latitude' => (float) $serviceLatitude,
                    'longitude' => (float) $serviceLongitude,
                    'maki' => $maki,
                ];
            }
        }

        $services = array_values($services);

        usort(
            $services,
            static fn (array $left, array $right): int => [$left['distanceKm'], $left['name']] <=> [$right['distanceKm'], $right['name']]
        );

        return array_slice($services, 0, 5);
    }

    private function fetchJson(string $url): ?array
    {
        if (function_exists('curl_init')) {
            $handle = curl_init($url);
            if ($handle === false) {
                return null;
            }

            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_FAILONERROR => false,
                CURLOPT_USERAGENT => 'CarthageVoyage/1.0',
            ]);

            $response = curl_exec($handle);
            $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            curl_close($handle);

            if (!is_string($response) || $statusCode < 200 || $statusCode >= 300) {
                return null;
            }

            $decoded = json_decode($response, true);

            return is_array($decoded) ? $decoded : null;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 5,
                'ignore_errors' => true,
                'header' => "User-Agent: CarthageVoyage/1.0\r\n",
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if (!is_string($response)) {
            return null;
        }

        $decoded = json_decode($response, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function buildBoundingBox(float $latitude, float $longitude, float $radiusKm): string
    {
        $latDelta = $radiusKm / 111.0;
        $lonDelta = $radiusKm / max(1.0, 111.320 * cos(deg2rad($latitude)));

        return implode(',', [
            $longitude - $lonDelta,
            $latitude - $latDelta,
            $longitude + $lonDelta,
            $latitude + $latDelta,
        ]);
    }

    private function calculateDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLon = deg2rad($lon2 - $lon1);
        $lat1 = deg2rad($lat1);
        $lat2 = deg2rad($lat2);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLon / 2) ** 2;

        return 2 * $earthRadiusKm * asin(min(1, sqrt($a)));
    }

    /**
     * @param array{latitude: float, longitude: float, source: string}|null $hotelCoordinates
     */
    private function buildHotelMapUrl(?array $hotelCoordinates): ?string
    {
        if ($hotelCoordinates === null || $this->mapboxPublicToken === '') {
            return null;
        }

        $markers = [
            sprintf('pin-l-h+0f4c81(%F,%F)', $hotelCoordinates['longitude'], $hotelCoordinates['latitude']),
        ];

        $overlay = implode(',', $markers);

        return sprintf(
            'https://api.mapbox.com/styles/v1/mapbox/streets-v12/static/%s/%F,%F,13,0/900x420?access_token=%s',
            $overlay,
            $hotelCoordinates['longitude'],
            $hotelCoordinates['latitude'],
            $this->mapboxPublicToken,
        );
    }
}
