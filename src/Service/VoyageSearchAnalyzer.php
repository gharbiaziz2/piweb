<?php

namespace App\Service;

/**
 * Service for analyzing drawings and images from the smart search feature
 */
class VoyageSearchAnalyzer
{
    /**
     * Analyze drawing characteristics from canvas data URL
     * Returns detailed metrics about the drawing
     */
    public function analyzeDrawing(string $canvasDataUrl): array
    {
        // Remove the data URL header to get raw image data
        $parts = explode(',', $canvasDataUrl);
        if (count($parts) < 2) {
            return $this->getDefaultCharacteristics();
        }

        $imageData = base64_decode($parts[1]);
        $size = strlen($imageData);

        return [
            'size' => $size,
            'complexity' => $this->calculateComplexity($size),
            'coverage' => $this->calculateCoverage($size),
            'density' => $this->calculateDensity($size),
            'suggestedType' => $this->suggestVoyageType($size),
        ];
    }

    /**
     * Analyze detected objects from image
     * Groups by confidence and type
     */
    public function analyzeDetections(array $detections): array
    {
        if (empty($detections)) {
            return [];
        }

        // Group by label and calculate average confidence
        $grouped = [];
        foreach ($detections as $detection) {
            $label = strtolower($detection['label'] ?? 'unknown');
            if (!isset($grouped[$label])) {
                $grouped[$label] = [
                    'label' => $label,
                    'count' => 0,
                    'totalConfidence' => 0,
                    'avgConfidence' => 0,
                ];
            }
            $grouped[$label]['count']++;
            $grouped[$label]['totalConfidence'] += $detection['confidence'] ?? 0;
        }

        // Calculate averages and sort by confidence
        foreach ($grouped as &$group) {
            $group['avgConfidence'] = round($group['totalConfidence'] / $group['count'], 2);
        }

        usort($grouped, fn($a, $b) => $b['avgConfidence'] <=> $a['avgConfidence']);

        return array_values($grouped);
    }

    /**
     * Match detected features to voyage characteristics
     * Returns a score for different voyage types
     */
    public function matchDetectionsToVoyages(array $detections): array
    {
        $voyageTypeScores = [
            'beach' => 0,
            'mountain' => 0,
            'city' => 0,
            'adventure' => 0,
            'cultural' => 0,
            'luxury' => 0,
        ];

        // Keyword mappings for detection labels to voyage types
        $mappings = [
            'beach' => ['beach', 'ocean', 'water', 'sea', 'sand', 'waves'],
            'mountain' => ['mountain', 'hill', 'peak', 'snow', 'valley', 'forest'],
            'city' => ['building', 'street', 'car', 'traffic', 'skyscraper', 'urban'],
            'adventure' => ['person', 'hiking', 'climbing', 'rope', 'action', 'sport'],
            'cultural' => ['monument', 'statue', 'ancient', 'temple', 'historical', 'artifact'],
            'luxury' => ['hotel', 'resort', 'pool', 'mansion', 'villa', 'palace'],
        ];

        foreach ($detections as $detection) {
            $label = strtolower($detection['label'] ?? '');
            $confidence = $detection['confidence'] ?? 0;

            foreach ($mappings as $type => $keywords) {
                foreach ($keywords as $keyword) {
                    if (str_contains($label, $keyword) || str_contains($keyword, $label)) {
                        $voyageTypeScores[$type] += $confidence;
                    }
                }
            }
        }

        // Normalize scores and return as array
        $maxScore = max($voyageTypeScores) ?: 1;
        $normalized = [];
        foreach ($voyageTypeScores as $type => $score) {
            if ($maxScore > 0) {
                $normalized[$type] = round(($score / $maxScore) * 100, 2);
            }
        }

        // Sort by score descending
        arsort($normalized);
        return $normalized;
    }

    /**
     * Calculate drawing complexity (0-1)
     */
    private function calculateComplexity(int $size): float
    {
        // Larger drawings = more complex
        // Assuming typical canvas drawing is 5KB - 100KB
        if ($size < 1000) return 0.2;
        if ($size < 5000) return 0.3;
        if ($size < 20000) return 0.6;
        if ($size < 50000) return 0.8;
        return 1.0;
    }

    /**
     * Calculate canvas coverage (0-1)
     */
    private function calculateCoverage(int $size): float
    {
        // How much of the canvas is drawn
        if ($size < 2000) return 0.1;
        if ($size < 10000) return 0.4;
        if ($size < 30000) return 0.7;
        if ($size < 80000) return 0.9;
        return 1.0;
    }

    /**
     * Calculate stroke density (0-1)
     */
    private function calculateDensity(int $size): float
    {
        // How densely packed strokes are
        if ($size < 3000) return 0.2;
        if ($size < 15000) return 0.5;
        if ($size < 50000) return 0.8;
        return 0.95;
    }

    /**
     * Suggest voyage type based on drawing characteristics
     */
    private function suggestVoyageType(int $size): string
    {
        $complexity = $this->calculateComplexity($size);

        if ($complexity > 0.8) {
            return 'adventure'; // Complex = adventurous
        } elseif ($complexity > 0.5) {
            return 'cultural'; // Medium = cultural/mixed
        } else {
            return 'relaxation'; // Simple = relaxing
        }
    }

    /**
     * Default characteristics when analysis fails
     */
    private function getDefaultCharacteristics(): array
    {
        return [
            'size' => 0,
            'complexity' => 0.3,
            'coverage' => 0.3,
            'density' => 0.3,
            'suggestedType' => 'general',
        ];
    }

    /**
     * Keywords for each destination type
     * Helps match detections to destinations
     */
    public function getDestinationKeywords(): array
    {
        return [
            'beach' => ['beach', 'coast', 'seaside', 'resort', 'tropical', 'island'],
            'mountain' => ['mountain', 'peak', 'hill', 'hiking', 'climbing', 'alpine'],
            'desert' => ['desert', 'sand', 'dune', 'oasis', 'dry'],
            'forest' => ['forest', 'jungle', 'woodland', 'nature', 'green'],
            'city' => ['city', 'urban', 'metropolis', 'downtown', 'cultural'],
            'historical' => ['ancient', 'historical', 'monument', 'temple', 'ruins'],
        ];
    }
}
