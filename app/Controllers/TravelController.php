<?php

declare(strict_types=1);

class TravelController
{
    private TravelRouteService $travelRoutes;
    private Booking $bookings;

    public function __construct(private mysqli $db)
    {
        $this->travelRoutes = new TravelRouteService($db);
        $this->bookings = new Booking($db);
    }

    public function autocomplete(): void
    {
        $query = trim($_GET['q'] ?? '');
        $this->respondJson([
            'success' => true,
            'locations' => $this->travelRoutes->autocomplete($query),
        ]);
    }

    public function quote(): void
    {
        $departure = trim($_GET['departure'] ?? '');
        $destination = trim($_GET['destination'] ?? '');
        $persons = 1;
        $travelDate = trim($_GET['date'] ?? '');
        $tourId = (int) ($_GET['tour_id'] ?? 0);
        $quote = $this->travelRoutes->quote($departure, $destination);

        if (!($quote['success'] ?? false)) {
            $this->respondJson($quote, 422);
        }

        $pricePerSeat = (float) ($quote['price_per_seat'] ?? 0);
        $availability = [
            'reserved' => [],
            'available' => [],
            'next_available_seat' => null,
            'available_count' => 0,
            'reserved_count' => 0,
            'capacity' => trip_seat_capacity(),
            'sold_out' => false,
        ];

        if ($tourId > 0 && $travelDate !== '') {
            $availability = $this->bookings->getSeatAvailability($tourId);
        }

        $this->respondJson([
            'success' => true,
            'quote' => [
                'departure' => $quote['departure'],
                'destination' => $quote['destination'],
                'distance_km' => $quote['distance_km'],
                'distance_label' => format_distance_km((float) $quote['distance_km']),
                'duration_minutes' => $quote['duration_minutes'],
                'duration_label' => format_duration_minutes((int) $quote['duration_minutes']),
                'price_per_seat' => $pricePerSeat,
                'price_per_seat_label' => format_money($pricePerSeat),
                'persons' => $persons,
                'total_amount' => round($pricePerSeat * $persons, 2),
                'total_amount_label' => format_money(round($pricePerSeat * $persons, 2)),
                'provider' => $quote['provider'],
                'route_source' => $quote['route_source'] ?? 'calculated',
                'fare_rate_per_100km' => $quote['fare_rate_per_100km'] ?? TRAVEL_PRICE_PER_100KM,
                'fare_formula' => $quote['fare_formula'] ?? transport_fare_formula_label(),
                'seat_assignment_mode' => 'automatic',
            ],
            'seats' => $availability,
        ]);
    }

    private function respondJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
