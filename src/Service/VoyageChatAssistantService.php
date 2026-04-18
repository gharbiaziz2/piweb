<?php

namespace App\Service;

use App\Entity\Voyage;

class VoyageChatAssistantService
{
    public function __construct(
        private readonly VoyageDiscountService $voyageDiscountService,
    ) {
    }

    /**
     * @param Voyage[] $voyages
     */
    public function buildResponse(string $question, array $voyages): array
    {
        $question = trim($question);

        if ($question === '') {
            return [
                'success' => false,
                'isVoyageQuestion' => true,
                'answer' => 'Posez une question sur les voyages, par exemple sur le prix, la destination, les dates ou les places disponibles.',
                'voyages' => [],
            ];
        }

        $normalizedQuestion = $this->normalize($question);
        $matchedVoyages = $this->findMatchingVoyages($normalizedQuestion, $voyages);

        if (!$this->isVoyageQuestion($normalizedQuestion, $voyages, $matchedVoyages)) {
            return [
                'success' => true,
                'isVoyageQuestion' => false,
                'answer' => 'Je peux vous aider uniquement pour les questions de voyage: destination, prix, dates, disponibilites, activites et reservation.',
                'voyages' => [],
            ];
        }

        if ($matchedVoyages === []) {
            $matchedVoyages = array_slice($voyages, 0, min(3, count($voyages)));

            return [
                'success' => true,
                'isVoyageQuestion' => true,
                'answer' => 'Je n ai pas trouve de voyage qui correspond exactement a votre question, mais voici quelques voyages disponibles. Vous pouvez aussi demander un pays, un budget, une date ou une activite.',
                'voyages' => $matchedVoyages,
            ];
        }

        return [
            'success' => true,
            'isVoyageQuestion' => true,
            'answer' => $this->buildAnswer($normalizedQuestion, $matchedVoyages),
            'voyages' => array_slice($matchedVoyages, 0, 4),
        ];
    }

    /**
     * @param Voyage[] $voyages
     * @return Voyage[]
     */
    private function findMatchingVoyages(string $normalizedQuestion, array $voyages): array
    {
        $matches = [];

        foreach ($voyages as $voyage) {
            $haystack = $this->buildVoyageSearchText($voyage);
            $score = 0;

            foreach ($this->extractKeywords($normalizedQuestion) as $keyword) {
                if ($keyword !== '' && str_contains($haystack, $keyword)) {
                    $score++;
                }
            }

            if ($score > 0) {
                $matches[] = [
                    'score' => $score,
                    'voyage' => $voyage,
                ];
            }
        }

        usort($matches, static function (array $left, array $right): int {
            return $right['score'] <=> $left['score'];
        });

        return array_map(static fn (array $item): Voyage => $item['voyage'], $matches);
    }

    /**
     * @param Voyage[] $voyages
     * @param Voyage[] $matchedVoyages
     */
    private function isVoyageQuestion(string $normalizedQuestion, array $voyages, array $matchedVoyages): bool
    {
        $travelKeywords = [
            'voyage', 'voyages', 'destination', 'destinations', 'pays', 'ville', 'depart', 'retour',
            'date', 'dates', 'prix', 'budget', 'cout', 'cher', 'disponible', 'disponibilite',
            'places', 'activite', 'activites', 'guide', 'reservation', 'reserver', 'booking',
            'plage', 'montagne', 'aventure', 'circuit', 'sejour', 'hotel', 'transport',
        ];

        foreach ($travelKeywords as $keyword) {
            if (str_contains($normalizedQuestion, $keyword)) {
                return true;
            }
        }

        if ($matchedVoyages !== []) {
            return true;
        }

        foreach ($voyages as $voyage) {
            foreach ($this->extractKeywords($this->buildVoyageSearchText($voyage)) as $keyword) {
                if ($keyword !== '' && mb_strlen($keyword) >= 4 && str_contains($normalizedQuestion, $keyword)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param Voyage[] $voyages
     */
    private function buildAnswer(string $normalizedQuestion, array $voyages): string
    {
        $voyages = array_slice($voyages, 0, 3);

        if ($this->containsAny($normalizedQuestion, ['prix', 'budget', 'cout', 'cher'])) {
            $parts = array_map(function (Voyage $voyage): string {
                $pricing = $this->voyageDiscountService->getPricingDetails($voyage);

                return sprintf(
                    '%s a %.2f TND',
                    $voyage->getTypeVoyage(),
                    (float) $pricing['discountedPrice']
                );
            }, $voyages);

            return 'Voici les prix que j ai trouves: ' . implode(', ', $parts) . '.';
        }

        if ($this->containsAny($normalizedQuestion, ['date', 'depart', 'retour', 'quand'])) {
            $parts = array_map(function (Voyage $voyage): string {
                return sprintf(
                    '%s du %s au %s',
                    $voyage->getTypeVoyage(),
                    $voyage->getDateDepart()->format('d/m/Y'),
                    $voyage->getDateRetour()->format('d/m/Y')
                );
            }, $voyages);

            return 'Voici les dates disponibles: ' . implode(', ', $parts) . '.';
        }

        if ($this->containsAny($normalizedQuestion, ['place', 'places', 'disponible', 'disponibilite'])) {
            $parts = array_map(function (Voyage $voyage): string {
                return sprintf(
                    '%s avec %d place(s) disponible(s)',
                    $voyage->getTypeVoyage(),
                    $voyage->getPlacesDisponibles()
                );
            }, $voyages);

            return 'Voici les disponibilites actuelles: ' . implode(', ', $parts) . '.';
        }

        $parts = array_map(function (Voyage $voyage): string {
            $pricing = $this->voyageDiscountService->getPricingDetails($voyage);
            $routes = [];
            foreach ($voyage->getDestinations() as $destination) {
                $routes[] = $destination->getPaysDepart() . ' vers ' . $destination->getPaysArrivee();
            }

            return sprintf(
                '%s, %s, a %.2f TND',
                $voyage->getTypeVoyage(),
                $routes !== [] ? implode(' | ', $routes) : 'destination non precisee',
                (float) $pricing['discountedPrice']
            );
        }, $voyages);

        return 'Voici les voyages les plus pertinents pour votre question: ' . implode('; ', $parts) . '.';
    }

    private function buildVoyageSearchText(Voyage $voyage): string
    {
        $parts = [
            $voyage->getTypeVoyage(),
            $voyage->getStatut(),
            $voyage->getDateDepart()->format('Y-m-d'),
            $voyage->getDateRetour()->format('Y-m-d'),
            (string) $this->voyageDiscountService->getPricingDetails($voyage)['discountedPrice'],
            (string) $voyage->getPlacesDisponibles(),
        ];

        foreach ($voyage->getDestinations() as $destination) {
            $parts[] = $destination->getPaysDepart();
            $parts[] = $destination->getPaysArrivee();
            $parts[] = (string) $destination->getDescription();
        }

        foreach ($voyage->getActivites() as $activite) {
            $parts[] = $activite->getNom();
        }

        return $this->normalize(implode(' ', array_filter($parts)));
    }

    /**
     * @return string[]
     */
    private function extractKeywords(string $text): array
    {
        $keywords = preg_split('/[^a-z0-9]+/', $this->normalize($text)) ?: [];
        $keywords = array_filter($keywords, static fn (string $keyword): bool => mb_strlen($keyword) >= 3);

        return array_values(array_unique($keywords));
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);

        if ($ascii !== false) {
            $value = $ascii;
        }

        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }
}
