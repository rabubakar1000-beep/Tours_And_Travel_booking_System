<?php
$stats = $stats ?? ['total_bookings' => 0, 'active_bookings' => 0, 'total_travelers' => 0, 'total_spent' => 0];
$recentNotifications = $recentNotifications ?? [];
$notificationCount = (int) ($notificationCount ?? 0);
?>
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Traveler dashboard</p>
            <h1 class="mt-3 text-4xl font-bold text-slate-950">Welcome back, <?= htmlspecialchars($user['fullname'] ?? 'Traveler') ?></h1>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-slate-600">Your transport bookings, payment progress, seats, and receipt-ready confirmation records stay organized here across phone and desktop.</p>
        </div>
        <a href="<?= htmlspecialchars(route_url('tours')) ?>" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white">Book another trip</a>
    </div>

    <?php if (!empty($message)): ?>
        <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="mt-6 rounded-[32px] border border-slate-200 bg-[linear-gradient(135deg,#eff6ff,#ffffff,#ecfeff)] p-6 shadow-soft">
        <div class="grid gap-5 lg:grid-cols-[1.3fr_0.7fr] lg:items-center">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-700">Phone-friendly access</p>
                <h2 class="mt-3 text-3xl font-bold text-slate-950">Every booking stays in your account even when email is skipped.</h2>
                <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-600">Use this dashboard as the main traveler record for booking references, live route details, seat assignments, payment progress, and confirmation history.</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                <div class="rounded-2xl bg-white p-4">
                    <p class="text-sm text-slate-500">Mobile access</p>
                    <p class="mt-2 text-2xl font-bold text-slate-950">Enabled</p>
                </div>
                <div class="rounded-2xl bg-white p-4">
                    <p class="text-sm text-slate-500">References stored</p>
                    <p class="mt-2 text-2xl font-bold text-slate-950"><?= (int) $stats['total_bookings'] ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm text-slate-500">Total bookings</p>
            <p class="mt-4 text-4xl font-bold text-slate-950"><?= (int) $stats['total_bookings'] ?></p>
        </div>
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm text-slate-500">Active trips</p>
            <p class="mt-4 text-4xl font-bold text-slate-950"><?= (int) $stats['active_bookings'] ?></p>
        </div>
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm text-slate-500">Passengers booked</p>
            <p class="mt-4 text-4xl font-bold text-slate-950"><?= (int) $stats['total_travelers'] ?></p>
        </div>
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm text-slate-500">Total spent</p>
            <p class="mt-4 text-4xl font-bold text-slate-950"><?= htmlspecialchars(format_money($stats['total_spent'])) ?></p>
        </div>
    </div>

    <div class="mt-8 overflow-hidden rounded-[32px] border border-slate-200 bg-white shadow-soft">
        <div class="flex flex-col gap-4 border-b border-slate-200 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="text-2xl font-bold text-slate-950">Notifications</h2>
                    <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700"><?= $notificationCount ?> unread</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">Track booking, payment, and account updates from one place.</p>
            </div>
            <a href="<?= htmlspecialchars(route_url('notifications')) ?>" class="rounded-2xl border border-slate-200 bg-slate-950 px-4 py-3 text-sm font-semibold text-white">View all notifications</a>
        </div>

        <?php if (empty($recentNotifications)): ?>
            <div class="px-6 py-10 text-sm text-slate-500">You do not have any notifications yet. Booking and payment updates will appear here automatically.</div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($recentNotifications as $notification): ?>
                    <?php
                    $isRead = (int) ($notification['is_read'] ?? 0) === 1;
                    $notificationLink = route_url('notification-open', ['id' => (int) $notification['id']]);
                    $notificationDate = !empty($notification['created_at']) ? date('d M Y, h:i A', strtotime((string) $notification['created_at'])) : '';
                    ?>
                    <a href="<?= htmlspecialchars($notificationLink) ?>" class="flex items-start gap-4 px-6 py-5 transition hover:bg-slate-50">
                        <div class="mt-1 h-3 w-3 rounded-full <?= $isRead ? 'bg-slate-300' : 'bg-brand-600' ?>"></div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-slate-950"><?= htmlspecialchars($notification['title']) ?></p>
                                <span class="rounded-full bg-slate-100 px-2 py-1 text-[11px] font-semibold uppercase tracking-wide text-slate-600"><?= htmlspecialchars(str_replace('_', ' ', (string) ($notification['type'] ?? 'info'))) ?></span>
                            </div>
                            <p class="mt-1 text-sm leading-6 text-slate-600"><?= htmlspecialchars($notification['message']) ?></p>
                            <?php if ($notificationDate !== ''): ?>
                                <p class="mt-2 text-xs text-slate-400"><?= htmlspecialchars($notificationDate) ?></p>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="mt-10 overflow-hidden rounded-[32px] border border-slate-200 bg-white shadow-soft">
        <div class="border-b border-slate-200 px-6 py-5">
            <h2 class="text-2xl font-bold text-slate-950">My bookings</h2>
            <p class="mt-1 text-sm text-slate-500">Open any confirmation record, complete pending payments, or review the routes you selected.</p>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="px-6 py-14 text-center">
                <p class="text-xl font-bold text-slate-950">No bookings yet</p>
                <p class="mt-3 text-sm text-slate-500">Start with the trips page, place a booking, and your confirmation will appear here.</p>
                <a href="<?= htmlspecialchars(route_url('tours')) ?>" class="mt-6 inline-flex rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white">Browse trips</a>
            </div>
        <?php else: ?>
            <div class="grid gap-4 p-4 lg:hidden">
                <?php foreach ($bookings as $booking): ?>
                    <?php $seatLabel = trim((string) ($booking['seat_number'] ?? '')) !== '' ? (string) $booking['seat_number'] : (booking_status_releases_seat((string) ($booking['status'] ?? '')) ? 'Released' : 'Awaiting assignment'); ?>
                    <?php $leavingTimeLabel = trim((string) ($booking['departure_time'] ?? '')) !== '' ? (string) $booking['departure_time'] : 'To be selected'; ?>
                    <?php $returnTimeLabel = trim((string) ($booking['return_time'] ?? '')) !== '' ? (string) $booking['return_time'] : 'To be selected'; ?>
                    <?php $fareBreakdownLabel = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'))
                        ? 'Departure: ' . format_money((float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0)) . ' | Return: ' . format_money((float) ($booking['return_amount'] ?? 0))
                        : 'Departure: ' . format_money((float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0)); ?>
                    <?php $tripTypeLabel = booking_trip_type_label((string) ($booking['trip_type'] ?? 'one_way')); ?>
                    <?php $departureDateLabel = format_booking_date((string) ($booking['date'] ?? '')); ?>
                    <?php $returnDateLabel = format_booking_date((string) ($booking['return_date'] ?? '')); ?>
                    <?php $isRoundTrip = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way')); ?>
                    <?php $reservationReleased = booking_status_releases_seat((string) ($booking['status'] ?? '')); ?>
                    <article class="rounded-[28px] border border-slate-200 bg-slate-50 p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-lg font-bold text-slate-950"><?= htmlspecialchars($booking['title']) ?></p>
                                <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($booking['booking_reference']) ?></p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold <?= $booking['payment_status'] === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                                <?= htmlspecialchars(ucfirst($booking['payment_status'])) ?>
                            </span>
                        </div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-2xl bg-white p-4">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Route</p>
                                <p class="mt-2 text-sm font-semibold text-slate-950"><?= htmlspecialchars($booking['departure']) ?> to <?= htmlspecialchars($booking['destination']) ?></p>
                            </div>
                            <div class="rounded-2xl bg-white p-4">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Departure date</p>
                                <p class="mt-2 text-sm font-semibold text-slate-950"><?= htmlspecialchars($departureDateLabel) ?></p>
                            </div>
                            <div class="rounded-2xl bg-white p-4">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Trip type</p>
                                <p class="mt-2 text-sm font-semibold text-slate-950"><?= htmlspecialchars($tripTypeLabel) ?></p>
                            </div>
                            <?php if ($isRoundTrip): ?>
                                <div class="rounded-2xl bg-white p-4">
                                    <p class="text-xs uppercase tracking-wide text-slate-500">Return date</p>
                                    <p class="mt-2 text-sm font-semibold text-slate-950"><?= htmlspecialchars($returnDateLabel) ?></p>
                                </div>
                                <div class="rounded-2xl bg-white p-4">
                                    <p class="text-xs uppercase tracking-wide text-slate-500">Return time</p>
                                    <p class="mt-2 text-sm font-semibold text-slate-950"><?= htmlspecialchars($returnTimeLabel) ?></p>
                                </div>
                            <?php endif; ?>
                            <div class="rounded-2xl bg-white p-4 sm:col-span-2">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Fare breakdown</p>
                                <p class="mt-2 text-sm font-semibold leading-7 text-slate-950"><?= htmlspecialchars($fareBreakdownLabel) ?></p>
                            </div>
                            <div class="rounded-2xl bg-white p-4">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Seat</p>
                                <p class="mt-2 text-sm font-semibold text-slate-950"><?= htmlspecialchars($seatLabel) ?></p>
                            </div>
                            <div class="rounded-2xl bg-white p-4">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Passengers</p>
                                <p class="mt-2 text-sm font-semibold text-slate-950"><?= (int) $booking['persons'] ?></p>
                            </div>
                            <div class="rounded-2xl bg-white p-4">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Leaving time</p>
                                <p class="mt-2 text-sm font-semibold text-slate-950"><?= htmlspecialchars($leavingTimeLabel) ?></p>
                            </div>
                            <div class="rounded-2xl bg-white p-4">
                                <p class="text-xs uppercase tracking-wide text-slate-500">Amount</p>
                                <p class="mt-2 text-sm font-semibold text-slate-950"><?= htmlspecialchars(format_money($booking['total_amount'])) ?></p>
                            </div>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-3">
                            <a href="<?= htmlspecialchars(route_url('booking-confirmation', ['reference' => $booking['booking_reference']])) ?>" class="rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white">View confirmation</a>
                            <?php if ($booking['payment_status'] !== 'paid' && !$reservationReleased): ?>
                                <a href="<?= htmlspecialchars(route_url('checkout', ['reference' => $booking['booking_reference']])) ?>" class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700">Pay now</a>
                            <?php else: ?>
                                <?php if ($booking['payment_status'] === 'paid'): ?>
                                    <a href="<?= htmlspecialchars(route_url('download-receipt', ['reference' => $booking['booking_reference']])) ?>" class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">Download receipt</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Booking</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Route</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Departure date</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Passengers</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Amount</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Payment</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <?php foreach ($bookings as $booking): ?>
                            <?php $seatLabel = trim((string) ($booking['seat_number'] ?? '')) !== '' ? (string) $booking['seat_number'] : (booking_status_releases_seat((string) ($booking['status'] ?? '')) ? 'Released' : 'Awaiting assignment'); ?>
                            <?php $leavingTimeLabel = trim((string) ($booking['departure_time'] ?? '')) !== '' ? (string) $booking['departure_time'] : 'To be selected'; ?>
                            <?php $returnTimeLabel = trim((string) ($booking['return_time'] ?? '')) !== '' ? (string) $booking['return_time'] : 'To be selected'; ?>
                            <?php $fareBreakdownLabel = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way'))
                                ? 'Departure: ' . format_money((float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0)) . ' | Return: ' . format_money((float) ($booking['return_amount'] ?? 0))
                                : 'Departure: ' . format_money((float) ($booking['departure_amount'] ?? $booking['price_per_seat'] ?? 0)); ?>
                            <?php $tripTypeLabel = booking_trip_type_label((string) ($booking['trip_type'] ?? 'one_way')); ?>
                            <?php $departureDateLabel = format_booking_date((string) ($booking['date'] ?? '')); ?>
                            <?php $returnDateLabel = format_booking_date((string) ($booking['return_date'] ?? '')); ?>
                            <?php $isRoundTrip = booking_is_round_trip((string) ($booking['trip_type'] ?? 'one_way')); ?>
                            <?php $reservationReleased = booking_status_releases_seat((string) ($booking['status'] ?? '')); ?>
                            <tr>
                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-950"><?= htmlspecialchars($booking['title']) ?></p>
                                    <p class="text-sm text-slate-500"><?= htmlspecialchars($booking['booking_reference']) ?></p>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-600"><?= htmlspecialchars($booking['departure']) ?> to <?= htmlspecialchars($booking['destination']) ?></td>
                                <td class="px-6 py-4 text-sm text-slate-600"><?= htmlspecialchars($departureDateLabel) ?><?php if ($isRoundTrip): ?><p class="mt-1 text-xs text-slate-500">Return <?= htmlspecialchars($returnDateLabel) ?></p><p class="mt-1 text-xs text-slate-500">Return time <?= htmlspecialchars($returnTimeLabel) ?></p><?php endif; ?><p class="mt-1 text-xs text-slate-500">Fare <?= htmlspecialchars($fareBreakdownLabel) ?></p></td>
                                <td class="px-6 py-4 text-sm text-slate-600"><?= (int) $booking['persons'] ?><p class="mt-1 text-xs text-slate-500">Trip <?= htmlspecialchars($tripTypeLabel) ?></p><p class="mt-1 text-xs text-slate-500">Seat <?= htmlspecialchars($seatLabel) ?></p><p class="mt-1 text-xs text-slate-500">Leaving <?= htmlspecialchars($leavingTimeLabel) ?></p></td>
                                <td class="px-6 py-4 text-sm font-semibold text-slate-900"><?= htmlspecialchars(format_money($booking['total_amount'])) ?></td>
                                <td class="px-6 py-4 text-sm">
                                    <span class="rounded-full px-3 py-1 text-xs font-semibold <?= $booking['payment_status'] === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                                        <?= htmlspecialchars(ucfirst($booking['payment_status'])) ?>
                                    </span>
                                    <?php if (!empty($booking['payment_reference'])): ?>
                                        <p class="mt-2 text-xs text-slate-500"><?= htmlspecialchars($booking['payment_reference']) ?></p>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <div class="flex flex-col gap-2">
                                        <a href="<?= htmlspecialchars(route_url('booking-confirmation', ['reference' => $booking['booking_reference']])) ?>" class="font-semibold text-brand-700 hover:text-brand-800">View confirmation</a>
                                        <?php if ($booking['payment_status'] !== 'paid' && !$reservationReleased): ?>
                                        <a href="<?= htmlspecialchars(route_url('checkout', ['reference' => $booking['booking_reference']])) ?>" class="font-semibold text-slate-700 hover:text-slate-900">Pay now</a>
                                        <?php else: ?>
                                            <?php if ($booking['payment_status'] === 'paid'): ?>
                                                <a href="<?= htmlspecialchars(route_url('download-receipt', ['reference' => $booking['booking_reference']])) ?>" class="font-medium text-emerald-700">Receipt</a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
