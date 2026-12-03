<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Contracts\Events\RepliedAtOnce;
use App\Bus\Results\DefersUntilCommit;
use App\Drivers\Hooks\Enums\ContextStartType;
use App\States\Data\StackTarget;

/**
 * An agent's context started again in one hook call: a start, clear, resume or compaction. Listeners run their own
 * idempotent reaction and add their current reminders, at once, inside the hook call; nothing in a summary counts as
 * finished work.
 */
final readonly class ContextStarted implements HookEvent, RepliedAtOnce
{
    use DefersUntilCommit;

    public function __construct(
        public StackTarget $target,
        public string $hookId,
        public ContextStartType $type,
    ) {}
}
