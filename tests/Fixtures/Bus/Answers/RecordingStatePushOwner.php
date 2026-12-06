<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Answers;

use App\Bus\Contracts\StatePushOwner;
use App\States\AgentState;
use App\States\Data\StackTarget;

/**
 * The stack push owner of a unit test: it keeps each prepared state in order and counts the saves asked of it.
 */
final class RecordingStatePushOwner implements StatePushOwner
{
    /**
     * @var list<AgentState>
     */
    public array $prepared = [];

    public int $saved = 0;

    public function prepare(string $attempt, StackTarget $target, AgentState $state): void
    {
        $this->prepared[] = $state;
    }

    public function persistNext(string $attempt): bool
    {
        if ($this->saved >= count($this->prepared)) {
            return false;
        }

        $this->saved++;

        return true;
    }
}
