<section class="relative isolate overflow-hidden py-16 sm:py-24">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top,_rgba(29,78,216,0.14),_transparent_28%),radial-gradient(circle_at_right,_rgba(16,185,129,0.10),_transparent_24%),linear-gradient(135deg,#f8fafc,#ffffff,#eff6ff)]"></div>
    <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.95fr_1.05fr] lg:px-8">
        <div class="flex flex-col justify-center">
            <div class="inline-flex h-14 w-14 items-center justify-center rounded-3xl bg-slate-950 shadow-soft">
                <?= tripnaija_logo_markup(54) ?>
            </div>
            <p class="mt-6 text-sm font-semibold uppercase tracking-[0.2em] text-brand-600">Secure reset</p>
            <h1 class="mt-4 text-4xl font-bold text-slate-950 sm:text-5xl">Create a new password for your account.</h1>
            <p class="mt-6 max-w-xl text-base leading-8 text-slate-600">Your reset link has been verified. Choose a new password that's strong, memorable, and not used anywhere else.</p>
        </div>

        <div class="rounded-[36px] border border-white/70 bg-white p-8 shadow-soft ring-1 ring-slate-200 sm:p-10">
            <div class="flex items-center gap-4">
                <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-950">
                    <?= tripnaija_logo_markup(40) ?>
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-slate-950">Reset Password</h2>
                    <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($email) ?></p>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars(route_url('reset-password')) ?>" class="mt-8 space-y-5">
                <input type="hidden" name="form_token" value="<?= htmlspecialchars($token ?? '') ?>">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <input type="hidden" name="reset_token" value="<?= htmlspecialchars($resetToken ?? '') ?>">
                <div>
                    <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">New Password</label>
                    <input id="password" type="password" name="password" placeholder="Create a strong password" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" required>
                </div>
                <div>
                    <label for="confirm_password" class="mb-2 block text-sm font-semibold text-slate-700">Confirm New Password</label>
                    <input id="confirm_password" type="password" name="confirm_password" placeholder="Repeat your new password" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100" required>
                </div>
                <button type="submit" class="w-full rounded-2xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">Update password</button>
            </form>

            <p class="mt-6 text-sm text-slate-600">
                Need another reset link?
                <a href="<?= htmlspecialchars(route_url('forgot-password')) ?>" class="font-semibold text-brand-700 hover:text-brand-800">Request a new one</a>
            </p>
        </div>
    </div>
</section>
