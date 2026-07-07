<section class="relative isolate overflow-hidden py-16 sm:py-24">
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-50 via-white to-emerald-50"></div>
    <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1.1fr_0.9fr] lg:px-8">
        <div class="flex flex-col justify-center">
            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Welcome back</p>
            <h1 class="mt-4 text-4xl font-bold text-slate-900 sm:text-5xl">Log in and keep your next adventure moving.</h1>
            <p class="mt-6 max-w-xl text-base leading-7 text-slate-600">Access your bookings, upcoming travel plans, and personal dashboard from one clean workspace.</p>
        </div>

        <div class="rounded-3xl bg-white p-8 shadow-xl shadow-brand-100/50 ring-1 ring-slate-200 sm:p-10">
            <h2 class="text-2xl font-bold text-slate-900">Login to TripNaija</h2>
            <p class="mt-2 text-sm text-slate-500">Use the email and password linked to your account.</p>

            <?php if (!empty($error)): ?>
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars(route_url('login')) ?>" class="mt-8 space-y-5">
                <input type="hidden" name="form_token" value="<?= htmlspecialchars($token ?? '') ?>">
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email Address</label>
                    <input id="email" type="email" name="email" value="<?= htmlspecialchars(old_input('email')) ?>" placeholder="you@example.com" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" required>
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                    <input id="password" type="password" name="password" placeholder="Enter your password" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" required>
                </div>
                <div class="flex items-center justify-between gap-4 text-sm">
                    <p class="text-slate-500">Need help accessing your account?</p>
                    <a href="<?= htmlspecialchars(route_url('forgot-password')) ?>" class="font-semibold text-brand-700 hover:text-brand-800">Forgot Password?</a>
                </div>
                <button type="submit" class="w-full rounded-2xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">Login</button>
            </form>

            <p class="mt-6 text-sm text-slate-600">
                New to TripNaija?
                <a href="<?= htmlspecialchars(route_url('register')) ?>" class="font-semibold text-brand-700 hover:text-brand-800">Create an account</a>
            </p>
        </div>
    </div>
</section>
