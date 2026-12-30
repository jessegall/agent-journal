<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Tasks\Contracts\OwnModelSource;
use Domain\Tasks\Dto\ModelAssignment;
use Domain\Tasks\Models\Task;

/**
 * Reads which tasks of a call to assign go to an agent, and on which model. None for a user, anyone, the giver itself,
 * or an agent on its own model.
 */
final readonly class AssignedModels
{
    public function __construct(
        private RecordTypeRegistry $types,
        private TaskReceivers $receivers,
        private TaskAccess $access,
        private AgentsApi $agents,
        private Journal $journal,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * Those of the assignments that would move their task, refused when the giver may not give one of them.
     *
     * @param  list<ModelAssignment>  $assignments
     * @param  string  $holderName
     * @param  Actor  $giver
     * @return list<ModelAssignment>
     */
    public function movingAmong(array $assignments, string $holderName, Actor $giver): array
    {
        if ($assignments === []) {
            return [];
        }

        $receiver = $this->receivers->named($holderName);
        $moving = [];

        foreach ($assignments as $assignment) {
            $this->access->assertMayGive($giver, $assignment->task);

            if (! $assignment->task->isWith($receiver)) {
                $moving[] = $assignment;
            }
        }

        return $moving;
    }

    /**
     * The tasks of the call with the model of who gets them.
     *
     * @param  list<string>  $taskNames
     * @param  string  $holderName
     * @param  Actor  $giver
     * @return list<ModelAssignment>
     */
    public function of(array $taskNames, string $holderName, Actor $giver): array
    {
        $assignments = [];

        foreach ($this->agentNamed($holderName, $giver) as $agent) {
            $ids = array_map(fn (string $name): string => $this->types->idOf(Task::class, $name), $taskNames);
            $tasks = Task::query()->findOrFail($ids)->keyBy('id');

            foreach ($ids as $id) {
                $assignments[] = new ModelAssignment($tasks[$id], $agent->model, new Some($agent->name));
            }
        }

        return $assignments;
    }

    /**
     * The agent the name gives the tasks to, unless it takes them itself or runs on its own model.
     *
     * @param  string  $holderName
     * @param  Actor  $giver
     * @return Option<AgentContract>
     */
    private function agentNamed(string $holderName, Actor $giver): Option
    {
        return $this->receivers->named($holderName)
            ->flatMap(
                fn (Actor $holder): Option => $this->agents->findFirst(AgentFilters::forActors($holder->actorId())),
            )
            ->filterNot(static fn (AgentContract $agent): bool => $agent->actorId === $giver->actorId())
            ->filterNot($this->isOnItsOwnModel(...));
    }

    /**
     * Whether a part of the journal says the agent's model is its own.
     */
    private function isOnItsOwnModel(AgentContract $agent): bool
    {
        $sources = $this->journal->extensions()->implementing(OwnModelSource::class)->make();

        $provider = $this->providers->ofDriver($agent->driver)->key();

        return array_any($sources, static fn (OwnModelSource $source): bool => $source->isOwnModel(
            $agent->actorId,
            $provider,
            $agent->model->key(),
        ));
    }
}
