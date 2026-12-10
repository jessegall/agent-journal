<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\AppContext\AppContextData;
use App\Models\User;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Inertia's middleware for the journal's pages: the root view, and the app context every signed-in page shares.
 */
final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(private readonly Guard $guard) {}

    /**
     * The props every page receives: the app context of the signed-in person, nothing more for a guest.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $shared = parent::share($request);

        if (! $this->guard->user() instanceof User) {
            return $shared;
        }

        $context = AppContextData::from([]);

        return [...$shared, ...$context->props()];
    }
}
