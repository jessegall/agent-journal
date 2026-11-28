<?php

declare(strict_types=1);

namespace App\Events\Asks;

use App\Asks\Contracts\AskLevelEvent;
use App\Support\ActorReference;

/**
 * An ask was assigned to a holder as a new level, at the ask's version. It names the ask, the level and the holder.
 */
final readonly class AskLevelAssigned implements AskEvent, AskLevelEvent
{
    public function __construct(
        public string $askId,
        public string $levelId,
        public string $typeKey,
        public ActorReference $holder,
    ) {}
}
