<?php
$pageTitle = isset($title) ? $title . ' | ' . APP_NAME : APP_NAME;
$currentPage = $_GET['page'] ?? 'admin-dashboard';
$adminNav = [
    'admin-dashboard' => 'Overview',
    'admin-tours' => 'Flights',
    'admin-bookings' => 'Bookings',
    'admin-users' => 'Users',
    'admin-payments' => 'Payments',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-900">
    <div class="flex min-h-screen">
        <aside class="hidden w-72 shrink-0 border-r border-slate-200 bg-slate-950 text-slate-100 lg:flex lg:flex-col">
            <div class="border-b border-white/10 px-6 py-6">
                <a href="<?= htmlspecialchars(route_url('admin-dashboard')) ?>" class="flex items-center gap-3">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-lg font-bold text-slate-950">T</span>
                    <div>
                        <p class="text-lg font-bold">TripNaija Admin</p>
                        <p class="text-xs text-slate-400">Travel operations center</p>
                    </div>
                </a>
            </div>
            <nav class="flex-1 space-y-1 px-4 py-6">
                <?php foreach ($adminNav as $page => $label): ?>
                    <a href="<?= htmlspecialchars(route_url($page)) ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium <?= $currentPage === $page ? 'bg-white text-slate-950' : 'text-slate-300 hover:bg-white/10 hover:text-white' ?>"><?= htmlspecialchars($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="border-t border-white/10 p-4">
                <a href="<?= htmlspecialchars(route_url('home')) ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-300 hover:bg-white/10">Back to site</a>
                <a href="<?= htmlspecialchars(base_url('logout.php')) ?>" class="mt-2 block rounded-2xl bg-white px-4 py-3 text-center text-sm font-semibold text-slate-950">Logout</a>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Admin Workspace</p>
                        <h1 class="text-2xl font-bold text-slate-950"><?= htmlspecialchars($title ?? 'Admin') ?></h1>
                    </div>
                    <div class="rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-700">
                        <?= htmlspecialchars(current_user()['fullname'] ?? 'Admin') ?>
                    </div>
                </div>
            </header>
            <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <?php require $viewFile; ?>
            </main>
        </div>
    </div>
</body>
</html>
