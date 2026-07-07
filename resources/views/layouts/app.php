<?php
$pageTitle = isset($title) ? $title . ' | ' . APP_NAME : APP_NAME;
$currentPage = $_GET['page'] ?? 'home';
$authUser = current_user();
$notificationCount = $authUser ? current_user_unread_notification_count() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#2563eb',
                            600: '#1d4ed8',
                            700: '#1e40af'
                        },
                        emeraldx: {
                            500: '#10b981',
                            600: '#059669'
                        }
                    },
                    boxShadow: {
                        soft: '0 20px 45px rgba(15, 23, 42, 0.08)'
                    }
                }
            }
        };
    </script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="min-h-screen bg-[radial-gradient(circle_at_top,_rgba(37,99,235,0.10),_transparent_28%),radial-gradient(circle_at_right,_rgba(16,185,129,0.08),_transparent_22%)]">
        <header class="sticky top-0 z-40 border-b border-white/70 bg-white/80 backdrop-blur-xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <a href="<?= htmlspecialchars(route_url('home')) ?>" class="flex items-center gap-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center overflow-hidden rounded-2xl shadow-soft">
                        <?= tripnaija_logo_markup(44) ?>
                    </span>
                    <div>
                        <p class="text-lg font-bold text-slate-950">TripNaija</p>
                        <p class="text-xs text-slate-500">Tours and travel booking system</p>
                    </div>
                </a>

                <button id="menuButton" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 lg:hidden">
                    Menu
                </button>

                <nav id="mainNav" class="hidden items-center gap-2 lg:flex">
                    <a href="<?= htmlspecialchars(route_url('home')) ?>" class="rounded-xl px-4 py-2 text-sm font-medium <?= $currentPage === 'home' ? 'bg-slate-950 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">Home</a>
                    <a href="<?= htmlspecialchars(route_url('tours')) ?>" class="rounded-xl px-4 py-2 text-sm font-medium <?= in_array($currentPage, ['tours', 'tour-details'], true) ? 'bg-slate-950 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">Trips</a>
                    <?php if ($authUser): ?>
                        <a href="<?= htmlspecialchars(route_url('dashboard')) ?>" class="rounded-xl px-4 py-2 text-sm font-medium <?= in_array($currentPage, ['dashboard', 'checkout', 'booking-confirmation'], true) ? 'bg-slate-950 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">My Bookings</a>
                        <a href="<?= htmlspecialchars(route_url('notifications')) ?>" class="relative inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4-5.66V4a2 2 0 0 0-4 0v1.34A6 6 0 0 0 6 11v3.2c0 .5-.2 1-.6 1.4L4 17h5"/>
                                <path d="M9 17a3 3 0 0 0 6 0"/>
                            </svg>
                            Notifications
                            <?php if ($notificationCount > 0): ?>
                                <span class="absolute -right-1 -top-1 inline-flex min-w-5 items-center justify-center rounded-full bg-brand-600 px-1.5 py-0.5 text-[10px] font-bold text-white"><?= $notificationCount > 99 ? '99+' : $notificationCount ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if (is_admin()): ?>
                            <a href="<?= htmlspecialchars(route_url('admin-dashboard')) ?>" class="rounded-xl px-4 py-2 text-sm font-medium <?= str_starts_with($currentPage, 'admin-') ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">Admin</a>
                        <?php endif; ?>
                        <span class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700"><?= htmlspecialchars($authUser['fullname']) ?></span>
                        <a href="<?= htmlspecialchars(base_url('logout.php')) ?>" class="rounded-xl bg-slate-950 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Logout</a>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars(route_url('login')) ?>" class="rounded-xl px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Login</a>
                        <a href="<?= htmlspecialchars(route_url('register')) ?>" class="rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">Register</a>
                    <?php endif; ?>
                </nav>
            </div>

            <div id="mobileNav" class="hidden border-t border-slate-200 bg-white lg:hidden">
                <div class="space-y-2 px-4 py-4 sm:px-6">
                    <a href="<?= htmlspecialchars(route_url('home')) ?>" class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">Home</a>
                    <a href="<?= htmlspecialchars(route_url('tours')) ?>" class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">Trips</a>
                    <?php if ($authUser): ?>
                        <a href="<?= htmlspecialchars(route_url('dashboard')) ?>" class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">My Bookings</a>
                        <a href="<?= htmlspecialchars(route_url('notifications')) ?>" class="flex items-center justify-between rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            <span class="flex items-center gap-2">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4-5.66V4a2 2 0 0 0-4 0v1.34A6 6 0 0 0 6 11v3.2c0 .5-.2 1-.6 1.4L4 17h5"/>
                                    <path d="M9 17a3 3 0 0 0 6 0"/>
                                </svg>
                                Notifications
                            </span>
                            <?php if ($notificationCount > 0): ?>
                                <span class="inline-flex min-w-6 items-center justify-center rounded-full bg-brand-600 px-2 py-0.5 text-[10px] font-bold text-white"><?= $notificationCount > 99 ? '99+' : $notificationCount ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if (is_admin()): ?>
                            <a href="<?= htmlspecialchars(route_url('admin-dashboard')) ?>" class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">Admin</a>
                        <?php endif; ?>
                        <div class="rounded-xl bg-slate-100 px-4 py-3 text-sm font-medium text-slate-700"><?= htmlspecialchars($authUser['fullname']) ?></div>
                        <a href="<?= htmlspecialchars(base_url('logout.php')) ?>" class="block rounded-xl bg-slate-950 px-4 py-3 text-center text-sm font-semibold text-white">Logout</a>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars(route_url('login')) ?>" class="block rounded-xl px-4 py-3 text-sm font-medium text-slate-700 hover:bg-slate-100">Login</a>
                        <a href="<?= htmlspecialchars(route_url('register')) ?>" class="block rounded-xl bg-brand-600 px-4 py-3 text-center text-sm font-semibold text-white">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <main>
            <?php require $viewFile; ?>
        </main>
    </div>

    <script src="<?= htmlspecialchars(base_url('public/assets/js/app.js')) ?>"></script>
</body>
</html>
