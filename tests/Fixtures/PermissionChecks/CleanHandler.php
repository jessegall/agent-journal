<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Inboxes\Models\Inbox;

/**
 * Leaves who may act to its policy and asks only about the record: no finding.
 */
final readonly class CleanHandler
{
    public function close(Inbox $inbox): void
    {
        if ($inbox->activeActors() === []) {
            return;
        }

        $inbox->beginRemoval();
    }
}
