<?php $stats = $stats ?? []; ?>
<?php if (!empty($message)): ?><div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<section class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-[28px] bg-white p-6 shadow-soft">
        <p class="text-sm text-slate-500">Revenue</p>
        <p class="mt-4 text-4xl font-bold text-slate-950"><?= htmlspecialchars(format_money($stats['revenue'] ?? 0)) ?></p>
    </div>
    <div class="rounded-[28px] bg-white p-6 shadow-soft">
        <p class="text-sm text-slate-500">Total bookings</p>
        <p class="mt-4 text-4xl font-bold text-slate-950"><?= (int) ($stats['total_bookings'] ?? 0) ?></p>
    </div>
    <div class="rounded-[28px] bg-white p-6 shadow-soft">
        <p class="text-sm text-slate-500">Packages</p>
        <p class="mt-4 text-4xl font-bold text-slate-950"><?= (int) ($stats['total_tours'] ?? 0) ?></p>
    </div>
    <div class="rounded-[28px] bg-white p-6 shadow-soft">
        <p class="text-sm text-slate-500">Users</p>
        <p class="mt-4 text-4xl font-bold text-slate-950"><?= (int) ($stats['total_users'] ?? 0) ?></p>
    </div>
</section>

<section class="mt-8 grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
    <div class="rounded-[32px] bg-white p-6 shadow-soft">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-slate-500">Recent bookings</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-950">Operations feed</h2>
            </div>
            <a href="<?= htmlspecialchars(route_url('admin-bookings')) ?>" class="text-sm font-semibold text-brand-700">View all</a>
        </div>
        <div class="mt-6 space-y-4">
            <?php foreach ($recentBookings as $booking): ?>
                <div class="flex items-start justify-between gap-4 rounded-2xl border border-slate-200 p-4">
                    <div>
                        <p class="font-semibold text-slate-950"><?= htmlspecialchars($booking['fullname']) ?> booked <?= htmlspecialchars($booking['title']) ?></p>
                        <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($booking['booking_reference']) ?> | <?= htmlspecialchars($booking['date']) ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold text-slate-900"><?= htmlspecialchars(format_money($booking['total_amount'])) ?></p>
                        <p class="mt-1 text-xs uppercase tracking-wide text-slate-500"><?= htmlspecialchars($booking['payment_status']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="rounded-[32px] bg-white p-6 shadow-soft">
        <p class="text-sm text-slate-500">Business snapshot</p>
        <h2 class="mt-1 text-2xl font-bold text-slate-950">System health</h2>
        <div class="mt-6 grid gap-4">
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Pending bookings</p>
                <p class="mt-2 text-3xl font-bold text-slate-950"><?= (int) ($stats['pending_bookings'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Paid bookings</p>
                <p class="mt-2 text-3xl font-bold text-slate-950"><?= (int) ($stats['paid_bookings'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Payments logged</p>
                <p class="mt-2 text-3xl font-bold text-slate-950"><?= (int) ($stats['total_payments'] ?? 0) ?></p>
            </div>
            <div class="rounded-2xl bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Admins</p>
                <p class="mt-2 text-3xl font-bold text-slate-950"><?= (int) ($stats['admins'] ?? 0) ?></p>
            </div>
        </div>
    </div>
</section>
