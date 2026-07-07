<?php
$emailStatus = (string) ($booking['confirmation_email_status'] ?? 'dashboard');
$notificationEmail = trim((string) ($booking['notification_email'] ?? ''));
$bookingStatus = strtolower(trim((string) ($booking['status'] ?? 'pending')));
$reservationReleased = booking_status_releases_seat($bookingStatus);
$seatLabel = trim((string) ($booking['seat_number'] ?? '')) !== ''
    ? (string) $booking['seat_number']
    : ($reservationReleased ? 'Released' : 'Awaiting assignment');
$leavingTimeLabel = trim((string) ($booking['departure_time'] ?? '')) !== ''
    ? (string) $booking['departure_time']
    : 'To be selected';
$returnTimeLabel = trim((string) ($booking['return_time'] ?? '')) !== ''
    ? (string) $booking['return_time']
    : 'To be selected';
$departureAmountLabel = format_money((float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0));
$returnAmountLabel = format_money((float) ($booking['return_amount'] ?? 0));
$fareBreakdownLabel = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'))
    ? 'Departure: ' . $departureAmountLabel . ' | Return: ' . $returnAmountLabel
    : 'Departure: ' . $departureAmountLabel;
$tripTypeLabel = booking_trip_type_label((string) ($booking['trip_type'] ?? 'one_way'));
$departureDateLabel = format_booking_date((string) ($booking['date'] ?? ''));
$returnDateLabel = format_booking_date((string) ($booking['return_date'] ?? ''));
$isRoundTrip = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'));
$emailStatusLabel = match ($emailStatus) {
    'sent' => 'Sent to email',
    'queued' => 'Queued for email',
    'dashboard' => 'Saved to dashboard',
    'unavailable' => 'Email unavailable',
    default => ucfirst($emailStatus),
};
$isPaid = ($booking['payment_status'] ?? '') === 'paid';
?>
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="rounded-[36px] border <?= $isPaid ? 'border-emerald-200 bg-[linear-gradient(135deg,#ecfdf5,#ffffff,#eff6ff)]' : 'border-amber-200 bg-[linear-gradient(135deg,#fff7ed,#ffffff,#eff6ff)]' ?> p-8 shadow-soft sm:p-10">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="max-w-3xl">
                <span class="inline-flex rounded-full <?= $isPaid ? 'bg-emerald-100 text-emerald-700' : ($reservationReleased ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?> px-4 py-2 text-sm font-semibold">
                    <?= $isPaid ? 'Booking Confirmed' : ($reservationReleased ? 'Seat Released' : 'Awaiting Payment') ?>
                </span>
                <h1 class="mt-5 text-4xl font-bold text-slate-950 sm:text-5xl">
                    <?= $isPaid ? 'Your trip is confirmed and ready to travel.' : ($reservationReleased ? 'This booking no longer holds a seat.' : 'Your seat is reserved pending payment.') ?>
                </h1>
                <p class="mt-4 text-base leading-8 text-slate-600">
                    <?= $isPaid ? 'TripNaija has saved your route, trip type, travel dates, travel times, seat, payment record, and receipt so you can reopen everything from your dashboard at any time.' : ($reservationReleased ? 'The reserved seat was released because this booking was cancelled, expired, or payment failed. Create a new booking to reserve another seat.' : 'Your route, trip type, travel dates, travel times, seat, and leaving time have been prepared already. Complete payment to lock the booking and receive your final confirmation email.') ?>
                </p>
            </div>
            <div class="rounded-[28px] bg-slate-950 px-6 py-5 text-white">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-300">Booking reference</p>
                <p class="mt-2 text-2xl font-bold"><?= htmlspecialchars($booking['booking_reference']) ?></p>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="mt-6 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-7">
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Departure</p>
                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($booking['departure']) ?></p>
            </div>
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Destination</p>
                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($booking['destination']) ?></p>
            </div>
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Flight distance</p>
                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars(format_distance_km((float) ($booking['distance_km'] ?? 0))) ?></p>
            </div>
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Duration</p>
                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars(format_duration_minutes((int) ($booking['duration_minutes'] ?? 0))) ?></p>
            </div>
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Seat</p>
                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($seatLabel) ?></p>
            </div>
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Leaving time</p>
                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($leavingTimeLabel) ?></p>
            </div>
            <?php if ($isRoundTrip): ?>
                <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-500">Return time</p>
                    <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($returnTimeLabel) ?></p>
                </div>
            <?php endif; ?>
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Trip type</p>
                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($tripTypeLabel) ?></p>
            </div>
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Fare breakdown</p>
                <p class="mt-2 text-sm font-semibold leading-7 text-slate-700"><?= htmlspecialchars($fareBreakdownLabel) ?></p>
            </div>
            <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Departure date</p>
                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($departureDateLabel) ?></p>
            </div>
            <?php if ($isRoundTrip): ?>
                <div class="rounded-[28px] border border-slate-200 bg-white p-5">
                    <p class="text-sm font-medium text-slate-500">Return date</p>
                    <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($returnDateLabel) ?></p>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-10 grid gap-6 xl:grid-cols-[1fr_0.95fr]">
            <div class="rounded-[32px] border border-slate-200 bg-white p-6 shadow-soft">
                <p class="text-sm font-medium text-slate-500">Booking details</p>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Traveler</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($booking['fullname']) ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Travel package</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($booking['title']) ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Trip type</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($tripTypeLabel) ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Fare breakdown</p>
                        <p class="mt-2 text-sm font-semibold leading-7 text-slate-700"><?= htmlspecialchars($fareBreakdownLabel) ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Departure date</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($departureDateLabel) ?></p>
                    </div>
                    <?php if ($isRoundTrip): ?>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-sm text-slate-500">Return date</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($returnDateLabel) ?></p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-sm text-slate-500">Return time</p>
                            <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($returnTimeLabel) ?></p>
                        </div>
                    <?php endif; ?>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Leaving time</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars($leavingTimeLabel) ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Passengers</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= (int) $booking['persons'] ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Fare amount</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars(format_money((float) ($booking['total_amount'] ?? 0))) ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Payment status</p>
                        <p class="mt-2 text-lg font-bold <?= $isPaid ? 'text-emerald-700' : 'text-amber-600' ?>"><?= htmlspecialchars(ucfirst((string) ($booking['payment_status'] ?? 'pending'))) ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Booking status</p>
                        <p class="mt-2 text-lg font-bold <?= $isPaid ? 'text-emerald-700' : 'text-amber-600' ?>"><?= htmlspecialchars(ucfirst((string) ($booking['status'] ?? 'pending'))) ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Update email</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= $notificationEmail !== '' ? htmlspecialchars($notificationEmail) : 'Dashboard only' ?></p>
                    </div>
                    <div class="rounded-2xl bg-slate-50 p-4">
                        <p class="text-sm text-slate-500">Route source</p>
                        <p class="mt-2 text-lg font-bold text-slate-950"><?= htmlspecialchars(ucfirst((string) ($booking['route_source'] ?? 'calculated'))) ?></p>
                    </div>
                </div>

                <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4">
                    <p class="text-sm text-slate-500">Confirmation message</p>
                    <p class="mt-2 text-sm leading-7 text-slate-700"><?= htmlspecialchars($booking['confirmation_message'] ?: 'Your booking was recorded successfully.') ?></p>
                </div>

                <div class="mt-6 flex flex-wrap gap-3">
                    <?php if (!$isPaid && !$reservationReleased): ?>
                        <a href="<?= htmlspecialchars(route_url('checkout', ['reference' => $booking['booking_reference']])) ?>" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white">Pay Now</a>
                    <?php else: ?>
                        <?php if ($isPaid): ?>
                            <a href="<?= htmlspecialchars(route_url('receipt', ['reference' => $booking['booking_reference']])) ?>" class="rounded-2xl bg-brand-600 px-5 py-3 text-sm font-semibold text-white">View receipt</a>
                            <a href="<?= htmlspecialchars(route_url('download-receipt', ['reference' => $booking['booking_reference']])) ?>" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white">Download receipt</a>
                        <?php endif; ?>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars(route_url('dashboard')) ?>" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700">Back to dashboard</a>
                    <a href="<?= htmlspecialchars(route_url('tours')) ?>" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700">Search more trips</a>
                </div>
            </div>

            <div class="rounded-[32px] border border-slate-200 bg-slate-950 p-6 text-white shadow-soft">
                <p class="text-sm font-medium text-slate-300">Confirmation record</p>
                <div class="mt-6 space-y-4">
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <span class="text-slate-300">Booking reference</span>
                        <span class="font-semibold"><?= htmlspecialchars($booking['booking_reference']) ?></span>
                    </div>
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <span class="text-slate-300">Created at</span>
                        <span class="font-semibold"><?= htmlspecialchars($booking['created_at']) ?></span>
                    </div>
                    <div class="flex items-center justify-between gap-4 text-sm">
                        <span class="text-slate-300">Email delivery</span>
                        <span class="font-semibold"><?= htmlspecialchars($emailStatusLabel) ?></span>
                    </div>
                    <?php if (!empty($booking['confirmation_sent_at'])): ?>
                        <div class="flex items-center justify-between gap-4 text-sm">
                            <span class="text-slate-300">Confirmation sent</span>
                            <span class="font-semibold"><?= htmlspecialchars($booking['confirmation_sent_at']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="border-t border-white/10 pt-4">
                        <div class="flex items-center justify-between">
                            <span class="text-base font-medium text-slate-300">Booking total</span>
                            <span class="text-3xl font-bold"><?= htmlspecialchars(format_money($booking['total_amount'])) ?></span>
                        </div>
                    </div>
                </div>

                <?php if ($isPaid): ?>
                    <div class="mt-8 rounded-[28px] bg-white/10 p-5">
                        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-300">Payment Successful</p>
                        <div class="mt-4 space-y-3 text-sm">
                            <div class="flex items-center justify-between gap-4">
                                <span class="text-slate-300">Payment reference</span>
                                <span class="font-semibold"><?= htmlspecialchars($booking['payment_reference'] ?? 'n/a') ?></span>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <span class="text-slate-300">Payment date</span>
                                <span class="font-semibold"><?= htmlspecialchars($booking['paid_at'] ?? 'n/a') ?></span>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <span class="text-slate-300">Receipt access</span>
                                <div class="flex items-center gap-3">
                                    <a href="<?= htmlspecialchars(route_url('receipt', ['reference' => $booking['booking_reference']])) ?>" class="font-semibold text-emerald-300">View</a>
                                    <a href="<?= htmlspecialchars(route_url('download-receipt', ['reference' => $booking['booking_reference']])) ?>" class="font-semibold text-emerald-300">Download</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="mt-8 rounded-[28px] border <?= $reservationReleased ? 'border-red-400/30 bg-red-400/10 text-red-100' : 'border-amber-400/30 bg-amber-400/10 text-amber-100' ?> p-5 text-sm">
                        <?= $reservationReleased ? 'This booking no longer has an active seat hold. Please start a new booking if you still want to travel on this trip.' : 'Payment is still pending. Once payment is successful, TripNaija will confirm this booking, email your final trip details, and unlock receipt download.' ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
