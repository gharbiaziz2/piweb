<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class BadWordModerationService
{
    private const API_URL = 'https://vector.profanity.dev';
    private const LOCAL_BAD_WORDS = [
        'fuck', 'fucking', 'shit', 'bitch', 'asshole', 'bastard', 'damn', 'dick',
        'motherfucker', 'nigger', 'niga', 'cunt', 'slut', 'whore', 'retard', 'idiot',
        'stupid', 'suck', 'bullshit', 'son of a bitch',
    ];

    public function __construct(
        private readonly ?TranslationService $translationService = null,
    ) {
    }

    public function analyzeAndSanction(User $user, string $text, EntityManagerInterface $em): array
    {
        $managedUser = $user->getId() !== null ? $em->getRepository(User::class)->find($user->getId()) : $user;
        if (!$managedUser instanceof User) {
            $managedUser = $user;
        }

        if (strtoupper(trim($managedUser->getRole())) === 'ADMIN') {
            return [
                'hasProfanity' => false,
                'banned' => false,
                'warningCount' => $managedUser->getBadWordCount(),
            ];
        }

        $moderationText = $this->translationService?->translateToEnglish($text) ?? $text;
        $combinedText = trim($text . ' ' . $moderationText);

        try {
            $analysis = $this->checkProfanity($moderationText);
            $hasProfanity = $this->extractProfanityFlag($analysis);
        } catch (\Throwable) {
            $hasProfanity = $this->containsLocalBadWords($combinedText);
        }

        if (!$hasProfanity) {
            $hasProfanity = $this->containsLocalBadWords($combinedText);
        }

        if (!$hasProfanity) {
            return [
                'hasProfanity' => false,
                'banned' => false,
                'warningCount' => $managedUser->getBadWordCount(),
            ];
        }

        $newCount = $managedUser->getBadWordCount() + 1;
        $managedUser->setBadWordCount($newCount);

        $banned = $newCount > 2;
        if ($banned) {
            $managedUser->setStatut('BANNED');
        }

        $em->persist($managedUser);
        $em->flush();

        return [
            'hasProfanity' => true,
            'banned' => $banned,
            'warningCount' => $newCount,
        ];
    }

    private function checkProfanity(string $text): array
    {
        $payload = json_encode(['message' => $text], JSON_THROW_ON_ERROR);
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'timeout' => 10,
                'ignore_errors' => true,
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\nUser-Agent: CarthageVoyage/1.0\r\n",
                'content' => $payload,
            ],
        ]);

        $response = @file_get_contents(self::API_URL, false, $context);
        if ($response === false) {
            throw new \RuntimeException('Unable to contact the profanity moderation API.');
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Invalid profanity moderation API response.');
        }

        return $decoded;
    }

    private function extractProfanityFlag(array $analysis): bool
    {
        if (isset($analysis['isProfanity'])) {
            return (bool) $analysis['isProfanity'];
        }

        if (isset($analysis['isProfane'])) {
            return (bool) $analysis['isProfane'];
        }

        if (isset($analysis['hasProfanity'])) {
            return (bool) $analysis['hasProfanity'];
        }

        if (isset($analysis['found'])) {
            return (bool) $analysis['found'];
        }

        if (isset($analysis['data']) && is_array($analysis['data'])) {
            if (isset($analysis['data']['isProfane'])) {
                return (bool) $analysis['data']['isProfane'];
            }
            if (isset($analysis['data']['has_profanity'])) {
                return (bool) $analysis['data']['has_profanity'];
            }
            if (isset($analysis['data']['hasProfanity'])) {
                return (bool) $analysis['data']['hasProfanity'];
            }
        }

        if (isset($analysis['matches']) && is_array($analysis['matches']) && $analysis['matches'] !== []) {
            return true;
        }

        if (isset($analysis['labels']) && is_array($analysis['labels'])) {
            foreach ($analysis['labels'] as $label) {
                if ((int) $label === 1) {
                    return true;
                }
            }
        }

        return $this->containsLocalBadWords((string) ($analysis['message'] ?? ''));
    }

    private function containsLocalBadWords(string $text): bool
    {
        $normalized = mb_strtolower($text);

        foreach (self::LOCAL_BAD_WORDS as $badWord) {
            if (preg_match('/\b' . preg_quote($badWord, '/') . '\b/i', $normalized) === 1) {
                return true;
            }
        }

        return false;
    }
}
