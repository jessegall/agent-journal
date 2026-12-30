<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Models\Task;

/**
 * A task an agent is told about, with where it comes from when that is something such as a plan.
 */
final class NextTask extends JournalDto
{
    /**
     * @param  Task  $task
     * @param  Option<string>  $source
     */
    public function __construct(
        public readonly Task $task,
        public readonly Option $source = new None(),
    ) {}

    /**
     * What an agent reads as its name, with where it comes from when that is known.
     */
    public function nameForAgents(): string
    {
        foreach ($this->source as $source) {
            return $this->sourcedPrompt($source);
        }

        return $this->task->nameForAgents();
    }

    /**
     * The name of the task with where it comes from.
     */
    private function sourcedPrompt(string $source): string
    {
        return __('tasks.prompts.task_from', [
            'task' => $this->task->nameForAgents(),
            'source' => $source,
        ]);
    }
}
