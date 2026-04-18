<?php

namespace App\Controller;

use App\Entity\Voyage;
use App\Entity\Destination;
use App\Entity\Activite;
use App\Service\GeminiVisionService;
use App\Service\VoyageChatAssistantService;
use App\Service\VoyageDiscountService;
use App\Service\VoyageSearchAnalyzer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/voyage/smart-search')]
class VoyageSearchController extends AbstractController
{
    private VoyageSearchAnalyzer $analyzer;
    private GeminiVisionService $geminiVision;
    private VoyageChatAssistantService $voyageChatAssistant;
    private VoyageDiscountService $voyageDiscountService;

    public function __construct(
        VoyageSearchAnalyzer $analyzer,
        GeminiVisionService $geminiVision,
        VoyageChatAssistantService $voyageChatAssistant,
        VoyageDiscountService $voyageDiscountService
    ) {
        $this->analyzer = $analyzer;
        $this->geminiVision = $geminiVision;
        $this->voyageChatAssistant = $voyageChatAssistant;
        $this->voyageDiscountService = $voyageDiscountService;
    }

    /**
     * Display smart search interface with camera drawing
     */
    #[Route('', name: 'app_voyage_smart_search', methods: ['GET'])]
    public function smartSearch(Request $request, EntityManagerInterface $em): Response
    {
        // Fetch all destinations and activities for reference
        $destinations = $em->getRepository(Destination::class)->findAll();
        $activites = $em->getRepository(Activite::class)->findAll();
        $activeTab = $request->query->get('tab', 'drawing');

        if (!in_array($activeTab, ['drawing', 'camera', 'ai-image', 'filters'], true)) {
            $activeTab = 'drawing';
        }

        return $this->render('voyage/smart_search.html.twig', [
            'destinations' => $destinations,
            'activites' => $activites,
            'activeTab' => $activeTab,
        ]);
    }

    /**
     * API endpoint for drawing-based search
     * Analyzes canvas drawing and returns matching voyages
     */
    #[Route('/api/drawing-search', name: 'api_voyage_drawing_search', methods: ['GET', 'POST'])]
    public function drawingSearch(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if ($request->isMethod('GET')) {
            return $this->handleInvalidApiMethod(
                $request,
                'Drawing search API only accepts POST requests with drawing data'
            );
        }

        $data = json_decode($request->getContent(), true);
        
        if (!isset($data['drawingData']) || !isset($data['filters'])) {
            return new JsonResponse(['error' => 'Missing drawing data or filters'], 400);
        }

        $drawingData = $data['drawingData'];
        $filters = $data['filters'];

        // Analyze drawing characteristics using the analyzer service
        $characteristics = $this->analyzer->analyzeDrawing($drawingData);

        // Build query based on drawing analysis and filters
        $voyages = $this->searchVoyagesByCharacteristics($em, $characteristics, $filters);

        return new JsonResponse([
            'success' => true,
            'count' => count($voyages),
            'characteristics' => $characteristics,
            'results' => array_map(function(Voyage $voyage) {
                return $this->voyageToArray($voyage);
            }, $voyages),
        ]);
    }

    /**
     * API endpoint for image-based recognition search
     * Uses base64 image data for landmark/feature detection
     */
    #[Route('/api/image-search', name: 'api_voyage_image_search', methods: ['GET', 'POST'])]
    public function imageSearch(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if ($request->isMethod('GET')) {
            return $this->handleInvalidApiMethod(
                $request,
                'Image search API only accepts POST requests with image data and detections'
            );
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['imageData']) || !isset($data['detections'])) {
            return new JsonResponse(['error' => 'Missing image data or detections'], 400);
        }

        $detections = $data['detections']; // From TensorFlow.js on client
        $filters = $data['filters'] ?? [];

        // Analyze detections and match to voyage types
        $analyzedDetections = $this->analyzer->analyzeDetections($detections);
        $voyageTypeScores = $this->analyzer->matchDetectionsToVoyages($detections);

        // Search voyages by matched features
        $voyages = $this->searchVoyagesByFeatures($em, $analyzedDetections, $filters);

        return new JsonResponse([
            'success' => true,
            'count' => count($voyages),
            'matchedFeatures' => $analyzedDetections,
            'voyageTypeScores' => $voyageTypeScores,
            'results' => array_map(function(Voyage $voyage) {
                return $this->voyageToArray($voyage);
            }, $voyages),
        ]);
    }

    #[Route('/api/camera-ocr', name: 'api_voyage_camera_ocr', methods: ['POST'])]
    public function cameraOcr(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        $imageData = $data['imageData'] ?? null;

        if (!is_string($imageData) || $imageData === '') {
            return new JsonResponse([
                'success' => false,
                'error' => 'Missing captured image data',
            ], Response::HTTP_BAD_REQUEST);
        }

        $scriptPath = $this->getParameter('kernel.project_dir') . '/scripts/ocr_camera.py';
        if (!is_file($scriptPath)) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Python OCR script not found',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $payload = json_encode(['imageData' => $imageData], JSON_THROW_ON_ERROR);
        $command = ['python', $scriptPath];
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptors, $pipes, $this->getParameter('kernel.project_dir'));

        if (!is_resource($process)) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Unable to start Python OCR process',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        fwrite($pipes[0], $payload);
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            return new JsonResponse([
                'success' => false,
                'error' => trim($stderr) !== '' ? trim($stderr) : 'Python OCR process failed',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        try {
            $result = json_decode($stdout, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Invalid OCR response from Python',
                'raw' => trim($stdout),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if (!is_array($result)) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Unexpected OCR response',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $statusCode = !empty($result['success']) ? Response::HTTP_OK : Response::HTTP_INTERNAL_SERVER_ERROR;

        return new JsonResponse($result, $statusCode);
    }

    #[Route('/api/gemini-image-search', name: 'api_voyage_gemini_image_search', methods: ['POST'])]
    public function geminiImageSearch(Request $request, EntityManagerInterface $em): Response
    {
        $data = json_decode($request->getContent(), true);
        $imageData = $data['imageData'] ?? null;
        $prompt = isset($data['prompt']) && is_string($data['prompt']) ? trim($data['prompt']) : null;

        if (!is_string($imageData) || trim($imageData) === '') {
            return new JsonResponse([
                'success' => false,
                'error' => 'Missing image data.',
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            $analysis = $this->geminiVision->analyzeImage($imageData, $prompt);
            $voyages = $this->searchVoyagesByGeminiAnalysis($em, $analysis);

            return new JsonResponse([
                'success' => true,
                'analysis' => $analysis,
                'count' => count($voyages),
                'results' => array_map(function (Voyage $voyage) {
                    return $this->voyageToArray($voyage);
                }, $voyages),
            ]);
        } catch (\RuntimeException $e) {
            return new JsonResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_GATEWAY);
        }
    }

    #[Route('/api/chat-assistant', name: 'api_voyage_chat_assistant', methods: ['POST'])]
    public function chatAssistant(Request $request, EntityManagerInterface $em): Response
    {
        $data = json_decode($request->getContent(), true);
        $message = isset($data['message']) && is_string($data['message']) ? trim($data['message']) : '';

        if ($message === '') {
            return new JsonResponse([
                'success' => false,
                'error' => 'Missing message.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $voyages = $em->getRepository(Voyage::class)->createQueryBuilder('v')
            ->leftJoin('v.destinations', 'd')
            ->leftJoin('v.activites', 'a')
            ->addSelect('d', 'a')
            ->where('v.places_disponibles > 0')
            ->orderBy('v.date_depart', 'ASC')
            ->getQuery()
            ->getResult();

        $assistantResponse = $this->voyageChatAssistant->buildResponse($message, $voyages);

        return new JsonResponse([
            'success' => (bool) ($assistantResponse['success'] ?? true),
            'isVoyageQuestion' => (bool) ($assistantResponse['isVoyageQuestion'] ?? true),
            'answer' => (string) ($assistantResponse['answer'] ?? ''),
            'results' => array_map(function (Voyage $voyage) {
                return $this->voyageToArray($voyage);
            }, $assistantResponse['voyages'] ?? []),
        ]);
    }

    /**
     * API endpoint for combined text + visual search
     */
    #[Route('/api/combined-search', name: 'api_voyage_combined_search', methods: ['GET', 'POST'])]
    public function combinedSearch(
        Request $request,
        EntityManagerInterface $em
    ): Response {
        if ($request->isMethod('GET')) {
            return $this->handleInvalidApiMethod(
                $request,
                'Combined search API only accepts POST requests with filter data'
            );
        }

        $data = json_decode($request->getContent(), true);

        $textQuery = $data['query'] ?? '';
        $selectedDestinations = $data['destinationIds'] ?? [];
        $selectedActivities = $data['activityIds'] ?? [];
        $priceRange = [
            'min' => $data['priceRange']['min'] ?? $data['minPrice'] ?? 0,
            'max' => $data['priceRange']['max'] ?? $data['maxPrice'] ?? 10000,
        ];
        $dateRange = $data['dateRange'] ?? (
            (!empty($data['startDate']) && !empty($data['endDate']))
                ? ['start' => $data['startDate'], 'end' => $data['endDate']]
                : null
        );

        $qb = $em->getRepository(Voyage::class)->createQueryBuilder('v');

        // Text search in voyage type, destinations, and activities
        if (!empty($textQuery)) {
            $qb->leftJoin('v.destinations', 'd')
                ->leftJoin('v.activites', 'qa')
                ->andWhere(
                    $qb->expr()->orX(
                        $qb->expr()->like('LOWER(v.type_voyage)', ':query'),
                        $qb->expr()->like('LOWER(d.pays_depart)', ':query'),
                        $qb->expr()->like('LOWER(d.pays_arrivee)', ':query'),
                        $qb->expr()->like('LOWER(COALESCE(d.description, \'\'))', ':query'),
                        $qb->expr()->like('LOWER(qa.nom)', ':query')
                    )
                )
                ->setParameter('query', '%' . mb_strtolower($textQuery) . '%');
        }

        // Filter by selected destinations
        if (!empty($selectedDestinations)) {
            $qb->innerJoin('v.destinations', 'dest')
                ->andWhere('dest.id IN (:destinations)')
                ->setParameter('destinations', $selectedDestinations);
        }

        // Filter by selected activities
        if (!empty($selectedActivities)) {
            $qb->innerJoin('v.activites', 'act')
                ->andWhere('act.id IN (:activities)')
                ->setParameter('activities', $selectedActivities);
        }

        // Filter by price range
        $qb->andWhere('v.prix >= :minPrice AND v.prix <= :maxPrice')
            ->setParameter('minPrice', $priceRange['min'])
            ->setParameter('maxPrice', $priceRange['max']);

        // Filter by date range if provided
        if ($dateRange && isset($dateRange['start']) && isset($dateRange['end'])) {
            $qb->andWhere('v.date_depart >= :startDate AND v.date_depart <= :endDate')
                ->setParameter('startDate', new \DateTime($dateRange['start']))
                ->setParameter('endDate', new \DateTime($dateRange['end']));
        }

        $voyages = $qb->distinct(true)->getQuery()->getResult();

        return new JsonResponse([
            'success' => true,
            'count' => count($voyages),
            'results' => array_map(function(Voyage $voyage) {
                return $this->voyageToArray($voyage);
            }, $voyages),
        ]);
    }

    /**
     * Analyze drawing characteristics (density, spread, size, complexity)
     */
    private function searchVoyagesByFeatures(
        EntityManagerInterface $em,
        array $features,
        array $filters
    ): array {
        if (empty($features)) {
            return [];
        }

        // Build destination keywords from features for broad matching
        $destinations = [];
        foreach ($features as $feature) {
            if (isset($feature['label'])) {
                $destinations[] = $feature['label'];
            }
        }

        if (empty($destinations)) {
            return [];
        }

        // Find all available voyages and filter
        $allVoyages = $em->getRepository(Voyage::class)->findBy(
            [],
            ['date_depart' => 'ASC']
        );

        // Filter voyages by destination keywords
        $result = array_filter($allVoyages, function(Voyage $voyage) use ($destinations, $filters) {
            // Check if any destination name matches keywords
            foreach ($voyage->getDestinations() as $dest) {
                $destName = strtolower($dest->getPaysDepart() . ' ' . $dest->getPaysArrivee());
                foreach ($destinations as $keyword) {
                    if (str_contains($destName, strtolower($keyword)) || 
                        str_contains(strtolower($keyword), $destName)) {
                        // Apply price filter if provided
                        if (isset($filters['maxPrice']) && (float)$voyage->getPrix() > $filters['maxPrice']) {
                            continue;
                        }
                        return true;
                    }
                }
            }
            return false;
        });

        return array_values($result);
    }

    /**
     * Search voyages by drawing characteristics
     */
    private function searchVoyagesByCharacteristics(
        EntityManagerInterface $em,
        array $characteristics,
        array $filters
    ): array {
        $qb = $em->getRepository(Voyage::class)->createQueryBuilder('v')
            ->where('v.places_disponibles > 0');

        // Filter by complexity (assume complex drawings = adventure/active voyages)
        if ($characteristics['complexity'] > 0.7) {
            $qb->andWhere("v.type_voyage LIKE :adventureType")
                ->setParameter('adventureType', '%adventure%');
        }

        // Apply price filter if provided
        if (isset($filters['maxPrice'])) {
            $qb->andWhere('v.prix <= :maxPrice')
                ->setParameter('maxPrice', $filters['maxPrice']);
        }

        // Apply date filter if provided
        if (isset($filters['dateRange'])) {
            $qb->andWhere('v.date_depart >= :startDate')
                ->setParameter('startDate', new \DateTime($filters['dateRange']['start']));
        }

        return $qb->orderBy('v.date_depart', 'ASC')
            ->getQuery()
            ->getResult();
    }

    private function searchVoyagesByGeminiAnalysis(
        EntityManagerInterface $em,
        array $analysis
    ): array {
        $keywords = [];

        foreach ([
            $analysis['identifiedPlace'] ?? null,
            $analysis['landmark'] ?? null,
            $analysis['city'] ?? null,
            $analysis['region'] ?? null,
            $analysis['country'] ?? null,
        ] as $value) {
            if (is_string($value) && trim($value) !== '') {
                $keywords[] = trim($value);
            }
        }

        foreach (($analysis['searchTerms'] ?? []) as $value) {
            if (is_string($value) && trim($value) !== '') {
                $keywords[] = trim($value);
            }
        }

        $keywords = array_values(array_unique($keywords));

        if ($keywords === [] && !empty($analysis['summary'])) {
            $summaryWords = preg_split('/[\s,.;:!?\-\/]+/', (string) $analysis['summary']) ?: [];
            foreach ($summaryWords as $word) {
                if (mb_strlen($word) >= 4) {
                    $keywords[] = $word;
                }
                if (count($keywords) >= 8) {
                    break;
                }
            }
        }

        if ($keywords === []) {
            return [];
        }

        $qb = $em->getRepository(Voyage::class)->createQueryBuilder('v')
            ->leftJoin('v.destinations', 'd')
            ->leftJoin('v.activites', 'a')
            ->where('v.places_disponibles > 0');

        $orX = $qb->expr()->orX();

        foreach ($keywords as $index => $keyword) {
            $parameter = 'geminiKeyword' . $index;
            $orX->add($qb->expr()->like('LOWER(COALESCE(d.pays_depart, \'\'))', ':' . $parameter));
            $orX->add($qb->expr()->like('LOWER(COALESCE(d.pays_arrivee, \'\'))', ':' . $parameter));
            $orX->add($qb->expr()->like('LOWER(COALESCE(d.description, \'\'))', ':' . $parameter));
            $orX->add($qb->expr()->like('LOWER(v.type_voyage)', ':' . $parameter));
            $qb->setParameter($parameter, '%' . mb_strtolower($keyword) . '%');
        }

        $qb->andWhere($orX);

        return $qb->distinct(true)
            ->orderBy('v.date_depart', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Convert Voyage entity to array for JSON response
     */
    private function voyageToArray(Voyage $voyage): array
    {
        $pricing = $this->voyageDiscountService->getPricingDetails($voyage);

        return [
            'id' => $voyage->getIdVoyage(),
            'type' => $voyage->getTypeVoyage(),
            'dateDepart' => $voyage->getDateDepart()->format('Y-m-d'),
            'dateRetour' => $voyage->getDateRetour()->format('Y-m-d'),
            'prix' => (float) $pricing['discountedPrice'],
            'originalPrice' => (float) $pricing['originalPrice'],
            'hasDiscount' => (bool) $pricing['hasDiscount'],
            'discountPercent' => (int) $pricing['discountPercent'],
            'daysUntilDeparture' => (int) $pricing['daysUntilDeparture'],
            'placesDisponibles' => $voyage->getPlacesDisponibles(),
            'image' => $voyage->getImage(),
            'destinations' => array_map(fn($d) => $d->getPaysDepart() . ' → ' . $d->getPaysArrivee(), $voyage->getDestinations()->toArray()),
            'activities' => array_map(fn($a) => $a->getNom(), $voyage->getActivites()->toArray()),
        ];
    }

    private function handleInvalidApiMethod(Request $request, string $message): Response
    {
        if ($request->getPreferredFormat() === 'html') {
            $this->addFlash('warning', 'Ouvrez la page Smart Search pour lancer cette recherche.');

            return $this->redirectToRoute('app_voyage_smart_search');
        }

        return new JsonResponse([
            'error' => 'This endpoint requires POST method',
            'message' => $message,
            'hint' => 'Use JavaScript fetch() with method: "POST"'
        ], 405);
    }
}
