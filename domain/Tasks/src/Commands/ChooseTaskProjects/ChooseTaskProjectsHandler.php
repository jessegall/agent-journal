<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ChooseTaskProjects;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Tasks\Data\ChooseTaskProjectsData;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskProjectChoice;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskProjectFinder;
use Domain\Tasks\Support\TaskProjectProposals;
use Domain\Tasks\Jobs\HandOutTasks;
use Generator;
use Illuminate\Database\Eloquent\Collection;

#[Handles(ChooseTaskProjectsCommand::class)]
final readonly class ChooseTaskProjectsHandler extends CommandHandler
{
    public function __construct(
        private TaskAccess $access,
        private TaskProjectProposals $proposals,
        private TaskProjectFinder $projects,
    ) {}

    /**
     * Puts each chosen task in its project and keeps what was chosen, so it can be undone. A task that got its project in
     * between stays where it is.
     *
     * @param  ChooseTaskProjectsCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, HandOutTasks|WithdrawTaskNotice>
     */
    public function handle(ChooseTaskProjectsCommand $command, Actor $actor): Generator
    {
        $this->access->assertIsUser($actor);

        $data = $command->data;
        $proposed = self::undecidedOf($data->proposed);
        $proposals = $this->proposals->forTasks($proposed);
        $moved = [];

        foreach ($proposed as $task) {
            foreach (Option::fromArraysValue($proposals, $task->id) as $projectId) {
                $task->chooseProject(new Some($projectId));

                $moved[] = $task;

                yield from WithdrawTaskNotice::whenStarted($task);
            }
        }

        foreach ($this->othersOf($data) as $task) {
            $task->chooseProject($this->projects->named($data->project));

            $moved[] = $task;

            yield from WithdrawTaskNotice::whenStarted($task);
        }

        TaskProjectChoice::query()->past()->delete();

        if ($moved !== []) {
            TaskProjectChoice::create($actor, $moved);

            yield new HandOutTasks();
        }
    }

    /**
     * The other tasks that get the one project; none while they are left for later.
     *
     * @param  ChooseTaskProjectsData  $data
     * @return Collection<int, Task>
     */
    private function othersOf(ChooseTaskProjectsData $data): Collection
    {
        if ($data->project === ChooseTaskProjectsData::LATER) {
            return new Collection();
        }

        return self::undecidedOf(array_values(array_diff($data->others, $data->proposed)));
    }

    /**
     * Those of the tasks nobody chose a project for yet, locked.
     *
     * @param  list<string>  $taskIds
     * @return Collection<int, Task>
     */
    private static function undecidedOf(array $taskIds): Collection
    {
        return Task::query()->whereKey($taskIds)->ofUnknownProject()->lowestNumberFirst()->get();
    }
}
