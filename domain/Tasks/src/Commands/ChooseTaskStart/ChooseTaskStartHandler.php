<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ChooseTaskStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\QueryLimit;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(ChooseTaskStartCommand::class)]
final readonly class ChooseTaskStartHandler extends CommandHandler
{
    /**
     * Writes down how the tasks start, and hands out what each project and holder has to do once.
     */
    public function handle(ChooseTaskStartCommand $command): Generator
    {
        $handOuts = [];

        foreach (array_chunk($command->taskIds, QueryLimit::RECORD_LIMIT) as $taskIds) {
            $tasks = Task::query()->findMany($taskIds);

            Task::chooseStartOf($tasks, $command->start);

            foreach ($tasks as $task) {
                $handOut = HandOutTasks::of($task);

                $handOuts[$handOut->key()] = $handOut;
            }
        }

        yield from array_values($handOuts);
    }
}
