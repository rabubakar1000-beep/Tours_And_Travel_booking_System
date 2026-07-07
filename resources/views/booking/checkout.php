<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <?php
    $allowedLeavingTimes = $leavingTimes ?? [];
    $seatLabel = trim((string) ($booking['seat_number'] ?? '')) !== '' ? (string) $booking['seat_number'] : 'Released';
    $selectedName = old_input('fullname', (string) ($booking['fullname'] ?? ''));
    $selectedEmail = old_input('email', (string) ($booking['notification_email'] ?: $booking['email']));
    $departureTimeInput = old_input('departure_time', (string) ($booking['departure_time'] ?? ''));
    $returnTimeLabel = trim((string) ($booking['return_time'] ?? '')) !== '' ? (string) $booking['return_time'] : 'To be selected';
    $departureAmountLabel = format_money((float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0));
    $returnAmountLabel = format_money((float) ($booking['return_amount'] ?? 0));
    $fareBreakdownLabel = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'))
        ? 'Departure: ' . $departureAmountLabel . ' | Return: ' . $returnAmountLabel
        : 'Departure: ' . $departureAmountLabel;
    $selectedDepartureTime = in_array($departureTimeInput, $allowedLeavingTimes, true)
        ? $departureTimeInput
        : (in_array((string) ($booking['departure_time'] ?? ''), $allowedLeavingTimes, true) ? (string) $booking['departure_time'] : '');
    $departureTimeDisplay = $selectedDepartureTime !== '' ? $selectedDepartureTime : 'To be selected';
    $tripTypeLabel = booking_trip_type_label((string) ($booking['trip_type'] ?? 'one_way'));
    $departureDateLabel = format_booking_date((string) ($booking['date'] ?? ''));
    $returnDateLabel = format_booking_date((string) ($booking['return_date'] ?? ''));
    $isRoundTrip = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'));
    ?>
    <div class="grid gap-8 xl:grid-cols-[1fr_0.9fr]">
        <div class="rounded-[32px] border border-slate-200 bg-white p-8 shadow-soft">
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Checkout</p>
            <h1 class="mt-3 text-4xl font-bold text-slate-950">Complete payment for your trip</h1>
            <p class="mt-4 text-sm leading-7 text-slate-600">
                <?= !empty($paystackConfigured) ? 'Paystack will open a secure payment page and TripNaija will confirm your booking only after successful verification.' : 'Paystack keys are not configured on this environment yet, so the local sandbox payment flow is available for testing the full booking journey.' ?>
            </p>

            <?php if (!empty($message)): ?>
                <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars(route_url('pay-booking')) ?>" class="mt-8 space-y-5">
                <input type="hidden" name="booking_reference" value="<?= htmlspecialchars($booking['booking_reference']) ?>">
                <input type="hidden" name="form_token" value="<?= htmlspecialchars($token ?? '') ?>">
                <input type="hidden" name="payment_method" value="<?= !empty($paystackConfigured) ? 'paystack' : 'simulation' ?>">

                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Traveler name</label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($selectedName) ?>" placeholder="Enter the passenger or payer full name" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($selectedEmail) ?>" placeholder="Enter the email for booking confirmation" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" required>
                    <p class="mt-2 text-xs leading-6 text-slate-500">This email receives your paid booking details and gives you receipt access after confirmation.</p>
                </div>

                <div class="rounded-[28px] border border-slate-200 bg-slate-50 p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Booking reference</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($booking['booking_reference']) ?></p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Payment status</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars(ucfirst((string) ($booking['payment_status'] ?? 'pending'))) ?></p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Departure location</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($booking['departure']) ?></p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Destination location</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($booking['destination']) ?></p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Flight distance</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars(format_distance_km((float) ($booking['distance_km'] ?? 0))) ?></p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Estimated duration</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars(format_duration_minutes((int) ($booking['duration_minutes'] ?? 0))) ?></p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Seat number</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($seatLabel) ?></p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Trip type</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($tripTypeLabel) ?></p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Departure date</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($departureDateLabel) ?></p>
                        </div>
                        <?php if ($isRoundTrip): ?>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Return date</p>
                                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($returnDateLabel) ?></p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Return time</p>
                                <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars($returnTimeLabel) ?></p>
                            </div>
                        <?php endif; ?>
                        <div>
                            <label for="departure_time" class="text-xs uppercase tracking-[0.2em] text-slate-500">Leaving time</label>
                            <select id="departure_time" name="departure_time" class="mt-2 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-950 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" required>
                                <option value="" disabled <?= $selectedDepartureTime === '' ? 'selected' : '' ?>>Select leaving time</option>
                                <?php foreach (($leavingTimes ?? []) as $leavingTime): ?>
                                    <option value="<?= htmlspecialchars($leavingTime) ?>" <?= $selectedDepartureTime === $leavingTime ? 'selected' : '' ?>><?= htmlspecialchars($leavingTime) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Fare amount</p>
                            <p class="mt-2 text-xl font-bold text-slate-950"><?= htmlspecialchars(format_money((float) ($booking['total_amount'] ?? 0))) ?></p>
                        </div>
                        <div class="<?= $isRoundTrip ? '' : 'sm:col-span-2' ?>">
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Fare breakdown</p>
                            <p class="mt-2 text-sm font-semibold leading-7 text-slate-700"><?= htmlspecialchars($fareBreakdownLabel) ?></p>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full rounded-2xl bg-slate-950 px-5 py-4 text-sm font-semibold text-white transition hover:bg-slate-800">
                    <?= !empty($paystackConfigured) ? 'Proceed to Paystack' : 'Complete sandbox payment' ?>
                </button>
            </form>
        </div>

        <div class="rounded-[32px] border border-slate-200 bg-slate-950 p-8 text-white shadow-soft">
            <p class="text-sm font-medium text-slate-300">Booking summary</p>
            <h2 class="mt-2 text-3xl font-bold"><?= htmlspecialchars($booking['booking_reference']) ?></h2>

                <div class="mt-8 space-y-4">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-300">Travel package</span>
                        <span class="font-semibold"><?= htmlspecialchars($booking['title']) ?></span>
                    </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-300">Route</span>
                    <span class="font-semibold"><?= htmlspecialchars($booking['departure']) ?> to <?= htmlspecialchars($booking['destination']) ?></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-300">Distance</span>
                    <span class="font-semibold"><?= htmlspecialchars(format_distance_km((float) ($booking['distance_km'] ?? 0))) ?></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-300">Duration</span>
                    <span class="font-semibold"><?= htmlspecialchars(format_duration_minutes((int) ($booking['duration_minutes'] ?? 0))) ?></span>
                </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-300">Departure date</span>
                        <span class="font-semibold"><?= htmlspecialchars($departureDateLabel) ?></span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-300">Trip type</span>
                        <span class="font-semibold"><?= htmlspecialchars($tripTypeLabel) ?></span>
                    </div>
                    <?php if ($isRoundTrip): ?>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-300">Return date</span>
                            <span class="font-semibold"><?= htmlspecialchars($returnDateLabel) ?></span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-300">Return time</span>
                            <span class="font-semibold"><?= htmlspecialchars($returnTimeLabel) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-300">Passengers</span>
                        <span class="font-semibold"><?= (int) $booking['persons'] ?></span>
                    </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-300">Seat number</span>
                    <span class="font-semibold"><?= htmlspecialchars($seatLabel) ?></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-300">Leaving time</span>
                    <span class="font-semibold"><?= htmlspecialchars($departureTimeDisplay) ?></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-300">Fare breakdown</span>
                    <span class="font-semibold"><?= htmlspecialchars($fareBreakdownLabel) ?></span>
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-300">Payment status</span>
                    <span class="font-semibold"><?= htmlspecialchars(ucfirst((string) ($booking['payment_status'] ?? 'pending'))) ?></span>
                </div>
                <div class="border-t border-white/10 pt-4">
                    <div class="flex items-center justify-between">
                        <span class="text-base font-medium text-slate-300">Total</span>
                        <span class="text-3xl font-bold"><?= htmlspecialchars(format_money($booking['total_amount'])) ?></span>
                    </div>
                </div>
            </div>

            <a href="<?= htmlspecialchars(route_url('booking-confirmation', ['reference' => $booking['booking_reference']])) ?>" class="mt-8 inline-flex rounded-2xl border border-white/20 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10">
                Back to confirmation
            </a>
        </div>
    </div>
</section>
