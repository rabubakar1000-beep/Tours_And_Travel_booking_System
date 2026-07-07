<?php if (!empty($message)): ?><div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<section class="rounded-[32px] bg-white p-6 shadow-soft">
    <p class="text-sm text-slate-500">User management</p>
    <h2 class="mt-1 text-2xl font-bold text-slate-950">Accounts and roles</h2>
    <div class="mt-6 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Email</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Role</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Joined</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($users as $account): ?>
                    <tr>
                        <td class="px-4 py-4 font-medium text-slate-950"><?= htmlspecialchars($account['fullname']) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($account['email']) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($account['role']) ?></td>
                        <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($account['created_at']) ?></td>
                        <td class="px-4 py-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="<?= htmlspecialchars(route_url('admin-user-role')) ?>" class="flex flex-wrap items-center gap-2">
                                    <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                                    <select name="role" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                        <option value="user" <?= $account['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                        <option value="admin" <?= $account['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    </select>
                                    <button type="submit" class="rounded-xl bg-slate-950 px-4 py-2 text-sm font-medium text-white">Update</button>
                                </form>
                                <?php if ((int) $account['id'] !== (int) (current_user()['id'] ?? 0)): ?>
                                    <form method="POST" action="<?= htmlspecialchars(route_url('admin-user-delete')) ?>" onsubmit="return confirm('Delete this user and all related bookings/payments?');">
                                        <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                                        <button type="submit" class="rounded-xl bg-red-600 px-4 py-2 text-sm font-medium text-white">Delete</button>
                                    </form>
                                <?php else: ?>
                                    <span class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-400">Current admin</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
