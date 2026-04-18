<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class CurrencyConverterService
{
    public function __construct(
        #[Autowire(env: 'string:CURRENCY_API_BASE_URL')]
        private readonly string $apiBaseUrl,
        #[Autowire(env: 'string:CURRENCY_BASE')]
        private readonly string $baseCurrency,
    ) {
    }

    /**
     * @return array{base:string,target:string,rate:float,amount:float,convertedAmount:float}
     */
    public function convert(float $amount, string $targetCurrency): array
    {
        $targetCurrency = strtoupper(trim($targetCurrency));
        $baseCurrency = strtoupper(trim($this->baseCurrency));

        if ($targetCurrency === '' || !preg_match('/^[A-Z]{3}$/', $targetCurrency)) {
            throw new \InvalidArgumentException('Devise cible invalide.');
        }

        if ($targetCurrency === $baseCurrency) {
            return [
                'base' => $baseCurrency,
                'target' => $targetCurrency,
                'rate' => 1.0,
                'amount' => round($amount, 2),
                'convertedAmount' => round($amount, 2),
            ];
        }

        $endpoint = sprintf(
            '%s/rate/%s/%s',
            rtrim($this->apiBaseUrl, '/'),
            rawurlencode($baseCurrency),
            rawurlencode($targetCurrency)
        );

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 10,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\nUser-Agent: CarthageVoyage/1.0\r\n",
            ],
        ]);

        $response = @file_get_contents($endpoint, false, $context);
        if ($response === false) {
            throw new \RuntimeException('Impossible de contacter le service de conversion.');
        }

        $data = json_decode($response, true);
        if (!is_array($data) || !isset($data['rate']) || !is_numeric($data['rate'])) {
            $message = is_array($data) && isset($data['message']) ? (string) $data['message'] : 'Reponse invalide du service de conversion.';
            throw new \RuntimeException($message);
        }

        $rate = (float) $data['rate'];

        return [
            'base' => $baseCurrency,
            'target' => $targetCurrency,
            'rate' => $rate,
            'amount' => round($amount, 2),
            'convertedAmount' => round($amount * $rate, 2),
        ];
    }
}
