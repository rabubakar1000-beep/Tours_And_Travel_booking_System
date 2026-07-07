<?php if (!empty($message)): ?><div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<section class="grid gap-6 xl:grid-cols-[0.95fr_1.05fr]">
    <div class="rounded-[32px] bg-white p-6 shadow-soft">
        <p class="text-sm text-slate-500"><?= $editTour ? 'Edit existing travel package' : 'Create new travel package' ?></p>
        <h2 class="mt-1 text-2xl font-bold text-slate-950"><?= $editTour ? 'Update package' : 'Package form' ?></h2>
        <form method="POST" action="<?= htmlspecialchars(route_url('admin-tour-save')) ?>" enctype="multipart/form-data" class="mt-6 space-y-4">
            <input type="hidden" name="id" value="<?= (int) ($editTour['id'] ?? 0) ?>">
            <input type="text" name="title" value="<?= htmlspecialchars($editTour['title'] ?? '') ?>" placeholder="Enter the trip or package title" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm" required>
            <div class="grid gap-4 sm:grid-cols-2">
                <select name="departure" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm" required>
                    <option value="">Select departure location</option>
                    <?php foreach (($states ?? []) as $state): ?>
                        <option value="<?= htmlspecialchars($state) ?>" <?= ($editTour['departure'] ?? '') === $state ? 'selected' : '' ?>><?= htmlspecialchars($state) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="destination" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm" required>
                    <option value="">Select destination location</option>
                    <?php foreach (($states ?? []) as $state): ?>
                        <option value="<?= htmlspecialchars($state) ?>" <?= ($editTour['destination'] ?? '') === $state ? 'selected' : '' ?>><?= htmlspecialchars($state) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <input type="date" name="travel_date" value="<?= htmlspecialchars($editTour['travel_date'] ?? '') ?>" placeholder="Select the scheduled travel date" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm" required>
                <div>
                    <input type="number" step="0.01" name="price" value="<?= htmlspecialchars((string) ($editTour['price'] ?? '')) ?>" placeholder="Optional sample fare in naira" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                    <p class="mt-2 text-xs leading-6 text-slate-500">TripNaija calculates the real fare automatically from route distance, so this field is optional.</p>
                </div>
            </div>
            <?php if (!empty($editTour['image'])): ?>
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-50">
                    <img src="<?= htmlspecialchars($editTour['image']) ?>" alt="<?= htmlspecialchars($editTour['title'] ?? 'Flight image') ?>" class="h-48 w-full object-cover">
                </div>
            <?php endif; ?>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Upload image</label>
                    <input type="file" name="image_upload" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm file:mr-4 file:rounded-xl file:border-0 file:bg-slate-950 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white">
                    <p class="mt-2 text-xs leading-6 text-slate-500">Choose an image from this computer or device. JPG, PNG, WEBP, or GIF up to 5MB.</p>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-semibold text-slate-700">Or use image URL</label>
                    <input type="url" name="image" value="<?= htmlspecialchars($editTour['image'] ?? '') ?>" placeholder="Paste a direct image URL for the trip" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                    <p class="mt-2 text-xs leading-6 text-slate-500">If you upload a file, it will be used instead of the URL.</p>
                </div>
            </div>
            <textarea name="description" rows="5" placeholder="Describe the route, baggage allowance, comfort level, or travel package details" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm"><?= htmlspecialchars($editTour['description'] ?? '') ?></textarea>
            <button type="submit" class="w-full rounded-2xl bg-slate-950 px-5 py-3 text-sm font-semibold text-white"><?= $editTour ? 'Save changes' : 'Add package' ?></button>
        </form>
    </div>

    <div class="rounded-[32px] bg-white p-6 shadow-soft">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-slate-500">Travel inventory</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-950">All packages</h2>
            </div>
        </div>
        <div class="mt-6 space-y-4">
            <?php foreach ($tours as $tour): ?>
                <div class="rounded-2xl border border-slate-200 p-4">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-semibold text-slate-950"><?= htmlspecialchars($tour['title']) ?></p>
                            <p class="mt-1 text-sm text-slate-500">
                                <?= htmlspecialchars($tour['departure']) ?> to <?= htmlspecialchars($tour['destination']) ?> | <?= htmlspecialchars($tour['travel_date']) ?>
                                <?php if ((float) ($tour['price'] ?? 0) > 0): ?>
                                    | <?= htmlspecialchars(format_money($tour['price'])) ?> sample fare
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php if (!empty($tour['image'])): ?>
                            <img src="<?= htmlspecialchars($tour['image']) ?>" alt="<?= htmlspecialchars($tour['title']) ?>" class="h-20 w-28 rounded-2xl object-cover">
                        <?php endif; ?>
                        <div class="flex gap-2">
                            <a href="<?= htmlspecialchars(route_url('admin-tours', ['id' => $tour['id']])) ?>" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700">Edit</a>
                            <form method="POST" action="<?= htmlspecialchars(route_url('admin-tour-delete')) ?>">
                                <input type="hidden" name="id" value="<?= (int) $tour['id'] ?>">
                                <button type="submit" class="rounded-xl bg-red-600 px-4 py-2 text-sm font-medium text-white">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
