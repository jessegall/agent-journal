<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Docks a new task in the chat its writer works in.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewTask implements Job
{
    use DocksNewRecord;

    public function __construct(public string $taskId) {}

    /**
     * The new task.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(Task::class, $this->taskId);
    }
}
