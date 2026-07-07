<?php if (!empty($message)): ?><div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<section class="rounded-[32px] bg-white p-6 shadow-soft">
    <p class="text-sm text-slate-500">Payment records</p>
    <h2 class="mt-1 text-2xl font-bold text-slate-950">Simulated payment transactions</h2>
    <div class="mt-6 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Reference</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Customer</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Route</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Method</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Channel</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td class="px-4 py-4">
                            <p class="font-medium text-slate-950"><?= htmlspecialchars($payment['reference']) ?></p>
                            <p class="text-sm text-slate-500"><?= htmlspecialchars($payment['booking_reference']) ?></p>
                        </td>
                        <td class="px-4 py-4 text-sm text-slate-600">
                            <?= htmlspecialchars($payment['payer_name'] ?: $payment['fullname']) ?><br>
                            <?= htmlspecialchars($payment['payer_email'] ?: $payment['email']) ?>
                        </td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($payment['departure']) ?> to <?= htmlspecialchars($payment['destination']) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars(ucfirst($payment['provider'])) ?></td>
                        <td class="px-4 py-4 text-sm font-semibold text-slate-900"><?= htmlspecialchars(format_money(((float) $payment['amount']) / 100)) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($payment['status']) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($payment['channel'] ?: 'n/a') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
