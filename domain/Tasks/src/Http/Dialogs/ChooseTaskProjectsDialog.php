<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Dialogs;

use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\CreationOptionData;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\FormDialog;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Data\ChooseTaskProjectsData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskChoiceReader;
use Domain\Tasks\Support\TaskProjectProposals;
use Illuminate\Support\Str;
use Override;

/**
 * Chooses the projects of older tasks: those the journal proposes per project, to untick what is wrong, and one project
 * for the others.
 */
final readonly class ChooseTaskProjectsDialog extends FormDialog
{
    /**
     * The most tasks shown at once, the newest ones; the older ones follow the next time.
     */
    private const int TASK_MAXIMUM = 1000;

    /**
     * How many characters of a title show.
     */
    private const int TITLE_LENGTH = 60;

    public function __construct(
        private TaskProjectProposals $proposals,
        private ProjectsApi $projects,
        private TaskChoiceReader $choices,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): CreationFormData
    {
        $tasks = Task::query()->ofUnknownProject()->newestNumberFirst()->limit(self::TASK_MAXIMUM)->get();
        $proposals = $this->proposals->forTasks($tasks);
        $names = $this->namesOf($proposals);
        $proposed = [];
        $others = [];

        foreach ($tasks as $task) {
            $name = $names[$proposals[$task->id] ?? ''] ?? null;

            if ($name === null) {
                $others[] = self::optionOf($task);

                continue;
            }

            $proposed[$name][] = self::optionOf($task)->inGroup($name);
        }

        ksort($proposed);

        return CreationFormData::of(
            DialogReferenceData::to(self::class),
            __('tasks.old_tasks.title'),
            [...self::proposedField(array_merge(...array_values($proposed))), ...$this->otherFields($others)],
            __('tasks.old_tasks.submit'),
            ReaderActionAddress::withoutRecord(ChooseTaskProjectsCommand::class),
        );
    }

    /**
     * The names of the proposed projects, by their ids.
     *
     * @param  array<string, string>  $proposals
     * @return array<string, string>
     */
    private function namesOf(array $proposals): array
    {
        $projectIds = array_values(array_unique($proposals));

        return $this->projects->findMany(ProjectFilters::all()->only($projectIds))->pluck('name', 'id')->all();
    }

    /**
     * The tasks with a proposed project, all chosen; nothing when there are none.
     *
     * @param  list<CreationOptionData>  $options
     * @return list<CreationFieldData>
     */
    private static function proposedField(array $options): array
    {
        if ($options === []) {
            return [];
        }

        return [CreationFieldData::choices(
            'proposed',
            __('tasks.old_tasks.proposed'),
            __('tasks.old_tasks.none_chosen'),
            $options,
            array_column($options, 'value'),
            new Some(__('tasks.old_tasks.proposed_hint')),
        )];
    }

    /**
     * The one project for the other tasks, and which of them get it; nothing when there are none.
     *
     * @param  list<CreationOptionData>  $options
     * @return list<CreationFieldData>
     */
    private function otherFields(array $options): array
    {
        if ($options === []) {
            return [];
        }

        $later = CreationOptionData::from([
            'value' => ChooseTaskProjectsData::LATER,
            'label' => __('tasks.old_tasks.later'),
        ]);

        return [
            CreationFieldData::choice(
                'project',
                __('tasks.old_tasks.project'),
                [$later, ...$this->choices->projects()],
                new Some(ChooseTaskProjectsData::LATER),
            ),
            CreationFieldData::choices(
                'others',
                __('tasks.old_tasks.others'),
                __('tasks.old_tasks.none_chosen'),
                $options,
                array_column($options, 'value'),
            ),
        ];
    }

    /**
     * The task with its number and the start of its title.
     */
    private static function optionOf(Task $task): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $task->id,
            'label' => "{$task->number} · ".Str::limit($task->title, self::TITLE_LENGTH),
        ]);
    }
}
