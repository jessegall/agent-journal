<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Tasks\Concerns\ChangesTaskList;

/**
 * A task check got its result: the process run's receipt and outcome were bound to it. Raised only once the binding
 * has committed.
 *
 * @deprecated
 */
final readonly class TaskVerificationRecorded implements ClientUpdate, ListSubjectFact, TaskEvent
{
    use ChangesTaskList;

    public function __construct(
        public string $taskId,
        public string $verificationId,
    ) {}
}
