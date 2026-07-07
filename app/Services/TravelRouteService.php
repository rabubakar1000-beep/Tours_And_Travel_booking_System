<?php

declare(strict_types=1);

class TravelRouteService
{
    public function __construct(private mysqli $db)
    {
    }

    public function autocomplete(string $query, int $limit = 8): array
    {
        $query = trim($query);
        $limit = max(1, min($limit, 10));

        if ($query === '') {
            return array_slice($this->catalogLocations(), 0, $limit);
        }

        $suggestions = $this->searchCatalog($query, $limit);

        if (count($suggestions) < $limit) {
            foreach ($this->searchRemoteLocations($query, $limit) as $location) {
                $key = strtolower(trim((string) ($location['value'] ?? '')));

                if ($key === '' || isset($suggestions[$key])) {
                    continue;
                }

                $suggestions[$key] = $location;

                if (count($suggestions) >= $limit) {
                    break;
                }
            }
        }

        return array_values(array_slice($suggestions, 0, $limit, true));
    }

    public function quote(string $departure, string $destination): array
    {
        $departure = trim($departure);
        $destination = trim($destination);

        if ($departure === '' || $destination === '') {
            return [
                'success' => false,
                'message' => 'Departure and destination are required.',
            ];
        }

        if ($this->normalizeLocationKey($departure) === $this->normalizeLocationKey($destination)) {
            return [
                'success' => false,
                'message' => 'Departure and destination must be different.',
            ];
        }

        $origin = $this->resolveLocation($departure);
        $end = $this->resolveLocation($destination);

        if (!$origin || !$end) {
            $this->logRouteEvent([
                'action' => 'quote_error',
                'status' => 'failed',
                'origin_input' => $departure,
                'destination_input' => $destination,
                'error_message' => 'Unable to resolve one or both Nigerian locations.',
            ]);

            return [
                'success' => false,
                'message' => 'We could not resolve one or both Nigerian locations.',
            ];
        }

        $route = $this->resolveFlightRoute($origin, $end);

        if (!$route) {
            $this->logRouteEvent([
                'action' => 'quote_error',
                'status' => 'failed',
                'origin_input' => $departure,
                'destination_input' => $destination,
                'origin_label' => (string) ($origin['value'] ?? ''),
                'destination_label' => (string) ($end['value'] ?? ''),
                'provider' => 'flight',
                'error_message' => 'Flight distance is currently unavailable for this route.',
            ]);

            return [
                'success' => false,
                'message' => 'Flight distance is currently unavailable for this route. Please try again shortly.',
            ];
        }

        $distanceKm = round((float) $route['distance_km'], 2);
        $durationMinutes = (int) round((float) $route['duration_minutes']);
        $pricePerSeat = $this->calculateFare($distanceKm);

        $payload = [
            'success' => true,
            'departure' => $origin,
            'destination' => $end,
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMinutes,
            'price_per_seat' => $pricePerSeat,
            'provider' => (string) ($route['provider'] ?? 'flight'),
            'route_source' => (string) ($route['route_source'] ?? 'calculated'),
            'fare_rate_per_100km' => TRAVEL_PRICE_PER_100KM,
            'fare_formula' => transport_fare_formula_label(),
        ];

        $this->logRouteEvent([
            'action' => 'quote_success',
            'status' => 'success',
            'origin_input' => $departure,
            'destination_input' => $destination,
            'origin_label' => (string) ($origin['value'] ?? ''),
            'destination_label' => (string) ($end['value'] ?? ''),
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMinutes,
            'fare_amount' => $pricePerSeat,
            'provider' => (string) ($route['provider'] ?? 'flight'),
            'route_source' => (string) ($route['route_source'] ?? 'calculated'),
            'route_summary' => (string) ($origin['value'] ?? '') . ' -> ' . (string) ($end['value'] ?? ''),
        ]);

        return $payload;
    }

    public function calculateFare(float $distanceKm): float
    {
        return calculate_transport_fare($distanceKm);
    }

    public function fareMatches(float $distanceKm, float $fare): bool
    {
        return abs($this->calculateFare($distanceKm) - round($fare, 2)) < 0.01;
    }

    private function resolveLocation(string $value): ?array
    {
        $normalized = $this->normalizeLocationKey($value);

        if ($normalized === '') {
            return null;
        }

        $cached = $this->fetchCachedLocation($normalized);

        if ($cached) {
            return $cached;
        }

        $catalogMatch = $this->catalogMatch($normalized);

        if ($catalogMatch) {
            $this->storeLocationCache($normalized, $catalogMatch);

            return $catalogMatch;
        }

        $remote = $this->searchRemoteLocations($value, 1);
        $location = $remote[0] ?? null;

        if ($location) {
            $this->storeLocationCache($normalized, $location);

            return $location;
        }

        return null;
    }

    private function fetchCachedLocation(string $normalized): ?array
    {
        $statement = $this->db->prepare(
            'SELECT normalized_name, display_name, latitude, longitude, location_type
             FROM location_cache
             WHERE normalized_name = ?
             LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $statement->bind_param('s', $normalized);
        $statement->execute();
        $result = $statement->get_result();
        $cached = $result ? $result->fetch_assoc() : null;
        $statement->close();

        if (!$cached) {
            return null;
        }

        return [
            'label' => (string) $cached['display_name'],
            'value' => (string) $cached['display_name'],
            'lat' => (float) $cached['latitude'],
            'lon' => (float) $cached['longitude'],
            'type' => (string) $cached['location_type'],
        ];
    }

    private function normalizeLocationKey(string $value): string
    {
        return normalize_transport_location_value(normalize_flight_location($value));
    }

    private function resolveFlightRoute(array $origin, array $destination): ?array
    {
        $originKey = $this->normalizeLocationKey((string) ($origin['value'] ?? ''));
        $destinationKey = $this->normalizeLocationKey((string) ($destination['value'] ?? ''));
        $cached = $this->fetchCachedRoute($originKey, $destinationKey);

        if ($cached) {
            return $cached;
        }

        $distanceKm = $this->calculateFlightDistanceKm($origin, $destination);
        $durationMinutes = $this->estimateFlightDurationMinutes($distanceKm);
        $resolved = [
            'distance_km' => round($distanceKm, 2),
            'duration_minutes' => $durationMinutes,
            'provider' => 'flight',
            'route_source' => 'calculated',
            'response_code' => 200,
            'route_payload' => json_encode([
                'origin' => [
                    'label' => (string) ($origin['value'] ?? ''),
                    'lat' => (float) ($origin['lat'] ?? 0),
                    'lon' => (float) ($origin['lon'] ?? 0),
                ],
                'destination' => [
                    'label' => (string) ($destination['value'] ?? ''),
                    'lat' => (float) ($destination['lat'] ?? 0),
                    'lon' => (float) ($destination['lon'] ?? 0),
                ],
                'distance_km' => round($distanceKm, 2),
                'duration_minutes' => $durationMinutes,
                'model' => 'flight-distance',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];

        $this->storeRouteCache($originKey, $destinationKey, $resolved);
        $this->logRouteEvent([
            'action' => 'route_lookup',
            'status' => 'success',
            'origin_label' => (string) ($origin['value'] ?? ''),
            'destination_label' => (string) ($destination['value'] ?? ''),
            'distance_km' => $resolved['distance_km'],
            'duration_minutes' => $durationMinutes,
            'provider' => 'flight',
            'route_source' => 'calculated',
            'route_summary' => (string) ($origin['value'] ?? '') . ' -> ' . (string) ($destination['value'] ?? ''),
        ]);

        return $resolved;
    }

    private function fetchCachedRoute(string $originKey, string $destinationKey): ?array
    {
        $statement = $this->db->prepare(
            'SELECT distance_km, duration_minutes, provider, route_source, response_code, route_payload
             FROM route_cache
             WHERE origin_key = ? AND destination_key = ?
               AND provider = \'flight\'
             LIMIT 1'
        );

        if (!$statement) {
            return null;
        }

        $statement->bind_param('ss', $originKey, $destinationKey);
        $statement->execute();
        $result = $statement->get_result();
        $cached = $result ? $result->fetch_assoc() : null;
        $statement->close();

        if (!$cached) {
            return null;
        }

        return [
            'distance_km' => (float) $cached['distance_km'],
            'duration_minutes' => (int) $cached['duration_minutes'],
            'provider' => (string) ($cached['provider'] ?? 'flight'),
            'route_source' => 'cache',
            'response_code' => (int) ($cached['response_code'] ?? 0),
            'route_payload' => (string) ($cached['route_payload'] ?? ''),
        ];
    }

    private function calculateFlightDistanceKm(array $origin, array $destination): float
    {
        $originLat = deg2rad((float) ($origin['lat'] ?? 0));
        $originLon = deg2rad((float) ($origin['lon'] ?? 0));
        $destinationLat = deg2rad((float) ($destination['lat'] ?? 0));
        $destinationLon = deg2rad((float) ($destination['lon'] ?? 0));

        $deltaLat = $destinationLat - $originLat;
        $deltaLon = $destinationLon - $originLon;
        $a = pow(sin($deltaLat / 2), 2)
            + cos($originLat) * cos($destinationLat) * pow(sin($deltaLon / 2), 2);
        $c = 2 * atan2(sqrt(max(0.0, $a)), sqrt(max(0.0, 1 - $a)));

        return max(0.1, 6371.0 * $c);
    }

    private function estimateFlightDurationMinutes(float $distanceKm): int
    {
        return max(60, (int) round((($distanceKm / 500) * 60) + 15));
    }

    private function searchCatalog(string $query, int $limit): array
    {
        $normalizedQuery = $this->normalizeLocationKey($query);
        $matches = [];

        foreach ($this->catalogLocations() as $location) {
            $haystack = strtolower(
                implode(' ', array_filter([
                    (string) ($location['label'] ?? ''),
                    (string) ($location['value'] ?? ''),
                    (string) ($location['type'] ?? ''),
                ]))
            );

            if (!str_contains($haystack, $normalizedQuery)) {
                continue;
            }

            $matches[strtolower((string) $location['value'])] = $location;

            if (count($matches) >= $limit) {
                break;
            }
        }

        return $matches;
    }

    private function searchRemoteLocations(string $query, int $limit): array
    {
        $requestUrl = TRAVEL_GEOCODER_URL
            . '?format=jsonv2&addressdetails=1&countrycodes=ng&limit=' . max(1, min($limit, 10))
            . '&q=' . rawurlencode($query);
        $response = $this->httpRequest($requestUrl);
        $decoded = json_decode((string) ($response['body'] ?? ''), true);

        $this->logRouteEvent([
            'action' => 'geocoder_lookup',
            'status' => is_array($decoded) ? 'success' : 'failed',
            'origin_input' => $query,
            'provider' => 'nominatim',
            'route_source' => 'live',
            'request_url' => $requestUrl,
            'response_code' => (int) ($response['code'] ?? 0),
            'response_body' => (string) ($response['body'] ?? ''),
            'error_message' => (string) ($response['error'] ?? ''),
        ]);

        if (($response['code'] ?? 500) < 200 || ($response['code'] ?? 500) >= 300 || !is_array($decoded)) {
            return [];
        }

        $locations = [];

        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }

            $displayName = trim((string) ($item['display_name'] ?? ''));

            if ($displayName === '' || !str_contains(strtolower($displayName), 'nigeria')) {
                continue;
            }

            $value = $this->compactDisplayName($displayName);
            $locations[] = [
                'label' => $displayName,
                'value' => $value,
                'lat' => (float) ($item['lat'] ?? 0),
                'lon' => (float) ($item['lon'] ?? 0),
                'type' => $this->resolveLocationType($item),
            ];
        }

        return $locations;
    }

    private function resolveLocationType(array $item): string
    {
        $type = strtolower(trim((string) ($item['type'] ?? 'location')));
        $class = strtolower(trim((string) ($item['class'] ?? '')));

        if (in_array($type, ['aerodrome', 'airport'], true) || in_array($class, ['aeroway'], true)) {
            return 'airport';
        }

        if (in_array($type, ['state', 'administrative'], true)) {
            return 'state';
        }

        return 'city';
    }

    private function storeLocationCache(string $normalized, array $location): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO location_cache (normalized_name, display_name, latitude, longitude, location_type)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                display_name = VALUES(display_name),
                latitude = VALUES(latitude),
                longitude = VALUES(longitude),
                location_type = VALUES(location_type),
                updated_at = CURRENT_TIMESTAMP'
        );

        if (!$statement) {
            return;
        }

        $displayName = (string) ($location['value'] ?? $location['label'] ?? '');
        $latitude = (float) ($location['lat'] ?? 0);
        $longitude = (float) ($location['lon'] ?? 0);
        $type = (string) ($location['type'] ?? 'city');

        $statement->bind_param('ssdds', $normalized, $displayName, $latitude, $longitude, $type);
        $statement->execute();
        $statement->close();
    }

    private function storeRouteCache(string $originKey, string $destinationKey, array $route): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO route_cache (
                origin_key,
                destination_key,
                distance_km,
                duration_minutes,
                provider,
                route_source,
                response_code,
                route_payload
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                distance_km = VALUES(distance_km),
                duration_minutes = VALUES(duration_minutes),
                provider = VALUES(provider),
                route_source = VALUES(route_source),
                response_code = VALUES(response_code),
                route_payload = VALUES(route_payload),
                updated_at = CURRENT_TIMESTAMP'
        );

        if (!$statement) {
            return;
        }

        $distanceKm = (float) ($route['distance_km'] ?? 0);
        $durationMinutes = (int) ($route['duration_minutes'] ?? 0);
        $provider = (string) ($route['provider'] ?? 'flight');
        $routeSource = (string) ($route['route_source'] ?? 'calculated');
        $responseCode = (int) ($route['response_code'] ?? 0);
        $routePayload = (string) ($route['route_payload'] ?? '');

        $statement->bind_param(
            'ssdissis',
            $originKey,
            $destinationKey,
            $distanceKm,
            $durationMinutes,
            $provider,
            $routeSource,
            $responseCode,
            $routePayload
        );
        $statement->execute();
        $statement->close();
    }

    private function logRouteEvent(array $payload): void
    {
        $defaults = [
            'action' => 'route_event',
            'status' => 'success',
            'origin_input' => null,
            'destination_input' => null,
            'origin_label' => null,
            'destination_label' => null,
            'distance_km' => null,
            'duration_minutes' => null,
            'fare_amount' => null,
            'provider' => null,
            'route_source' => null,
            'route_summary' => null,
            'request_url' => null,
            'response_code' => null,
            'response_body' => null,
            'error_message' => null,
        ];
        $payload = array_merge($defaults, $payload, ['logged_at' => date('c')]);

        $statement = $this->db->prepare(
            'INSERT INTO route_logs (
                action,
                status,
                origin_input,
                destination_input,
                origin_label,
                destination_label,
                distance_km,
                duration_minutes,
                fare_amount,
                provider,
                route_source,
                route_summary,
                request_url,
                response_code,
                response_body,
                error_message
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        if ($statement) {
            $action = (string) $payload['action'];
            $status = (string) $payload['status'];
            $originInput = $payload['origin_input'] !== null ? (string) $payload['origin_input'] : null;
            $destinationInput = $payload['destination_input'] !== null ? (string) $payload['destination_input'] : null;
            $originLabel = $payload['origin_label'] !== null ? (string) $payload['origin_label'] : null;
            $destinationLabel = $payload['destination_label'] !== null ? (string) $payload['destination_label'] : null;
            $distanceKm = $payload['distance_km'] !== null ? (float) $payload['distance_km'] : null;
            $durationMinutes = $payload['duration_minutes'] !== null ? (int) $payload['duration_minutes'] : null;
            $fareAmount = $payload['fare_amount'] !== null ? (float) $payload['fare_amount'] : null;
            $provider = $payload['provider'] !== null ? (string) $payload['provider'] : null;
            $routeSource = $payload['route_source'] !== null ? (string) $payload['route_source'] : null;
            $routeSummary = $payload['route_summary'] !== null ? (string) $payload['route_summary'] : null;
            $requestUrl = $payload['request_url'] !== null ? (string) $payload['request_url'] : null;
            $responseCode = $payload['response_code'] !== null ? (int) $payload['response_code'] : null;
            $responseBody = $payload['response_body'] !== null ? (string) $payload['response_body'] : null;
            $errorMessage = $payload['error_message'] !== null ? (string) $payload['error_message'] : null;

            $statement->bind_param(
                'ssssssdidssssiss',
                $action,
                $status,
                $originInput,
                $destinationInput,
                $originLabel,
                $destinationLabel,
                $distanceKm,
                $durationMinutes,
                $fareAmount,
                $provider,
                $routeSource,
                $routeSummary,
                $requestUrl,
                $responseCode,
                $responseBody,
                $errorMessage
            );
            $statement->execute();
            $statement->close();
        }

        append_json_log('storage/logs/route-events.log', $payload);
    }

    private function httpRequest(string $url): array
    {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: TripNaija/2.0 (routing@tripnaija.local)',
            ],
        ]);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        return [
            'body' => $body !== false ? $body : '',
            'code' => $code,
            'error' => $error,
        ];
    }

    private function compactDisplayName(string $displayName): string
    {
        $parts = array_map('trim', explode(',', $displayName));

        return implode(', ', array_slice($parts, 0, min(3, count($parts))));
    }

    private function catalogMatch(string $normalized): ?array
    {
        foreach ($this->catalogLocations() as $location) {
            $value = normalize_transport_location_value((string) ($location['value'] ?? ''));
            $label = normalize_transport_location_value((string) ($location['label'] ?? ''));

            if ($normalized === $value || $normalized === $label) {
                return $location;
            }
        }

        return null;
    }

    private function catalogLocations(): array
    {
        static $locations = null;

        if (is_array($locations)) {
            return $locations;
        }

        $locations = [
            ['label' => 'Lagos, Lagos State', 'value' => 'Lagos', 'lat' => 6.5244, 'lon' => 3.3792, 'type' => 'state'],
            ['label' => 'Abuja, Federal Capital Territory', 'value' => 'Abuja', 'lat' => 9.0765, 'lon' => 7.3986, 'type' => 'state'],
            ['label' => 'Port Harcourt, Rivers State', 'value' => 'Port Harcourt', 'lat' => 4.8156, 'lon' => 7.0498, 'type' => 'city'],
            ['label' => 'Ibadan, Oyo State', 'value' => 'Ibadan', 'lat' => 7.3775, 'lon' => 3.9470, 'type' => 'city'],
            ['label' => 'Kano, Kano State', 'value' => 'Kano', 'lat' => 12.0022, 'lon' => 8.5920, 'type' => 'state'],
            ['label' => 'Kaduna, Kaduna State', 'value' => 'Kaduna', 'lat' => 10.5105, 'lon' => 7.4165, 'type' => 'state'],
            ['label' => 'Enugu, Enugu State', 'value' => 'Enugu', 'lat' => 6.4584, 'lon' => 7.5464, 'type' => 'state'],
            ['label' => 'Owerri, Imo State', 'value' => 'Owerri', 'lat' => 5.4850, 'lon' => 7.0355, 'type' => 'city'],
            ['label' => 'Benin City, Edo State', 'value' => 'Benin City', 'lat' => 6.3350, 'lon' => 5.6037, 'type' => 'city'],
            ['label' => 'Jos, Plateau State', 'value' => 'Jos', 'lat' => 9.8965, 'lon' => 8.8583, 'type' => 'city'],
            ['label' => 'Ilorin, Kwara State', 'value' => 'Ilorin', 'lat' => 8.4966, 'lon' => 4.5421, 'type' => 'city'],
            ['label' => 'Abeokuta, Ogun State', 'value' => 'Abeokuta', 'lat' => 7.1604, 'lon' => 3.3487, 'type' => 'city'],
            ['label' => 'Akure, Ondo State', 'value' => 'Akure', 'lat' => 7.2571, 'lon' => 5.2058, 'type' => 'city'],
            ['label' => 'Ado Ekiti, Ekiti State', 'value' => 'Ado Ekiti', 'lat' => 7.6233, 'lon' => 5.2209, 'type' => 'city'],
            ['label' => 'Osogbo, Osun State', 'value' => 'Osogbo', 'lat' => 7.7710, 'lon' => 4.5569, 'type' => 'city'],
            ['label' => 'Warri, Delta State', 'value' => 'Warri', 'lat' => 5.5540, 'lon' => 5.7932, 'type' => 'city'],
            ['label' => 'Uyo, Akwa Ibom State', 'value' => 'Uyo', 'lat' => 5.0382, 'lon' => 7.9234, 'type' => 'city'],
            ['label' => 'Calabar, Cross River State', 'value' => 'Calabar', 'lat' => 4.9589, 'lon' => 8.3269, 'type' => 'city'],
            ['label' => 'Makurdi, Benue State', 'value' => 'Makurdi', 'lat' => 7.7337, 'lon' => 8.5360, 'type' => 'city'],
            ['label' => 'Minna, Niger State', 'value' => 'Minna', 'lat' => 9.6139, 'lon' => 6.5569, 'type' => 'city'],
            ['label' => 'Bauchi, Bauchi State', 'value' => 'Bauchi', 'lat' => 10.3103, 'lon' => 9.8432, 'type' => 'state'],
            ['label' => 'Yola, Adamawa State', 'value' => 'Yola', 'lat' => 9.2035, 'lon' => 12.4954, 'type' => 'city'],
            ['label' => 'Maiduguri, Borno State', 'value' => 'Maiduguri', 'lat' => 11.8333, 'lon' => 13.1500, 'type' => 'city'],
            ['label' => 'Gombe, Gombe State', 'value' => 'Gombe', 'lat' => 10.2897, 'lon' => 11.1673, 'type' => 'state'],
            ['label' => 'Sokoto, Sokoto State', 'value' => 'Sokoto', 'lat' => 13.0059, 'lon' => 5.2476, 'type' => 'state'],
            ['label' => 'Katsina, Katsina State', 'value' => 'Katsina', 'lat' => 12.9908, 'lon' => 7.6018, 'type' => 'state'],
            ['label' => 'Damaturu, Yobe State', 'value' => 'Damaturu', 'lat' => 11.7444, 'lon' => 11.9608, 'type' => 'city'],
            ['label' => 'Birnin Kebbi, Kebbi State', 'value' => 'Birnin Kebbi', 'lat' => 12.4539, 'lon' => 4.1975, 'type' => 'city'],
            ['label' => 'Gusau, Zamfara State', 'value' => 'Gusau', 'lat' => 12.1702, 'lon' => 6.6641, 'type' => 'city'],
            ['label' => 'Lokoja, Kogi State', 'value' => 'Lokoja', 'lat' => 7.8023, 'lon' => 6.7333, 'type' => 'city'],
            ['label' => 'Awka, Anambra State', 'value' => 'Awka', 'lat' => 6.2104, 'lon' => 7.0741, 'type' => 'city'],
            ['label' => 'Umuahia, Abia State', 'value' => 'Umuahia', 'lat' => 5.5263, 'lon' => 7.4896, 'type' => 'city'],
            ['label' => 'Asaba, Delta State', 'value' => 'Asaba', 'lat' => 6.1989, 'lon' => 6.7319, 'type' => 'city'],
            ['label' => 'Jalingo, Taraba State', 'value' => 'Jalingo', 'lat' => 8.8937, 'lon' => 11.3596, 'type' => 'city'],
            ['label' => 'Lafia, Nasarawa State', 'value' => 'Lafia', 'lat' => 8.4939, 'lon' => 8.5153, 'type' => 'city'],
            ['label' => 'Murtala Muhammed International Airport, Lagos', 'value' => 'Murtala Muhammed International Airport', 'lat' => 6.5774, 'lon' => 3.3212, 'type' => 'airport'],
            ['label' => 'Nnamdi Azikiwe International Airport, Abuja', 'value' => 'Nnamdi Azikiwe International Airport', 'lat' => 9.0068, 'lon' => 7.2632, 'type' => 'airport'],
            ['label' => 'Port Harcourt International Airport, Omagwa', 'value' => 'Port Harcourt International Airport', 'lat' => 5.0155, 'lon' => 6.9496, 'type' => 'airport'],
            ['label' => 'Mallam Aminu Kano International Airport, Kano', 'value' => 'Mallam Aminu Kano International Airport', 'lat' => 12.0476, 'lon' => 8.5246, 'type' => 'airport'],
            ['label' => 'Akanu Ibiam International Airport, Enugu', 'value' => 'Akanu Ibiam International Airport', 'lat' => 6.4743, 'lon' => 7.5610, 'type' => 'airport'],
            ['label' => 'Sam Mbakwe Airport, Owerri', 'value' => 'Sam Mbakwe Airport', 'lat' => 5.4271, 'lon' => 7.2060, 'type' => 'airport'],
            ['label' => 'Victor Attah International Airport, Uyo', 'value' => 'Victor Attah International Airport', 'lat' => 4.8725, 'lon' => 8.0930, 'type' => 'airport'],
            ['label' => 'Margaret Ekpo International Airport, Calabar', 'value' => 'Margaret Ekpo International Airport', 'lat' => 4.9760, 'lon' => 8.3472, 'type' => 'airport'],
            ['label' => 'Benin Airport, Benin City', 'value' => 'Benin Airport', 'lat' => 6.3169, 'lon' => 5.5995, 'type' => 'airport'],
            ['label' => 'Kaduna Airport, Kaduna', 'value' => 'Kaduna Airport', 'lat' => 10.6960, 'lon' => 7.3201, 'type' => 'airport'],
            ['label' => 'Ilorin International Airport, Ilorin', 'value' => 'Ilorin International Airport', 'lat' => 8.4402, 'lon' => 4.4939, 'type' => 'airport'],
            ['label' => 'Asaba International Airport, Asaba', 'value' => 'Asaba International Airport', 'lat' => 6.2042, 'lon' => 6.6653, 'type' => 'airport'],
            ['label' => 'Yola Airport, Yola', 'value' => 'Yola Airport', 'lat' => 9.2576, 'lon' => 12.4304, 'type' => 'airport'],
            ['label' => 'Maiduguri International Airport, Maiduguri', 'value' => 'Maiduguri International Airport', 'lat' => 11.8553, 'lon' => 13.0809, 'type' => 'airport'],
        ];

        return $locations;
    }
}
