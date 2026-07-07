<section class="relative isolate overflow-hidden py-16 sm:py-24">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top,_rgba(29,78,216,0.14),_transparent_28%),radial-gradient(circle_at_right,_rgba(16,185,129,0.10),_transparent_24%),linear-gradient(135deg,#f8fafc,#ffffff,#f0fdf4)]"></div>
    <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.9fr_1.1fr] lg:px-8">
        <div class="flex flex-col justify-center">
            <div class="inline-flex h-14 w-14 items-center justify-center rounded-3xl bg-slate-950 shadow-soft">
                <?= tripnaija_logo_markup(54) ?>
            </div>
            <p class="mt-6 text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Password recovery</p>
            <h1 class="mt-4 text-4xl font-bold text-slate-950 sm:text-5xl">Reset your TripNaija password securely.</h1>
            <p class="mt-6 max-w-xl text-base leading-8 text-slate-600">Enter the email attached to your account and we'll send a time-limited reset link if that address exists in the system.</p>
        </div>

        <div class="rounded-[36px] border border-white/70 bg-white p-8 shadow-soft ring-1 ring-slate-200 sm:p-10">
            <div class="flex items-center gap-4">
                <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-950">
                    <?= tripnaija_logo_markup(40) ?>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-slate-950">Forgot Password?</h2>
                    <p class="mt-1 text-sm text-slate-500">We'll help you get back in.</p>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if (!empty($resetLink)): ?>
                <div class="mt-4 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-4 text-sm text-brand-800">
                    <p class="font-semibold">Reset link for local testing</p>
                    <p class="mt-2 leading-6">Open this link to continue the reset flow:</p>
                    <a href="<?= htmlspecialchars($resetLink) ?>" class="mt-3 inline-flex break-all rounded-xl bg-white px-3 py-2 font-semibold text-brand-700 underline underline-offset-4"><?= htmlspecialchars($resetLinkLabel ?? $resetLink) ?></a>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars(route_url('forgot-password')) ?>" class="mt-8 space-y-5">
                <input type="hidden" name="form_token" value="<?= htmlspecialchars($token ?? '') ?>">
                <div>
                    <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email Address</label>
                    <input id="email" type="email" name="email" value="<?= htmlspecialchars(old_input('email')) ?>" placeholder="you@example.com" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" required>
                    <p class="mt-2 text-xs leading-6 text-slate-500">If the email exists, we'll send a reset link that expires in <?= (int) PASSWORD_RESET_TOKEN_MINUTES ?> minutes.</p>
                </div>
                <button type="submit" class="w-full rounded-2xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">Send reset link</button>
            </form>

            <p class="mt-6 text-sm text-slate-600">
                Remembered your password?
                <a href="<?= htmlspecialchars(route_url('login')) ?>" class="font-semibold text-brand-700 hover:text-brand-800">Back to login</a>
            </p>
        </div>
    </div>
</section>
