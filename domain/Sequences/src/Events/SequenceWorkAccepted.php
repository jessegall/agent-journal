<?php

declare(strict_types=1);

namespace Domain\Sequences\Events;

use App\Agents\Contracts\Events\PushesWork;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Sequences\Models\SequenceRun;

/**
 * The agent took a sequence run to follow: its stack places the run's work inside the start's own transaction, so a
 * closed stack refuses the start and it rolls back.
 *
 * @deprecated
 */
final readonly class SequenceWorkAccepted implements PushesWork, SequenceEvent
{
    public function __construct(public StackTarget $target, public string $runId) {}

    public function requiredSubject(): RecordIdentity
    {
        return SequenceRun::identityOf($this->runId);
    }
}
