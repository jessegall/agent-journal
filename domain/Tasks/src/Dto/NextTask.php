<?php

declare(strict_types=1);

namespace Domain\Tasks\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Str;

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
        return $this->sourcedPrompt($this->task->nameForAgents());
    }

    /**
     * The name given for the task, with where it comes from when that is known.
     */
    public function sourcedPrompt(string $name): string
    {
        foreach ($this->source as $source) {
            return __('tasks.prompts.task_from', [
                'task' => $name,
                'source' => Str::squish($source),
            ]);
        }

        return $name;
    }
}
