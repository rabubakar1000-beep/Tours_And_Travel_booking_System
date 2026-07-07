<?php if (!empty($message)): ?><div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<section class="rounded-[32px] bg-white p-6 shadow-soft">
    <p class="text-sm text-slate-500">Booking operations</p>
    <h2 class="mt-1 text-2xl font-bold text-slate-950">All bookings</h2>
    <div class="mt-6 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Reference</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Customer</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Flight</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Route</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Seat</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Payment</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($bookings as $booking): ?>
                    <?php $seatLabel = trim((string) ($booking['seat_number'] ?? '')) !== '' ? (string) $booking['seat_number'] : (booking_status_releases_seat((string) ($booking['status'] ?? '')) ? 'Released' : 'Awaiting assignment'); ?>
                    <tr>
                        <td class="px-4 py-4">
                            <p class="font-medium text-slate-950"><?= htmlspecialchars($booking['booking_reference']) ?></p>
                            <p class="text-sm text-slate-500"><?= htmlspecialchars($booking['date']) ?></p>
                        </td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($booking['fullname']) ?><br><?= htmlspecialchars($booking['email']) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($booking['title']) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($booking['departure']) ?> to <?= htmlspecialchars($booking['destination']) ?></td>
                        <td class="px-4 py-4 text-sm font-semibold text-slate-900">
                            <?= htmlspecialchars(format_money($booking['total_amount'])) ?>
                            <?php if (!empty($booking['distance_km'])): ?>
                                <p class="mt-1 text-xs font-normal text-slate-500"><?= htmlspecialchars(format_distance_km((float) $booking['distance_km'])) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($seatLabel) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($booking['payment_status']) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($booking['status']) ?></td>
                        <td class="px-4 py-4">
                            <form method="POST" action="<?= htmlspecialchars(route_url('admin-booking-status')) ?>" class="flex flex-wrap items-center gap-2">
                                <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
                                <select name="status" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                    <?php foreach (['pending', 'paid', 'confirmed', 'cancelled', 'completed', 'expired', 'payment_failed'] as $status): ?>
                                        <option value="<?= htmlspecialchars($status) ?>" <?= $booking['status'] === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="rounded-xl bg-slate-950 px-4 py-2 text-sm font-medium text-white">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
