<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Http\Pages\Resolvers\UserDataResolver;
use App\Deprecated\Sharing\Models\ShareAudit;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

final class EagerShare extends Middleware
{
    private readonly int $audits;

    public function __construct(private readonly UserDataResolver $userResolver)
    {
        $this->audits = ShareAudit::query()->count();
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        return [
            'audits' => $this->audits,
            'users' => User::query()->count(),
            'viewer' => $this->userResolver->resolve(),
            'selected' => Inertia::optional(fn () => ShareAudit::query()->get()),
        ];
    }
}
