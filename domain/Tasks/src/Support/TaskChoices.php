<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Http\Data\CreationOptionData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Contracts\ProjectRecords;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

/**
 * Who a user can give a task to and the projects it can be for, as the options of a form.
 */
final readonly class TaskChoices
{
    /**
     * The most agents a form offers, the newest ones.
     */
    private const int AGENT_MAXIMUM = 200;

    /**
     * The most projects a form offers, the newest ones.
     */
    private const int PROJECT_MAXIMUM = 500;

    public function __construct(
        private CurrentActor $current,
        private AgentsApi $agents,
        private ProjectsApi $projects,
        private ActorUserReader $users,
        private JournalOwners $owners,
    ) {}

    /**
     * The user, anyone, and each agent of the user no other agent started; for an owner of the journal those of every
     * user.
     *
     * @return list<CreationOptionData>
     */
    public function holders(): array
    {
        $options = [
            self::optionOf($this->viewerId(), __('tasks.holder.me')),
            self::optionOf(TaskReceivers::ANYONE, __('tasks.holder.anyone')),
        ];

        foreach ($this->agents->findMany($this->offeredAgents()->limit(self::AGENT_MAXIMUM)) as $agent) {
            $options[] = self::optionOf($agent->actorId, $agent->name);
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
     * The main agents the user may give a task to.
     */
    private function offeredAgents(): AgentFilters
    {
        $filters = AgentFilters::main()->listed();

        if ($this->owners->includes($this->current->actor())) {
            return $filters;
        }

        return $filters->ownedBy($this->users->userIdOf($this->viewerId()));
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
