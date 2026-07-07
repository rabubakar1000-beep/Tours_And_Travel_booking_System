<?php

declare(strict_types=1);

function require_auth(): void
{
    if (empty($_SESSION['user_id'])) {
        flash('error', 'Please log in to continue.');
        redirect('login');
    }
}

function require_admin(): void
{
    require_auth();

    if (!is_admin()) {
        flash('error', 'Admin access is required for that page.');
        redirect('dashboard');
    }
}
