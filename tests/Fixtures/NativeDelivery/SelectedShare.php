<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Http\Pages\Resolvers\UserDataResolver;
use App\Deprecated\Sharing\Models\ShareAudit;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

final class SelectedShare extends Middleware
{
    public function __construct(private readonly UserDataResolver $userResolver) {}

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return [
            'audits' => Inertia::optional(fn () => ShareAudit::query()->count()),
            'users' => Inertia::defer(fn () => User::query()->count()),
            'viewer' => Inertia::once(fn () => $this->userResolver->resolve()),
        ];
    }
}
