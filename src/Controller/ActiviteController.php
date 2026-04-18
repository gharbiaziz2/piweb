<?php

namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Activite;
use App\Entity\Notification;
use App\Entity\ReservationActivite;
use App\Entity\Voyage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ActiviteController extends AbstractController
{
    public function __construct(
        #[Autowire(env: 'string:MAPBOX_PUBLIC_TOKEN')]
        private readonly string $mapboxPublicToken = '',
    ) {
    }

    #[Route('/activites', name: 'app_activites')]
    #[Route('/activite', name: 'app_activite')]
    public function list(EntityManagerInterface $em): Response
    {
        $activites = $em->getRepository(Activite::class)->findAll();
        return $this->render('front/activites.html.twig', [
            'activites' => $activites,
        ]);
    }

    #[Route('/activites/{id}', name: 'app_activite_show')]
    public function show(int $id, EntityManagerInterface $em): Response
    {
        $activite = $em->getRepository(Activite::class)->find($id);
        if (!$activite) {
            throw $this->createNotFoundException('Activity not found');
        }

        return $this->render('front/activite_detail.html.twig', [
            'activite' => $activite,
            'mapboxToken' => $this->mapboxPublicToken,
            'mapboxStaticUrl' => $this->buildActivityMapUrl($activite),
            'activityWeather' => $this->fetchActivityWeather($activite),
        ]);
    }

    #[Route('/activites/{id}/nearby-from-location', name: 'app_activite_nearby_from_location', methods: ['GET'])]
    public function nearbyFromLocation(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $activite = $em->getRepository(Activite::class)->find($id);
        if (!$activite instanceof Activite) {
            return new JsonResponse(['message' => 'Activity not found.'], Response::HTTP_NOT_FOUND);
        }

        $latitude = $request->query->get('latitude');
        $longitude = $request->query->get('longitude');

        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            return new JsonResponse(['message' => 'Latitude and longitude are required.'], Response::HTTP_BAD_REQUEST);
        }

        $nearbyActivities = $this->findNearbyActivitiesFromPoint(
            (float) $latitude,
            (float) $longitude,
            $em,
            $id,
            100.0,
            5,
        );

        return new JsonResponse([
            'activities' => $nearbyActivities,
        ]);
    }

    #[Route('/activites/{id}/reserve', name: 'app_activite_reserve', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function reserve(int $id, Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        $user = $this->getUser();
        $activite = $em->getRepository(Activite::class)->find($id);
        
        if (!$activite) {
            throw $this->createNotFoundException('Activity not found');
        }

        $voyageId = $request->request->get('voyage_id');
        
        if (!$voyageId) {
            $this->addFlash('error', 'Please select a voyage');
            return $this->redirectToRoute('app_activite_show', ['id' => $id]);
        }
        
        $voyage = $em->getRepository(Voyage::class)->find($voyageId);
        
        if (!$voyage) {
            $this->addFlash('error', 'Please select a valid voyage');
            return $this->redirectToRoute('app_activite_show', ['id' => $id]);
        }

        try {
            $reservation = new ReservationActivite();
            $reservation->setUser($user);
            $reservation->setActivite($activite);
            $reservation->setVoyage($voyage);
            $reservation->setDateReservation(new \DateTime());
            $reservation->setMontantTotal($activite->getPrix());
            $reservation->setStatut('EN_ATTENTE');

            // Validate the reservation entity
            $errors = $validator->validate($reservation);
            
            if (count($errors) > 0) {
                $errorMessages = [];
                foreach ($errors as $error) {
                    $propertyPath = $error->getPropertyPath();
                    $message = $error->getMessage();
                    $errorMessages[$propertyPath] = $message;
                    $this->addFlash('error', ucfirst($propertyPath) . ': ' . $message);
                }
                return $this->redirectToRoute('app_activite_show', ['id' => $id]);
            }

            $em->persist($reservation);

            $notification = new Notification();
            $notification
                ->setUser($user)
                ->setMessage(sprintf('Your reservation for the activity "%s" has been created successfully.', $activite->getNom()))
                ->setDateCreation(new \DateTime())
                ->setLu(false);

            $em->persist($notification);
            $em->flush();

            $this->addFlash('success', 'Activity reserved successfully!');
            return $this->redirectToRoute('app_activite_show', ['id' => $id]);
        } catch (\Exception $e) {
            $this->addFlash('error', 'Error reserving activity: ' . $e->getMessage());
            return $this->redirectToRoute('app_activite_show', ['id' => $id]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function findNearbyActivitiesFromPoint(
        float $latitude,
        float $longitude,
        EntityManagerInterface $em,
        ?int $excludeActivityId = null,
        float $radiusKm = 100.0,
        int $limit = 5,
    ): array {
        $activities = $em->getRepository(Activite::class)->findAll();
        $nearbyActivities = [];

        foreach ($activities as $activity) {
            if (!$activity instanceof Activite) {
                continue;
            }

            if ($excludeActivityId !== null && $activity->getIdActivite() === $excludeActivityId) {
                continue;
            }

            if ($activity->getLatitude() === null || $activity->getLongitude() === null) {
                continue;
            }

            $distanceKm = $this->calculateDistanceKm(
                $latitude,
                $longitude,
                $activity->getLatitude(),
                $activity->getLongitude(),
            );

            if ($distanceKm > $radiusKm) {
                continue;
            }

            $nearbyActivities[] = [
                'id' => $activity->getIdActivite(),
                'name' => $activity->getNom(),
                'description' => $activity->getDescription(),
                'price' => $activity->getPrix(),
                'duration' => $activity->getDuree(),
                'photo' => $activity->getPhoto(),
                'latitude' => $activity->getLatitude(),
                'longitude' => $activity->getLongitude(),
                'distanceKm' => round($distanceKm, 1),
                'url' => $this->generateUrl('app_activite_show', ['id' => $activity->getIdActivite()]),
            ];
        }

        usort(
            $nearbyActivities,
            static fn (array $left, array $right): int => [$left['distanceKm'], $left['name']] <=> [$right['distanceKm'], $right['name']]
        );

        return array_slice($nearbyActivities, 0, $limit);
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
     * @return array<string, mixed>|null
     */
    private function fetchActivityWeather(Activite $activite): ?array
    {
        if ($activite->getLatitude() === null || $activite->getLongitude() === null || $activite->getDateActivite() === null) {
            return null;
        }

        $activityDate = $activite->getDateActivite()->format('Y-m-d');
        $today = new \DateTimeImmutable('today');
        $targetDate = \DateTimeImmutable::createFromFormat('Y-m-d', $activityDate) ?: null;

        if (!$targetDate instanceof \DateTimeImmutable) {
            return null;
        }

        $endpoint = $targetDate < $today
            ? 'https://archive-api.open-meteo.com/v1/archive'
            : 'https://api.open-meteo.com/v1/forecast';

        if ($targetDate > $today->modify('+16 days')) {
            return [
                'date' => $activityDate,
                'message' => 'Weather forecast is not available yet for this activity date.',
            ];
        }

        $url = sprintf(
            '%s?latitude=%s&longitude=%s&start_date=%s&end_date=%s&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum&timezone=auto',
            $endpoint,
            rawurlencode((string) $activite->getLatitude()),
            rawurlencode((string) $activite->getLongitude()),
            rawurlencode($activityDate),
            rawurlencode($activityDate),
        );

        $payload = $this->fetchJson($url);
        $daily = $payload['daily'] ?? null;

        if (!is_array($daily)) {
            return null;
        }

        $weatherCode = $daily['weather_code'][0] ?? null;
        $tempMax = $daily['temperature_2m_max'][0] ?? null;
        $tempMin = $daily['temperature_2m_min'][0] ?? null;
        $precipitation = $daily['precipitation_sum'][0] ?? null;

        return [
            'date' => $activityDate,
            'label' => $this->describeWeatherCode(is_numeric($weatherCode) ? (int) $weatherCode : null),
            'weatherCode' => is_numeric($weatherCode) ? (int) $weatherCode : null,
            'tempMax' => is_numeric($tempMax) ? round((float) $tempMax, 1) : null,
            'tempMin' => is_numeric($tempMin) ? round((float) $tempMin, 1) : null,
            'precipitation' => is_numeric($precipitation) ? round((float) $precipitation, 1) : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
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

    private function describeWeatherCode(?int $code): string
    {
        return match ($code) {
            0 => 'Clear sky',
            1, 2, 3 => 'Partly cloudy',
            45, 48 => 'Fog',
            51, 53, 55 => 'Drizzle',
            56, 57 => 'Freezing drizzle',
            61, 63, 65 => 'Rain',
            66, 67 => 'Freezing rain',
            71, 73, 75 => 'Snow',
            77 => 'Snow grains',
            80, 81, 82 => 'Rain showers',
            85, 86 => 'Snow showers',
            95 => 'Thunderstorm',
            96, 99 => 'Thunderstorm with hail',
            default => 'Weather data available',
        };
    }

    private function buildActivityMapUrl(Activite $activite): ?string
    {
        if ($activite->getLatitude() === null || $activite->getLongitude() === null || $this->mapboxPublicToken === '') {
            return null;
        }

        $marker = sprintf('pin-l-a+0f4c81(%F,%F)', $activite->getLongitude(), $activite->getLatitude());

        return sprintf(
            'https://api.mapbox.com/styles/v1/mapbox/streets-v12/static/%s/%F,%F,13,0/900x420?access_token=%s',
            $marker,
            $activite->getLongitude(),
            $activite->getLatitude(),
            $this->mapboxPublicToken,
        );
    }
}
