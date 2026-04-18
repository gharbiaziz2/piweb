<?php

namespace App\Service;

use App\Entity\ReservationTransport;
use App\Entity\TransportLocal;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class StripeCheckoutService
{
    private const STRIPE_API_BASE = 'https://api.stripe.com/v1';

    public function __construct(
        private readonly CurrencyConverterService $currencyConverterService,
        #[Autowire(env: 'string:STRIPE_SECRET_KEY')]
        private readonly string $secretKey,
        #[Autowire(env: 'string:APP_BASE_URL')]
        private readonly string $appBaseUrl,
        #[Autowire(env: 'string:STRIPE_CURRENCY')]
        private readonly string $stripeCurrency,
    ) {
    }

    public function createTransportCheckoutSession(
        ReservationTransport $reservation,
        TransportLocal $transport,
        int $quantity
    ): string {
        if ($this->secretKey === '') {
            throw new \RuntimeException('Stripe is not configured. Set STRIPE_SECRET_KEY in your environment.');
        }

        $currency = strtolower(trim($this->stripeCurrency)) !== '' ? strtolower(trim($this->stripeCurrency)) : 'eur';
        $conversion = $this->currencyConverterService->convert((float) $reservation->getPrixTotal(), strtoupper($currency));
        $convertedAmount = (float) $conversion['convertedAmount'];
        $amount = (int) round($convertedAmount * 100);

        if ($amount <= 0) {
            throw new \RuntimeException('The converted Stripe amount is invalid.');
        }

        $response = $this->request('POST', '/checkout/sessions', [
            'mode' => 'payment',
            'success_url' => rtrim($this->appBaseUrl, '/') . '/transport/reservation/' . $reservation->getIdReservationTransport() . '/payment-success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => rtrim($this->appBaseUrl, '/') . '/transport/' . $transport->getIdTransport() . '?stripe=cancelled',
            'payment_method_types[0]' => 'card',
            'line_items[0][price_data][currency]' => $currency,
            'line_items[0][price_data][product_data][name]' => $transport->getCompagnie() . ' - ' . $transport->getPaysDepart() . ' vers ' . $transport->getPaysArrivee(),
            'line_items[0][price_data][product_data][description]' => sprintf(
                'Montant d origine: %.2f %s | Conversion Stripe: %.2f %s',
                (float) $reservation->getPrixTotal(),
                $conversion['base'],
                $convertedAmount,
                strtoupper($currency)
            ),
            'line_items[0][price_data][unit_amount]' => $amount > 0 && $quantity > 0 ? (int) round($amount / $quantity) : $amount,
            'line_items[0][quantity]' => $quantity,
            'client_reference_id' => (string) $reservation->getIdReservationTransport(),
            'metadata[reservation_id]' => (string) $reservation->getIdReservationTransport(),
            'metadata[transport_id]' => (string) $transport->getIdTransport(),
            'metadata[user_id]' => (string) $reservation->getUser()->getId(),
            'metadata[base_currency]' => (string) $conversion['base'],
            'metadata[stripe_currency]' => strtoupper($currency),
        ]);

        if (!isset($response['url']) || !is_string($response['url'])) {
            throw new \RuntimeException('Stripe did not return a Checkout URL.');
        }

        return $response['url'];
    }

    public function retrieveCheckoutSession(string $sessionId): array
    {
        if ($this->secretKey === '') {
            throw new \RuntimeException('Stripe is not configured. Set STRIPE_SECRET_KEY in your environment.');
        }

        if ($sessionId === '') {
            throw new \RuntimeException('Missing Stripe session ID.');
        }

        return $this->request('GET', '/checkout/sessions/' . rawurlencode($sessionId));
    }

    private function request(string $method, string $path, array $data = []): array
    {
        $url = self::STRIPE_API_BASE . $path;

        if ($method === 'GET' && $data !== []) {
            $url .= '?' . http_build_query($data);
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new \RuntimeException('Unable to initialize Stripe request.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->secretKey,
            ],
            CURLOPT_TIMEOUT => 45,
        ];

        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($data);
        }

        curl_setopt_array($ch, $options);

        $body = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException('Stripe request failed: ' . $curlError);
        }

        try {
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \RuntimeException('Stripe returned an unreadable response.');
        }

        if ($statusCode >= 400) {
            $message = $decoded['error']['message'] ?? 'Stripe request failed.';
            throw new \RuntimeException($message);
        }

        return $decoded;
    }
}
