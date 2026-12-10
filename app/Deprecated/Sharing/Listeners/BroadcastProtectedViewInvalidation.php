<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Http\Events\ProtectedViewInvalidated;
use App\Messages\Contracts\AdmittedAudience;
use App\Deprecated\Sharing\Events\ShareRevoked;
use App\Deprecated\Support\IdList;
use Generator;

/**
 * Turns a revoked share, which may take something from users' open pages, into one content-free signal to every user
 * Access admits: it cannot name who saw what, so it reaches them all.
 *
 * @deprecated
 */
final readonly class BroadcastProtectedViewInvalidation implements Listener
{
    public function __construct(
        private AdmittedAudience $recipients,
    ) {}

    public function handle(ShareRevoked $fact): Generator
    {
        $userIds = $this->recipients->userIds();

        if (! IdList::hasAny($userIds)) {
            return;
        }

        yield new ProtectedViewInvalidated($userIds);
    }
}
