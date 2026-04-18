<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class GeminiVisionService
{
    private const ENDPOINT_TEMPLATE = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    public function __construct(
        #[Autowire(env: 'string:GEMINI_API_KEY')]
        private readonly string $apiKey,
        #[Autowire(env: 'string:GEMINI_MODEL')]
        private readonly string $model,
    ) {
    }

    public function analyzeImage(string $imageDataUrl, ?string $extraPrompt = null): array
    {
        if ($this->apiKey === '') {
            throw new \RuntimeException('Gemini API key is not configured. Set GEMINI_API_KEY in your environment.');
        }

        [$mimeType, $base64Data] = $this->extractInlineImage($imageDataUrl);

        $prompt = trim(implode("\n\n", array_filter([
            'You identify places shown in travel photos.',
            'Look at the uploaded image and try to identify the exact place, landmark, city, region, or country shown.',
            'If you are unsure, return the best likely guess and state uncertainty clearly.',
            'Focus on place recognition, not on trip style recommendations.',
            'Return concise structured data about the identified place only.',
            $extraPrompt ? 'Optional user hint: ' . $extraPrompt : null,
        ])));

        $payload = [
            'contents' => [[
                'parts' => [
                    [
                        'inline_data' => [
                            'mime_type' => $mimeType,
                            'data' => $base64Data,
                        ],
                    ],
                    ['text' => $prompt],
                ],
            ]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'responseJsonSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'identifiedPlace' => ['type' => 'string'],
                        'placeType' => ['type' => 'string'],
                        'landmark' => ['type' => 'string'],
                        'city' => ['type' => 'string'],
                        'region' => ['type' => 'string'],
                        'country' => ['type' => 'string'],
                        'confidence' => ['type' => 'string'],
                        'isRecognizable' => ['type' => 'boolean'],
                        'summary' => ['type' => 'string'],
                        'searchTerms' => [
                            'type' => 'array',
                            'items' => ['type' => 'string'],
                        ],
                    ],
                    'required' => ['identifiedPlace', 'placeType', 'landmark', 'city', 'region', 'country', 'confidence', 'isRecognizable', 'summary', 'searchTerms'],
                ],
            ],
        ];

        $response = $this->sendRequest($payload);
        $rawText = $response['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!is_string($rawText) || trim($rawText) === '') {
            throw new \RuntimeException('Gemini returned an empty response.');
        }

        try {
            $analysis = json_decode($rawText, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \RuntimeException('Gemini returned invalid JSON.');
        }

        return [
            'identifiedPlace' => (string) ($analysis['identifiedPlace'] ?? ''),
            'placeType' => (string) ($analysis['placeType'] ?? ''),
            'landmark' => (string) ($analysis['landmark'] ?? ''),
            'city' => (string) ($analysis['city'] ?? ''),
            'region' => (string) ($analysis['region'] ?? ''),
            'country' => (string) ($analysis['country'] ?? ''),
            'confidence' => (string) ($analysis['confidence'] ?? ''),
            'isRecognizable' => (bool) ($analysis['isRecognizable'] ?? false),
            'summary' => (string) ($analysis['summary'] ?? ''),
            'searchTerms' => $this->normalizeStringList($analysis['searchTerms'] ?? []),
        ];
    }

    private function extractInlineImage(string $imageDataUrl): array
    {
        if (!preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/', $imageDataUrl, $matches)) {
            throw new \RuntimeException('Unsupported image format. Please upload a valid image file.');
        }

        return [$matches[1], $matches[2]];
    }

    private function sendRequest(array $payload): array
    {
        $url = sprintf(self::ENDPOINT_TEMPLATE, rawurlencode($this->model));
        $ch = curl_init($url);

        if ($ch === false) {
            throw new \RuntimeException('Unable to initialize Gemini request.');
        }

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
            CURLOPT_TIMEOUT => 45,
        ]);

        $body = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException('Gemini request failed: ' . $curlError);
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \RuntimeException('Gemini returned an unreadable response.');
        }

        if ($statusCode >= 400) {
            $message = $decoded['error']['message'] ?? 'Gemini request failed.';
            throw new \RuntimeException($message);
        }

        return $decoded;
    }

    private function normalizeStringList(array $values): array
    {
        $normalized = [];

        foreach ($values as $value) {
            if (!is_string($value)) {
                continue;
            }

            $item = trim($value);
            if ($item === '') {
                continue;
            }

            $normalized[] = $item;
        }

        return array_values(array_unique($normalized));
    }
}
