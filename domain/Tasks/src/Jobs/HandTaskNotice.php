<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Tasks\Models\Task;

/**
 * Delivers the next-task state's notice and starts a turn for an idle recipient.
 */
final readonly class HandTaskNotice implements Job
{
    public function __construct(public string $agentActorId, public string $taskId, public string $line) {}

    /**
     * Holds the line for the agent until its next hook.
     */
    public function handle(AgentsApi $agents): void
    {
        $record = RecordReference::to(Task::class, $this->taskId);

        $agents->startWith(new RecordNotice($this->agentActorId, $record, $this->line));
    }
}
