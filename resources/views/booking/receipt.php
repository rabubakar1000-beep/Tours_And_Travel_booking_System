<?php
$status = ucfirst((string) ($booking['payment_status'] ?? 'paid'));
$isPaid = ($booking['payment_status'] ?? '') === 'paid';
$tripTypeLabel = booking_trip_type_label((string) ($booking['trip_type'] ?? 'one_way'));
$departureDateLabel = format_booking_date((string) ($booking['date'] ?? ''));
$returnDateLabel = format_booking_date((string) ($booking['return_date'] ?? ''));
$isRoundTrip = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'));
$leavingTime = trim((string) ($booking['departure_time'] ?? '')) !== ''
    ? (string) $booking['departure_time']
    : 'To be selected';
$returnTime = trim((string) ($booking['return_time'] ?? '')) !== ''
    ? (string) $booking['return_time']
    : 'To be selected';
$departureAmountLabel = format_money((float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0));
$returnAmountLabel = format_money((float) ($booking['return_amount'] ?? 0));
$fareBreakdownLabel = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'))
    ? 'Departure: ' . $departureAmountLabel . ' | Return: ' . $returnAmountLabel
    : 'Departure: ' . $departureAmountLabel;
$generatedAt = !empty($booking['paid_at']) ? date('d M Y, h:i A', strtotime((string) $booking['paid_at'])) : date('d M Y, h:i A');
?>

<style>
    @media print {
        header,
        .no-print {
            display: none !important;
        }

        body {
            background: #ffffff !important;
        }

        main {
            padding: 0 !important;
        }
    }
</style>

<section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="no-print mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Receipt center</p>
            <h1 class="mt-2 text-3xl font-bold text-slate-950">Professional payment receipt</h1>
            <p class="mt-2 text-sm text-slate-500">View, print, or download the official TripNaija receipt for your completed booking.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="button" onclick="window.print()" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white">Print receipt</button>
            <a href="<?= htmlspecialchars(route_url('download-receipt', ['reference' => $booking['booking_reference']])) ?>" class="rounded-2xl bg-brand-600 px-5 py-3 text-sm font-semibold text-white">Download PDF</a>
        </div>
    </div>

    <div class="overflow-hidden rounded-[36px] border border-slate-200 bg-white shadow-soft">
        <div class="grid gap-0 lg:grid-cols-[1.08fr_0.92fr]">
            <div class="bg-[linear-gradient(135deg,#0f172a,#1d4ed8)] px-8 py-8 text-white sm:px-10">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-3xl bg-white/10 ring-1 ring-white/20">
                            <?= tripnaija_logo_markup(64) ?>
                        </div>
                        <div>
                            <p class="text-sm uppercase tracking-[0.25em] text-blue-100">TripNaija</p>
                            <h2 class="mt-1 text-3xl font-bold">Payment Receipt</h2>
                            <p class="mt-1 text-sm text-blue-100">Domestic flight booking system</p>
                        </div>
                    </div>
                    <div class="rounded-3xl bg-white/10 px-5 py-4 text-right ring-1 ring-white/15">
                        <p class="text-xs uppercase tracking-[0.25em] text-blue-100">Booking reference</p>
                        <p class="mt-2 text-2xl font-bold"><?= htmlspecialchars($booking['booking_reference']) ?></p>
                    </div>
                </div>

                <div class="mt-10 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-3xl bg-white/10 p-5 ring-1 ring-white/15">
                        <p class="text-xs uppercase tracking-[0.2em] text-blue-100">Passenger</p>
                        <p class="mt-2 text-xl font-semibold"><?= htmlspecialchars($booking['fullname']) ?></p>
                    </div>
                    <div class="rounded-3xl bg-white/10 p-5 ring-1 ring-white/15">
                        <p class="text-xs uppercase tracking-[0.2em] text-blue-100">Payment status</p>
                        <p class="mt-2 text-xl font-semibold <?= $isPaid ? 'text-emerald-300' : 'text-amber-200' ?>"><?= htmlspecialchars($status) ?></p>
                    </div>
                    <div class="rounded-3xl bg-white/10 p-5 ring-1 ring-white/15">
                        <p class="text-xs uppercase tracking-[0.2em] text-blue-100">Payment reference</p>
                        <p class="mt-2 text-lg font-semibold"><?= htmlspecialchars($booking['payment_reference'] ?? 'n/a') ?></p>
                    </div>
                    <div class="rounded-3xl bg-white/10 p-5 ring-1 ring-white/15">
                        <p class="text-xs uppercase tracking-[0.2em] text-blue-100">Date generated</p>
                        <p class="mt-2 text-lg font-semibold"><?= htmlspecialchars($generatedAt) ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50 px-8 py-8 sm:px-10">
                <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Departure state</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($booking['departure']) ?></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Destination state</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($booking['destination']) ?></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Trip type</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($tripTypeLabel) ?></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Fare breakdown</p>
                            <p class="mt-2 text-sm font-semibold leading-7 text-slate-700"><?= htmlspecialchars($fareBreakdownLabel) ?></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Flight duration</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars(format_duration_minutes((int) ($booking['duration_minutes'] ?? 0))) ?></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Amount paid</p>
                            <p class="mt-2 text-2xl font-bold text-brand-700"><?= htmlspecialchars(format_money((float) ($booking['total_amount'] ?? 0))) ?></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Departure date</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($departureDateLabel) ?></p>
                        </div>
                        <?php if ($isRoundTrip): ?>
                            <div class="rounded-2xl bg-slate-50 p-4">
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Return date</p>
                                <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($returnDateLabel) ?></p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-4">
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Return time</p>
                                <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($returnTime) ?></p>
                            </div>
                        <?php endif; ?>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Seat number</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars((string) ($booking['seat_number'] ?? 'Released')) ?></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Leaving time</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($leavingTime) ?></p>
                        </div>
                    </div>

                    <div class="no-print mt-6 flex flex-wrap gap-3">
                        <a href="<?= htmlspecialchars(route_url('booking-confirmation', ['reference' => $booking['booking_reference']])) ?>" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700">Back to confirmation</a>
                        <a href="<?= htmlspecialchars(route_url('dashboard')) ?>" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700">Dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
