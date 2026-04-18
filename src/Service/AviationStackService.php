<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class AviationStackService
{
    private const API_BASE = 'https://api.aviationstack.com/v1';
    private const LOCATION_ALIASES = [
        'tunise' => ['tunisia', 'tunis', 'monastir', 'enfidha', 'djerba', 'carthage'],
        'tunisia' => ['tunise', 'tunis', 'monastir', 'enfidha', 'djerba', 'carthage'],
        'tunisie' => ['tunisia', 'tunis', 'monastir', 'enfidha', 'djerba', 'carthage'],
        'egypt' => ['egypte', 'cairo', 'caire', 'alexandria', 'hurghada', 'sharm', 'borg el arab'],
        'egypte' => ['egypt', 'cairo', 'caire', 'alexandria', 'hurghada', 'sharm', 'borg el arab'],
        'france' => ['paris', 'orly', 'charles de gaulle', 'nice', 'lyon', 'marseille'],
        'paris' => ['orly', 'charles de gaulle', 'cdg'],
        'turkey' => ['turkiye', 'istanbul', 'ankara', 'antalya'],
        'turkiye' => ['turkey', 'istanbul', 'ankara', 'antalya'],
        'uae' => ['dubai', 'abu dhabi', 'emirates', 'united arab emirates'],
    ];
    private const LOCATION_IATA_ALIASES = [
        'tunise' => ['TUN', 'MIR', 'NBE', 'DJE', 'SFA', 'TOE'],
        'tunisia' => ['TUN', 'MIR', 'NBE', 'DJE', 'SFA', 'TOE'],
        'tunisie' => ['TUN', 'MIR', 'NBE', 'DJE', 'SFA', 'TOE'],
        'tunis' => ['TUN'],
        'monastir' => ['MIR'],
        'enfidha' => ['NBE'],
        'djerba' => ['DJE'],
        'egypt' => ['CAI', 'SPX', 'HBE', 'HRG', 'SSH'],
        'egypte' => ['CAI', 'SPX', 'HBE', 'HRG', 'SSH'],
        'cairo' => ['CAI', 'SPX'],
        'caire' => ['CAI', 'SPX'],
        'alexandria' => ['HBE'],
        'hurghada' => ['HRG'],
        'sharm' => ['SSH'],
        'france' => ['ORY', 'CDG', 'NCE', 'LYS', 'MRS'],
        'paris' => ['ORY', 'CDG'],
        'orly' => ['ORY'],
        'charles de gaulle' => ['CDG'],
        'turkey' => ['IST', 'SAW', 'ESB', 'AYT'],
        'turkiye' => ['IST', 'SAW', 'ESB', 'AYT'],
        'istanbul' => ['IST', 'SAW'],
        'dubai' => ['DXB'],
        'abu dhabi' => ['AUH'],
    ];

    public function __construct(
        #[Autowire(env: 'string:AVIATIONSTACK_API_KEY')]
        private readonly string $apiKey,
    ) {
    }

    public function searchAirline(string $companyName): ?array
    {
        $companyName = trim($companyName);

        if ($companyName === '' || $this->apiKey === '') {
            return null;
        }

        $response = $this->request('/flights', [
            'access_key' => $this->apiKey,
            'airline_name' => $companyName,
            'limit' => 1,
        ]);

        $data = $response['data'] ?? null;
        if (!is_array($data) || $data === [] || !is_array($data[0])) {
            return null;
        }

        $flight = $data[0];
        $airline = is_array($flight['airline'] ?? null) ? $flight['airline'] : [];
        $aircraft = is_array($flight['aircraft'] ?? null) ? $flight['aircraft'] : [];
        $departure = is_array($flight['departure'] ?? null) ? $flight['departure'] : [];
        $arrival = is_array($flight['arrival'] ?? null) ? $flight['arrival'] : [];
        $live = is_array($flight['live'] ?? null) ? $flight['live'] : [];

        return [
            'airlineName' => (string) ($airline['name'] ?? $companyName),
            'iataCode' => (string) ($airline['iata_code'] ?? ''),
            'icaoCode' => (string) ($airline['icao'] ?? ''),
            'callsign' => '',
            'countryName' => '',
            'status' => (string) ($flight['flight_status'] ?? ''),
            'type' => 'flight',
            'fleetSize' => '',
            'fleetAverageAge' => '',
            'dateFounded' => '',
            'hubCode' => (string) ($departure['iata'] ?? ''),
            'aircraftIata' => (string) ($aircraft['iata'] ?? ''),
            'aircraftIcao' => (string) ($aircraft['icao'] ?? ''),
            'departureAirport' => (string) ($departure['airport'] ?? ''),
            'arrivalAirport' => (string) ($arrival['airport'] ?? ''),
            'liveUpdated' => (string) ($live['updated'] ?? ''),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function searchFlightsByDestination(string $departureQuery, string $arrivalQuery): array
    {
        if ($this->apiKey === '') {
            return [];
        }

        $targetedMatches = $this->searchFlightsByIataPairs($departureQuery, $arrivalQuery);
        if ($targetedMatches !== []) {
            return $targetedMatches;
        }

        $response = $this->request('/flights', [
            'access_key' => $this->apiKey,
            'limit' => 100,
        ]);

        $data = $response['data'] ?? null;
        if (!is_array($data) || $data === []) {
            return [];
        }

        $normalizedDeparture = $this->normalize($departureQuery);
        $normalizedArrival = $this->normalize($arrivalQuery);
        $matches = [];

        foreach ($data as $flight) {
            if (!is_array($flight)) {
                continue;
            }

            $departure = is_array($flight['departure'] ?? null) ? $flight['departure'] : [];
            $arrival = is_array($flight['arrival'] ?? null) ? $flight['arrival'] : [];
            $airline = is_array($flight['airline'] ?? null) ? $flight['airline'] : [];
            $flightInfo = is_array($flight['flight'] ?? null) ? $flight['flight'] : [];

            $departureText = $this->normalize(implode(' ', array_filter([
                (string) ($departure['airport'] ?? ''),
                (string) ($departure['iata'] ?? ''),
                (string) ($departure['icao'] ?? ''),
            ])));

            $arrivalText = $this->normalize(implode(' ', array_filter([
                (string) ($arrival['airport'] ?? ''),
                (string) ($arrival['iata'] ?? ''),
                (string) ($arrival['icao'] ?? ''),
            ])));

            if (!$this->matchesLocation($normalizedDeparture, $departureText) || !$this->matchesLocation($normalizedArrival, $arrivalText)) {
                continue;
            }

            $matches[] = [
                'airlineName' => (string) ($airline['name'] ?? '-'),
                'airlineIata' => (string) ($airline['iata'] ?? '-'),
                'flightNumber' => (string) ($flightInfo['number'] ?? '-'),
                'flightIata' => (string) ($flightInfo['iata'] ?? '-'),
                'status' => (string) ($flight['flight_status'] ?? '-'),
                'departureAirport' => (string) ($departure['airport'] ?? '-'),
                'departureIata' => (string) ($departure['iata'] ?? '-'),
                'arrivalAirport' => (string) ($arrival['airport'] ?? '-'),
                'arrivalIata' => (string) ($arrival['iata'] ?? '-'),
                'departureScheduled' => (string) ($departure['scheduled'] ?? ''),
                'arrivalScheduled' => (string) ($arrival['scheduled'] ?? ''),
            ];

            if (count($matches) >= 12) {
                break;
            }
        }

        return $matches;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function searchFlightsByIataPairs(string $departureQuery, string $arrivalQuery): array
    {
        $departureIatas = $this->resolveIataCandidates($departureQuery);
        $arrivalIatas = $this->resolveIataCandidates($arrivalQuery);

        if ($departureIatas === [] || $arrivalIatas === []) {
            return [];
        }

        $matches = [];
        $seen = [];
        $pairsChecked = 0;

        foreach ($departureIatas as $depIata) {
            foreach ($arrivalIatas as $arrIata) {
                if ($pairsChecked >= 12) {
                    break 2;
                }

                $pairsChecked++;

                $response = $this->request('/flights', [
                    'access_key' => $this->apiKey,
                    'dep_iata' => $depIata,
                    'arr_iata' => $arrIata,
                    'limit' => 20,
                ]);

                $data = $response['data'] ?? null;
                if (!is_array($data) || $data === []) {
                    continue;
                }

                foreach ($data as $flight) {
                    if (!is_array($flight)) {
                        continue;
                    }

                    $normalized = $this->normalizeFlightRow($flight);
                    $flightKey = $normalized['flightIata'] . '|' . $normalized['departureIata'] . '|' . $normalized['arrivalIata'] . '|' . $normalized['departureScheduled'];

                    if (isset($seen[$flightKey])) {
                        continue;
                    }

                    $seen[$flightKey] = true;
                    $matches[] = $normalized;

                    if (count($matches) >= 12) {
                        break 3;
                    }
                }
            }
        }

        return $matches;
    }

    private function request(string $path, array $query): array
    {
        $url = self::API_BASE . $path . '?' . http_build_query($query);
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
            throw new \RuntimeException('Impossible de contacter Aviationstack.');
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Reponse Aviationstack invalide.');
        }

        if (isset($decoded['error']['message'])) {
            throw new \RuntimeException((string) $decoded['error']['message']);
        }

        return $decoded;
    }

    private function matchesLocation(string $needle, string $haystack): bool
    {
        if ($needle === '') {
            return true;
        }

        if ($haystack === '') {
            return false;
        }

        if (str_contains($haystack, $needle) || str_contains($needle, $haystack)) {
            return true;
        }

        foreach ($this->expandAliases($needle) as $alias) {
            if ($alias !== '' && (str_contains($haystack, $alias) || str_contains($alias, $haystack))) {
                return true;
            }
        }

        $needleWords = preg_split('/[^a-z0-9]+/', $needle) ?: [];
        foreach ($needleWords as $word) {
            if ($word !== '' && mb_strlen($word) >= 3 && str_contains($haystack, $word)) {
                return true;
            }
        }

        foreach ($this->expandAliases($needle) as $alias) {
            $aliasWords = preg_split('/[^a-z0-9]+/', $alias) ?: [];
            foreach ($aliasWords as $word) {
                if ($word !== '' && mb_strlen($word) >= 3 && str_contains($haystack, $word)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return string[]
     */
    private function resolveIataCandidates(string $query): array
    {
        $normalized = $this->normalize($query);
        $results = [];

        foreach (self::LOCATION_IATA_ALIASES as $key => $codes) {
            $normalizedKey = $this->normalize($key);
            if ($normalized === $normalizedKey || str_contains($normalized, $normalizedKey) || str_contains($normalizedKey, $normalized)) {
                foreach ($codes as $code) {
                    $results[] = strtoupper($code);
                }
            }
        }

        if (preg_match_all('/\b[A-Z]{3}\b/', strtoupper($query), $matches) === 1) {
            foreach ($matches[0] as $code) {
                $results[] = strtoupper($code);
            }
        }

        return array_values(array_unique($results));
    }

    /**
     * @param array<string, mixed> $flight
     * @return array<string, string>
     */
    private function normalizeFlightRow(array $flight): array
    {
        $departure = is_array($flight['departure'] ?? null) ? $flight['departure'] : [];
        $arrival = is_array($flight['arrival'] ?? null) ? $flight['arrival'] : [];
        $airline = is_array($flight['airline'] ?? null) ? $flight['airline'] : [];
        $flightInfo = is_array($flight['flight'] ?? null) ? $flight['flight'] : [];

        return [
            'airlineName' => (string) ($airline['name'] ?? '-'),
            'airlineIata' => (string) ($airline['iata'] ?? '-'),
            'flightNumber' => (string) ($flightInfo['number'] ?? '-'),
            'flightIata' => (string) ($flightInfo['iata'] ?? '-'),
            'status' => (string) ($flight['flight_status'] ?? '-'),
            'departureAirport' => (string) ($departure['airport'] ?? '-'),
            'departureIata' => (string) ($departure['iata'] ?? '-'),
            'arrivalAirport' => (string) ($arrival['airport'] ?? '-'),
            'arrivalIata' => (string) ($arrival['iata'] ?? '-'),
            'departureScheduled' => (string) ($departure['scheduled'] ?? ''),
            'arrivalScheduled' => (string) ($arrival['scheduled'] ?? ''),
        ];
    }

    /**
     * @return string[]
     */
    private function expandAliases(string $needle): array
    {
        $aliases = [$needle];

        foreach (self::LOCATION_ALIASES as $key => $values) {
            if ($needle === $key || str_contains($needle, $key) || str_contains($key, $needle)) {
                foreach ($values as $value) {
                    $aliases[] = $this->normalize($value);
                }
            }
        }

        return array_values(array_unique(array_filter($aliases)));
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
