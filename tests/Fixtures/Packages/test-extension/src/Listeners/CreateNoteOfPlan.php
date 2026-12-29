<?php

declare(strict_types=1);

namespace Domain\TestExtension\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\Contracts\PlansApi;
use Domain\Plans\Dto\PlanStanding;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\PlanFilters;
use Domain\Plans\PlansDomain;
use Domain\Plans\PlanStandings;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\TasksDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Illuminate\Support\Str;

/**
 * Creates a note of each plan that is completed: how many of its tasks are done, and which they were, in their order.
 */
#[RequiresOptionalDomain(PlansDomain::class)]
#[RequiresOptionalDomain(TasksDomain::class)]
final readonly class CreateNoteOfPlan
{
    private const int SHOWN_CHARACTERS = 150;

    public function __construct(
        private PlansApi $plans,
        private PlanStandings $standings,
        private TasksApi $tasks,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the note of the completed plan.
     */
    public function handle(PlanCompleted $completed): void
    {
        $filters = PlanFilters::all()->withTasks()->only($completed->planId);

        foreach ($this->plans->findMany($filters, $this->standings) as $standing) {
            $line = Str::limit($this->lineOf($standing), self::SHOWN_CHARACTERS);

            $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new($line)));
        }
    }

    /**
     * The plan in one line, with the titles of its tasks.
     */
    private function lineOf(PlanStanding $standing): string
    {
        $titles = $this->tasks->findManyById($standing->plan->taskIds())->pluck('title');

        return __('test_extension.note_of_plan', [
            'plan' => $standing->plan->title,
            'done' => $standing->progress->done,
            'total' => $standing->progress->total,
            'tasks' => $titles->implode(', '),
        ]);
    }
}
