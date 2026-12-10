<?php

declare(strict_types=1);

namespace App\Engine\Http;

use Inertia\Middleware;

/**
 * Inertia's middleware for the pages of the rebuilt domains, rendered in the app view.
 */
final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';
}
