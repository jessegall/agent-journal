<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Delivers the next-task state's notice and starts a turn for an idle recipient.
 */
final readonly class HandTaskNotice implements AgentNotice, Job
{
    public function __construct(public string $agentActorId, public string $taskId, public string $line) {}

    /**
     * Holds the line for the agent until its next hook.
     */
    public function handle(AgentsApi $agents): void
    {
        $agents->startWith($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(): string
    {
        return $this->agentActorId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return RecordReference::to(Task::class, $this->taskId)->toText();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return $this->line;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageInboxId(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageVersion(): Option
    {
        return new None();
    }
}
