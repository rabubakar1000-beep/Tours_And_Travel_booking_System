<?php
$destinations = [
    ['name' => 'Lagos', 'meta' => 'Commercial gateway', 'image' => 'https://images.unsplash.com/photo-1488646953014-85cb44e25828?auto=format&fit=crop&w=1200&q=80'],
    ['name' => 'Abuja', 'meta' => 'Capital connections', 'image' => 'https://images.unsplash.com/photo-1517479149777-5f3b1511d5ad?auto=format&fit=crop&w=1200&q=80'],
    ['name' => 'Port Harcourt', 'meta' => 'Energy corridor', 'image' => 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=1200&q=80'],
];
?>
<section class="relative overflow-hidden">
    <div class="absolute inset-0">
        <img src="https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=1600&q=80" alt="TripNaija domestic flights" class="h-full w-full object-cover">
        <div class="absolute inset-0 bg-[linear-gradient(120deg,rgba(2,6,23,0.88),rgba(15,23,42,0.58),rgba(20,83,45,0.35))]"></div>
    </div>
    <div class="relative mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
        <div class="grid gap-10 lg:grid-cols-[1.08fr_0.92fr] lg:items-end">
            <div class="max-w-3xl">
                <span class="inline-flex rounded-full border border-white/15 bg-white/10 px-4 py-2 text-sm font-medium text-white/90 backdrop-blur">Automatic fares. Nigerian route search. Instant booking confirmation.</span>
                <h1 class="mt-6 text-4xl font-bold leading-tight text-white sm:text-5xl lg:text-6xl">Search and book flights across Nigeria with automatic fare calculation.</h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-slate-200">TripNaija now calculates transport fares from direct flight distance, supports states, major cities, and airports nationwide, and keeps every booking, seat, and receipt accessible from your dashboard.</p>
                <div class="mt-8 flex flex-wrap gap-4">
                    <a href="<?= htmlspecialchars(route_url('tours')) ?>" class="rounded-2xl bg-white px-6 py-3 text-sm font-semibold text-slate-950 transition hover:bg-slate-100">Browse trips</a>
                    <a href="<?= htmlspecialchars(route_url('register')) ?>" class="rounded-2xl border border-white/25 bg-white/10 px-6 py-3 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/20">Create account</a>
                </div>
            </div>

            <div class="rounded-[28px] border border-white/10 bg-white/95 p-5 shadow-soft backdrop-blur">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Trip search</p>
                        <h2 class="mt-1 text-2xl font-bold text-slate-950">Find a Nigerian route</h2>
                    </div>
                    <div class="rounded-2xl bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700">Live</div>
                </div>
                <form method="GET" action="<?= htmlspecialchars(base_url('index.php')) ?>" class="mt-6 grid gap-4">
                    <input type="hidden" name="page" value="tours">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Departure</label>
                            <select name="departure" data-location-role="departure" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100">
                                <option value="">Any location</option>
                                <?php foreach (($states ?? []) as $state): ?>
                                    <option value="<?= htmlspecialchars($state) ?>"><?= htmlspecialchars($state) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Destination</label>
                            <select name="destination" data-location-role="destination" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100">
                                <option value="">Any location</option>
                                <?php foreach (($states ?? []) as $state): ?>
                                    <option value="<?= htmlspecialchars($state) ?>"><?= htmlspecialchars($state) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Travel date</label>
                            <input type="date" name="travel_date" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Min price</label>
                            <input type="number" name="min_price" min="0" step="1000" placeholder="50000" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-semibold text-slate-700">Max price</label>
                            <input type="number" name="max_price" min="0" step="1000" placeholder="150000" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100">
                        </div>
                    </div>
                    <button type="submit" class="rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">Search trips</button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
    <div class="grid gap-5 md:grid-cols-3">
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm font-medium text-slate-500">Search</p>
            <h3 class="mt-3 text-3xl font-bold text-slate-950">Nigeria-wide route matching</h3>
            <p class="mt-3 text-sm leading-7 text-slate-600">Travelers can search routes and then calculate fares automatically from flight distance before confirming the trip.</p>
        </div>
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm font-medium text-slate-500">Booking</p>
            <h3 class="mt-3 text-3xl font-bold text-slate-950">Instant confirmation flow</h3>
            <p class="mt-3 text-sm leading-7 text-slate-600">Every successful booking generates a unique reference number, saves the selected route and seat, and exposes a payment-ready confirmation screen.</p>
        </div>
        <div class="rounded-[28px] border border-slate-200 bg-white p-6 shadow-soft">
            <p class="text-sm font-medium text-slate-500">Payment</p>
            <h3 class="mt-3 text-3xl font-bold text-slate-950">Paystack-ready checkout</h3>
            <p class="mt-3 text-sm leading-7 text-slate-600">TripNaija verifies successful payment before confirming the booking and unlocking email confirmation plus receipt download.</p>
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Featured flights</p>
            <h2 class="mt-3 text-3xl font-bold text-slate-950">Travel packages riders can book right now</h2>
        </div>
        <a href="<?= htmlspecialchars(route_url('tours')) ?>" class="rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:text-brand-700">See all trips</a>
    </div>
    <div class="mt-8 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($tours as $tour): ?>
            <article class="overflow-hidden rounded-[28px] border border-slate-200 bg-white shadow-soft">
                <img src="<?= htmlspecialchars($tour['image']) ?>" alt="<?= htmlspecialchars($tour['title']) ?>" class="h-60 w-full object-cover">
                <div class="p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-brand-600"><?= htmlspecialchars($tour['departure']) ?> to <?= htmlspecialchars($tour['destination']) ?></p>
                            <h3 class="mt-1 text-2xl font-bold text-slate-950"><?= htmlspecialchars($tour['title']) ?></h3>
                        </div>
                        <div class="rounded-2xl bg-slate-950 px-4 py-3 text-right text-white">
                            <p class="text-xs uppercase tracking-wide text-slate-300">Sample fare</p>
                            <p class="text-lg font-bold"><?= htmlspecialchars((float) ($tour['price'] ?? 0) > 0 ? format_money($tour['price']) : 'Live fare') ?></p>
                        </div>
                    </div>
                    <p class="mt-4 text-sm text-slate-500">Travel date: <?= htmlspecialchars($tour['travel_date']) ?></p>
                    <p class="mt-4 text-sm leading-7 text-slate-600"><?= htmlspecialchars($tour['description']) ?></p>
                    <div class="mt-6 flex items-center justify-between">
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Live fare enabled</span>
                        <a href="<?= htmlspecialchars(route_url('tour-details', ['id' => $tour['id']])) ?>" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Book this trip</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
    <div class="rounded-[32px] bg-slate-950 px-6 py-8 text-white shadow-soft sm:px-8 lg:px-10">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-sky-300">Popular destinations</p>
                <h2 class="mt-3 text-3xl font-bold">Domestic demand starts with the right routes</h2>
            </div>
            <p class="max-w-xl text-sm leading-7 text-slate-300">The booking flow now stays consistent from search to dashboard confirmation, so travelers can move through the system without guesswork.</p>
        </div>
        <div class="mt-8 grid gap-6 lg:grid-cols-3">
            <?php foreach ($destinations as $destination): ?>
                <div class="overflow-hidden rounded-[28px] bg-white/5">
                    <img src="<?= htmlspecialchars($destination['image']) ?>" alt="<?= htmlspecialchars($destination['name']) ?>" class="h-64 w-full object-cover">
                    <div class="p-5">
                        <p class="text-sm text-sky-300"><?= htmlspecialchars($destination['meta']) ?></p>
                        <h3 class="mt-2 text-2xl font-bold"><?= htmlspecialchars($destination['name']) ?></h3>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
