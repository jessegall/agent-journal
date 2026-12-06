<?php

declare(strict_types=1);

namespace App\Sharing\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Http\Contracts\ProtectedViewInvalidator;
use App\Messages\Contracts\AdmittedRecipients;
use App\Sharing\Events\ShareRevoked;

/**
 * Turns a revoked share, which may take something from users' open pages, into one content-free signal to every user
 * Access admits: it cannot name who saw what, so it reaches them all.
 */
final readonly class BroadcastProtectedViewInvalidation implements Listener
{
    public function __construct(
        private AdmittedRecipients $recipients,
        private ProtectedViewInvalidator $views,
    ) {}

    public function handle(ShareRevoked $fact): void
    {
        $userIds = $this->recipients->userIds();

        if ($userIds === []) {
            return;
        }

        $this->views->invalidateFor($userIds);
    }
}
