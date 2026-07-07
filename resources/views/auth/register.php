<section class="relative isolate overflow-hidden py-12 sm:py-20">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,_rgba(14,165,233,0.14),_transparent_34%),radial-gradient(circle_at_bottom_right,_rgba(16,185,129,0.14),_transparent_28%),linear-gradient(135deg,#f8fafc,#ffffff,#ecfeff)]"></div>
    <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-[0.92fr_1.08fr] lg:px-8">
        <div class="rounded-[36px] border border-white/70 bg-slate-950 p-8 text-white shadow-soft sm:p-10">
            <p class="text-sm font-semibold uppercase tracking-[0.25em] text-cyan-300">Create account</p>
            <h1 class="mt-5 text-4xl font-bold sm:text-5xl">Register once, then manage every trip from one secure dashboard.</h1>
            <p class="mt-6 max-w-xl text-base leading-8 text-slate-300">TripNaija keeps your traveler details, departure preferences, live flight-distance fares, booking references, and payment confirmations together in a smoother booking flow.</p>

            <div class="mt-8 grid gap-4 sm:grid-cols-2">
                <div class="rounded-[28px] border border-white/10 bg-white/5 p-5">
                    <p class="text-sm font-semibold text-cyan-200">Complete traveler profile</p>
                    <p class="mt-2 text-sm leading-7 text-slate-300">Personal, address, and departure details are captured up front so later bookings are faster and cleaner.</p>
                </div>
                <div class="rounded-[28px] border border-white/10 bg-white/5 p-5">
                    <p class="text-sm font-semibold text-emerald-200">Safer account setup</p>
                    <p class="mt-2 text-sm leading-7 text-slate-300">Strong password checks, server-side validation, unique identity fields, and protected form submission are enforced.</p>
                </div>
            </div>

            <div class="mt-8 rounded-[28px] border border-emerald-400/20 bg-emerald-400/10 p-6">
                <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-200">What you’ll need</p>
                <div class="mt-4 grid gap-3 text-sm text-slate-200 sm:grid-cols-2">
                    <div>Full name and username</div>
                    <div>Valid email and phone number</div>
                    <div>Address and state details</div>
                    <div>Strong password confirmation</div>
                </div>
            </div>
        </div>

        <div class="rounded-[36px] border border-slate-200 bg-white/95 p-6 shadow-soft backdrop-blur sm:p-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="text-3xl font-bold text-slate-950">Create your TripNaija account</h2>
                    <p class="mt-2 text-sm text-slate-500">All required fields are marked and validated before your account is saved.</p>
                </div>
                <div class="rounded-2xl bg-slate-950 px-4 py-3 text-sm font-semibold text-white">Responsive registration</div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <form method="POST" action="<?= htmlspecialchars(route_url('register')) ?>" class="mt-8 space-y-8" data-register-form>
                <input type="hidden" name="form_token" value="<?= htmlspecialchars($token ?? '') ?>">

                <div class="rounded-[32px] border border-slate-200 bg-slate-50/80 p-5 sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">Personal Information</p>
                            <p class="mt-1 text-sm text-slate-500">Tell us who will manage and travel with this account.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="fullname" class="mb-2 block text-sm font-semibold text-slate-700">Full Name</label>
                            <input id="fullname" type="text" name="fullname" value="<?= htmlspecialchars(old_input('fullname')) ?>" placeholder="Enter your full name" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100" required autocomplete="name">
                        </div>
                        <div>
                            <label for="username" class="mb-2 block text-sm font-semibold text-slate-700">Username</label>
                            <input id="username" type="text" name="username" value="<?= htmlspecialchars(old_input('username')) ?>" placeholder="e.g. travelwithada" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100" required pattern="[A-Za-z0-9._-]{3,30}" minlength="3" maxlength="30" autocomplete="username">
                        </div>
                        <div>
                            <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Email Address</label>
                            <input id="email" type="email" name="email" value="<?= htmlspecialchars(old_input('email')) ?>" placeholder="you@example.com" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100" required autocomplete="email">
                        </div>
                        <div>
                            <label for="phone_number" class="mb-2 block text-sm font-semibold text-slate-700">Phone Number</label>
                            <input id="phone_number" type="tel" name="phone_number" value="<?= htmlspecialchars(old_input('phone_number')) ?>" placeholder="+234 801 234 5678" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100" required autocomplete="tel" data-phone-field>
                        </div>
                        <div>
                            <label for="gender" class="mb-2 block text-sm font-semibold text-slate-700">Gender</label>
                            <select id="gender" name="gender" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100" required>
                                <option value="">Select gender</option>
                                <?php foreach (($genders ?? []) as $value => $label): ?>
                                    <option value="<?= htmlspecialchars($value) ?>" <?= old_input('gender') === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="rounded-[32px] border border-slate-200 bg-slate-50/80 p-5 sm:p-6">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">Address Information</p>
                    <p class="mt-1 text-sm text-slate-500">This helps with trip coordination and traveler verification.</p>

                    <div class="mt-5">
                        <label for="residential_address" class="mb-2 block text-sm font-semibold text-slate-700">Residential Address</label>
                        <textarea id="residential_address" name="residential_address" rows="3" placeholder="House number, street, area..." class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100" required autocomplete="street-address"><?= htmlspecialchars(old_input('residential_address')) ?></textarea>
                    </div>
                </div>

                <div class="rounded-[32px] border border-slate-200 bg-slate-50/80 p-5 sm:p-6">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-slate-500">Account Security</p>
                    <p class="mt-1 text-sm text-slate-500">Use a strong password with uppercase, lowercase, and a number.</p>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Password</label>
                            <input id="password" type="password" name="password" placeholder="Minimum 8 characters" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100" required autocomplete="new-password" data-password-field>
                        </div>
                        <div>
                            <label for="confirm_password" class="mb-2 block text-sm font-semibold text-slate-700">Confirm Password</label>
                            <input id="confirm_password" type="password" name="confirm_password" placeholder="Repeat your password" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-cyan-500 focus:ring-4 focus:ring-cyan-100" required autocomplete="new-password" data-confirm-password-field>
                        </div>
                    </div>

                    <div class="mt-4 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600" data-password-match-message>
                        Passwords must match before account creation.
                    </div>
                </div>

                <button type="submit" class="w-full rounded-2xl bg-slate-950 px-5 py-4 text-sm font-semibold text-white transition hover:bg-slate-800">Create my account</button>
            </form>

            <p class="mt-6 text-sm text-slate-600">
                Already registered?
                <a href="<?= htmlspecialchars(route_url('login')) ?>" class="font-semibold text-cyan-700 hover:text-cyan-800">Log in here</a>
            </p>
        </div>
    </div>
</section>
