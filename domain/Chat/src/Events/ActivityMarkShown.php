<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A chat's activity mark shows a newer change of its source.
 */
final readonly class ActivityMarkShown implements ChatEvent
{
    use DefersUntilCommit;

    public function __construct(public string $inboxId, public string $markId) {}
}
