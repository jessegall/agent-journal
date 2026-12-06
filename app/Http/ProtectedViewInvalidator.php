<?php

declare(strict_types=1);

namespace App\Http;

use App\Http\Contracts\ProtectedViewInvalidator as ProtectedViewsContract;
use App\Http\Events\ProtectedViewInvalidated;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Notifies users' open pages to read again through their own view channels.
 */
final readonly class ProtectedViewInvalidator implements ProtectedViewsContract
{
    public function __construct(private Dispatcher $events) {}

    public function invalidateFor(array $userIds): void
    {
        $this->events->dispatch(new ProtectedViewInvalidated($userIds));
    }
}
