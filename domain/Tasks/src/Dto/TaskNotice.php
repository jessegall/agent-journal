<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentNotice;
use Domain\Tasks\Models\Task;
use Override;

/**
 * Tells an agent of a task that is its own now.
 */
final class TaskNotice extends JournalDto implements AgentNotice
{
    public function __construct(
        public readonly string $agentActorId,
        public readonly string $taskId,
        public readonly string $line,
    ) {}

    /**
     * What every notice about the task is known by, so one about a task that moved on can be taken back.
     */
    public static function sourceOf(string $taskId): string
    {
        return RecordReference::to(Task::class, $taskId)->toText();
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
        return self::sourceOf($this->taskId);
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
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function messageVersion(): Option
    {
        return None::create();
    }
}
