<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\CreationOptionData;
use App\Http\Support\RecordReceiverReader;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

/**
 * Who a user can give a task to and the projects it can be for, as the options of a form.
 */
final readonly class TaskChoiceReader
{
    /**
     * The most projects a form offers, the newest ones.
     */
    private const int PROJECT_MAXIMUM = 500;

    public function __construct(
        private CurrentActor $current,
        private RecordReceiverReader $receivers,
        private ProjectsApi $projects,
    ) {}

    /**
     * The user, anyone, and each agent of the user no other agent started, with its chat beside its name; for an owner of
     * the journal those of every user.
     *
     * @return list<CreationOptionData>
     */
    public function holders(): array
    {
        $options = [
            self::optionOf($this->viewerId(), __('tasks.holder.me')),
            self::optionOf(TaskReceivers::ANYONE, __('tasks.holder.anyone')),
        ];

        foreach ($this->receivers->all() as $agent) {
            $options[] = self::optionOf($agent->actorId, implode(' · ', [$agent->name, ...$agent->chat]));
        }

        return $options;
    }

    /**
     * No project, and each project.
     *
     * @return list<CreationOptionData>
     */
    public function projects(): array
    {
        $options = [self::optionOf(ProjectRecords::NO_PROJECT, __('tasks.project.none'))];

        foreach ($this->projects->findMany(ProjectFilters::all()->limit(self::PROJECT_MAXIMUM)) as $project) {
            $options[] = self::optionOf($project->id, $project->name);
        }

        return $options;
    }

    /**
     * The id of the user who looks.
     */
    public function viewerId(): string
    {
        return $this->current->actor()->actorId();
    }

    /**
     * An option with its value and name.
     */
    private static function optionOf(string $value, string $label): CreationOptionData
    {
        return CreationOptionData::from([
            'value' => $value,
            'label' => $label,
        ]);
    }
}
