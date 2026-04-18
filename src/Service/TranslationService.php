<?php

namespace App\Service;

class TranslationService
{
    public function __construct(
        private readonly string $translationApiUrl = 'https://api.mymemory.translated.net/get',
        private readonly ?string $translationContactEmail = null,
    ) {
    }

    public function translate(string $text, string $targetLanguage = 'en', string $sourceLanguage = 'auto'): string
    {
        $text = trim($text);
        if ($text === '') {
            return $text;
        }

        $targetLanguage = strtolower(trim($targetLanguage));
        $sourceLanguage = strtolower(trim($sourceLanguage));

        if ($targetLanguage === '') {
            $targetLanguage = 'en';
        }

        $candidateSources = $sourceLanguage !== '' && $sourceLanguage !== 'auto'
            ? [$sourceLanguage]
            : array_values(array_filter(['fr', 'en', 'ar', 'es', 'de', 'it'], static fn (string $lang): bool => $lang !== $targetLanguage));

        $bestTranslation = $text;
        $bestScore = -1.0;

        foreach ($candidateSources as $candidateSource) {
            $translation = $this->requestTranslation($text, $candidateSource, $targetLanguage);
            if ($translation === null) {
                continue;
            }

            $translatedText = trim((string) ($translation['translatedText'] ?? ''));
            $matchScore = (float) ($translation['match'] ?? 0);

            if ($translatedText === '') {
                continue;
            }

            if ($sourceLanguage !== 'auto') {
                return $translatedText;
            }

            if ($translatedText !== $text && $matchScore >= $bestScore) {
                $bestTranslation = $translatedText;
                $bestScore = $matchScore;
            }
        }

        return $bestTranslation;
    }

    public function translateToEnglish(string $text): string
    {
        return $this->translate($text, 'en', 'auto');
    }

    private function requestTranslation(string $text, string $sourceLanguage, string $targetLanguage): ?array
    {
        try {
            $query = [
                'q' => $text,
                'langpair' => sprintf('%s|%s', $sourceLanguage, $targetLanguage),
                'mt' => 1,
            ];

            if ($this->translationContactEmail !== null && $this->translationContactEmail !== '') {
                $query['de'] = $this->translationContactEmail;
            }

            $url = $this->translationApiUrl . '?' . http_build_query($query);
            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => 10,
                    'ignore_errors' => true,
                    'header' => "Accept: application/json\r\nUser-Agent: CarthageVoyage/1.0\r\n",
                ],
            ]);

            $response = @file_get_contents($url, false, $context);
            if ($response === false) {
                return null;
            }

            $decoded = json_decode($response, true);
            if (!is_array($decoded) || !isset($decoded['responseData']) || !is_array($decoded['responseData'])) {
                return null;
            }

            return [
                'translatedText' => $decoded['responseData']['translatedText'] ?? null,
                'match' => $decoded['responseData']['match'] ?? 0,
            ];
        } catch (\Throwable) {
            return null;
        }
    }
}
