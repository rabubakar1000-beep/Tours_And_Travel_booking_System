<?php
$notifications = $notifications ?? [];
$unreadCount = (int) ($unreadCount ?? 0);
$typeStyles = [
    'booking_success' => ['badge' => 'bg-brand-100 text-brand-700', 'accent' => 'border-brand-200'],
    'booking_update' => ['badge' => 'bg-slate-100 text-slate-700', 'accent' => 'border-slate-200'],
    'payment_success' => ['badge' => 'bg-emerald-100 text-emerald-700', 'accent' => 'border-emerald-200'],
    'payment_pending' => ['badge' => 'bg-amber-100 text-amber-700', 'accent' => 'border-amber-200'],
    'payment_failed' => ['badge' => 'bg-red-100 text-red-700', 'accent' => 'border-red-200'],
    'booking_cancelled' => ['badge' => 'bg-slate-100 text-slate-700', 'accent' => 'border-slate-200'],
];
?>
<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Notifications</p>
            <h1 class="mt-3 text-4xl font-bold text-slate-950">Your booking alerts and payment updates</h1>
            <p class="mt-4 max-w-2xl text-sm leading-7 text-slate-600">Keep track of important booking activity from the same dashboard you use for receipts, payments, and trip confirmations.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="<?= htmlspecialchars(route_url('dashboard')) ?>" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700">Back to dashboard</a>
            <?php if ($unreadCount > 0): ?>
                <form method="POST" action="<?= htmlspecialchars(route_url('notification-mark-all-read')) ?>">
                    <input type="hidden" name="form_token" value="<?= htmlspecialchars($token ?? '') ?>">
                    <button type="submit" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white">Mark all as read</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="mt-8 grid gap-4 md:grid-cols-3">
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm text-slate-500">Unread notifications</p>
            <p class="mt-4 text-4xl font-bold text-slate-950"><?= $unreadCount ?></p>
        </div>
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm text-slate-500">Total loaded</p>
            <p class="mt-4 text-4xl font-bold text-slate-950"><?= count($notifications) ?></p>
        </div>
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm text-slate-500">Status</p>
            <p class="mt-4 text-2xl font-bold text-slate-950"><?= $unreadCount > 0 ? 'Attention needed' : 'All caught up' ?></p>
        </div>
    </div>

    <div class="mt-8 overflow-hidden rounded-[32px] border border-slate-200 bg-white shadow-soft">
        <div class="border-b border-slate-200 px-6 py-5">
            <h2 class="text-2xl font-bold text-slate-950">Notification history</h2>
            <p class="mt-1 text-sm text-slate-500">Open a notification to mark it as read and jump to the related booking or receipt.</p>
        </div>

        <?php if (empty($notifications)): ?>
            <div class="px-6 py-16 text-center">
                <p class="text-xl font-bold text-slate-950">No notifications yet</p>
                <p class="mt-3 text-sm text-slate-500">Important booking activity will appear here as soon as it happens.</p>
            </div>
        <?php else: ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $style = $typeStyles[$notification['type'] ?? ''] ?? ['badge' => 'bg-slate-100 text-slate-700', 'accent' => 'border-slate-200'];
                    $isRead = !empty($notification['is_read']);
                    ?>
                    <article class="flex flex-col gap-4 px-6 py-5 sm:flex-row sm:items-start sm:justify-between">
                        <div class="max-w-3xl">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] <?= htmlspecialchars($style['badge']) ?>"><?= htmlspecialchars(str_replace('_', ' ', ucfirst((string) $notification['type']))) ?></span>
                                <span class="text-xs font-medium uppercase tracking-[0.18em] <?= $isRead ? 'text-slate-400' : 'text-brand-700' ?>"><?= $isRead ? 'Read' : 'Unread' ?></span>
                            </div>
                            <h3 class="mt-3 text-xl font-bold text-slate-950"><?= htmlspecialchars($notification['title']) ?></h3>
                            <p class="mt-2 text-sm leading-7 text-slate-600"><?= htmlspecialchars($notification['message']) ?></p>
                            <p class="mt-3 text-xs text-slate-400"><?= htmlspecialchars($notification['created_at']) ?></p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="<?= htmlspecialchars(route_url('notification-open', ['id' => (int) $notification['id']])) ?>" class="inline-flex items-center rounded-2xl border <?= htmlspecialchars($style['accent']) ?> bg-white px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">View</a>
                            <?php if (!empty($notification['action_url'])): ?>
                                <a href="<?= htmlspecialchars($notification['action_url']) ?>" class="inline-flex items-center rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white">Go to item</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
