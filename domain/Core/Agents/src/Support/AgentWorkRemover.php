<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\DeletesWork;
use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Data\DeleteAgentWorkData;
use Domain\Core\Agents\Dto\AgentWorkOutcome;
use Domain\Core\Agents\Models\Agent;

/**
 * Deletes what agents made at their work: every record that belongs to them, of each kind a command marked with DeletesWork
 * deletes. Each goes by a command of its own, so one that has to stay keeps none of the others.
 */
#[ReadsWholeTable('only when somebody deletes what an agent made')]
final readonly class AgentWorkRemover
{
    /**
     * The most agents one call cleans up after.
     */
    public const int AGENTS_LIMIT = 20;

    /**
     * The most records of one kind one call deletes; the next call takes the rest.
     */
    private const int RECORDS_LIMIT = 200;

    public function __construct(
        private Journal $journal,
        private CommandBus $commands,
        private CurrentActor $current,
        private RecordTypeRegistry $types,
    ) {}

    /**
     * How many records of each kind the agents made; refused for an agent that is not below the actor.
     *
     * @param  DeleteAgentWorkData  $data
     * @return array<string, int>
     */
    public function countsOf(DeleteAgentWorkData $data): array
    {
        $counts = [];

        foreach ($this->idsByModel($data) as $model => $ids) {
            $counts[self::typeOf($model)] = count($ids);
        }

        return $counts;
    }

    /**
     * Deletes what the agents made; refused for an agent that is not below the actor.
     */
    public function handle(DeleteAgentWorkData $data): AgentWorkOutcome
    {
        $commands = $this->commandsByModel();
        $records = [];
        $kept = [];

        foreach ($this->idsByModel($data) as $model => $ids) {
            $records[self::typeOf($model)] = count($ids);

            $kept = [...$kept, ...$this->deleteAll($model, $ids, $commands[$model])];
        }

        return new AgentWorkOutcome($records, $kept);
    }

    /**
     * Deletes the records and gives why one stays, by its reference. One that went with a record deleted just before it,
     * such as a comment on a document, is passed over.
     *
     * @param  class-string<RootModel>  $model
     * @param  list<string>  $ids
     * @param  class-string<Command>  $command
     * @return array<string, string>
     */
    private function deleteAll(string $model, array $ids, string $command): array
    {
        $kept = [];

        foreach ($ids as $id) {
            if ($model::query()->whereKey($id)->doesntExist()) {
                continue;
            }

            try {
                $this->commands->dispatch(new $command($id));
            } catch (DomainRefusal $refusal) {
                $reference = new RecordReference(self::typeOf($model), $id);

                $kept[$reference->toText()] = $refusal->messageForAgent();
            }
        }

        return $kept;
    }

    /**
     * The ids of what the agents made, by the kind of record; a kind they made none of is left out.
     *
     * @param  DeleteAgentWorkData  $data
     * @return array<class-string<RootModel>, list<string>>
     */
    private function idsByModel(DeleteAgentWorkData $data): array
    {
        $actorIds = array_map($this->actorIdOf(...), $data->agents);
        $found = [];

        foreach (array_keys($this->commandsByModel()) as $model) {
            $ids = $model::query()->whereIn('actor_id', $actorIds)->limit(self::RECORDS_LIMIT)->textsOf('id');

            if ($ids !== []) {
                $found[$model] = $ids;
            }
        }

        return $found;
    }

    /**
     * The command that deletes each kind of record agents make at their work.
     *
     * @return array<class-string<RootModel>, class-string<Command>>
     */
    private function commandsByModel(): array
    {
        $commands = [];

        foreach ($this->journal->commands()->withAttribute(DeletesWork::class)->all() as $command) {
            $commands[$command->attribute(DeletesWork::class)->model] = $command->name;
        }

        return $commands;
    }

    /**
     * The name of this kind of record, such as task.
     *
     * @param  class-string<RootModel>  $model
     * @return string
     */
    private static function typeOf(string $model): string
    {
        return new $model()->getMorphClass();
    }

    /**
     * The actor of the agent; refused for one that does not stand below the actor.
     */
    private function actorIdOf(string $agentId): string
    {
        $agent = Agent::query()->findOrFail($this->types->idOf(Agent::class, $agentId));

        $agent->assertCleanableBy($this->current->actor());

        return $agent->actor_id;
    }
}
