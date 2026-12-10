<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\References;

use App\Deprecated\States\Engine\References\Contracts\TickSubjectLock as TickSubjectLockContract;
use App\Deprecated\Support\References\WorkOccurrence;

/**
 * @deprecated
 */
final readonly class TickSubjectLock implements TickSubjectLockContract
{
    private TickSubjectLockContract|null $command;

    public function __construct(object $command)
    {
        $this->command = $command instanceof TickSubjectLockContract ? $command : null;
    }

    /** @return list<WorkOccurrence> */
    public function lockedSubjects(): array
    {
        if ($this->command === null) {
            return [];
        }

        return $this->command->lockedSubjects();
    }
}
