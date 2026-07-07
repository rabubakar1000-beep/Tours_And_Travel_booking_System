<?php

declare(strict_types=1);

class TourController
{
    private Tour $tours;

    public function __construct(private mysqli $db)
    {
        $this->tours = new Tour($db);
    }

    public function home(): void
    {
        render('home/index', [
            'title' => 'Book Trips Across Nigeria',
            'tours' => $this->tours->getFeatured(6),
            'user' => current_user(),
            'states' => nigerian_states(),
        ]);
    }

    public function tours(): void
    {
        $filters = [
            'departure' => trim($_GET['departure'] ?? ''),
            'destination' => trim($_GET['destination'] ?? ''),
            'travel_date' => trim($_GET['travel_date'] ?? ''),
            'min_price' => trim($_GET['min_price'] ?? ''),
            'max_price' => trim($_GET['max_price'] ?? ''),
        ];

        $searchError = null;

        if ($filters['departure'] !== '' && $filters['destination'] !== '' && $filters['departure'] === $filters['destination']) {
            $searchError = 'Departure and destination must be different Nigerian flight locations.';
            $flights = [];
        } elseif ($filters['min_price'] !== '' && $filters['max_price'] !== '' && (float) $filters['min_price'] > (float) $filters['max_price']) {
            $searchError = 'Minimum price cannot be greater than maximum price.';
            $flights = [];
        } else {
            $flights = $this->tours->search($filters);
        }

        render('tours/index', [
            'title' => 'Trips Across Nigeria',
            'tours' => $flights,
            'filters' => $filters,
            'states' => nigerian_states(),
            'searchError' => $searchError,
        ]);
    }

    public function show(): void
    {
        $tourId = (int) ($_GET['id'] ?? 0);
        $tour = $this->tours->find($tourId);

        if (!$tour) {
            http_response_code(404);
            render('layouts/error', [
                'title' => 'Trip Not Found',
                'code' => 404,
                'message' => 'That travel package is not available right now.',
            ]);
            return;
        }

        render('tours/show', [
            'title' => $tour['title'],
            'tour' => $tour,
            'states' => nigerian_states(),
            'error' => flash('error'),
            'message' => flash('message'),
            'token' => generate_form_token('booking'),
        ]);
    }
}
