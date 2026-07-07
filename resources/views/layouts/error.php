<section class="mx-auto flex min-h-[70vh] max-w-3xl items-center justify-center px-4 py-20 sm:px-6">
    <div class="w-full rounded-3xl border border-slate-200 bg-white p-10 text-center shadow-sm">
        <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">TripNaija</p>
        <h1 class="mt-4 text-4xl font-bold text-slate-900"><?= htmlspecialchars((string) ($code ?? 500)) ?></h1>
        <p class="mt-4 text-base text-slate-600"><?= htmlspecialchars($message ?? 'Something went wrong.') ?></p>
        <a href="<?= htmlspecialchars(route_url('home')) ?>" class="mt-8 inline-flex rounded-full bg-brand-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">
            Back to home
        </a>
    </div>
</section>
