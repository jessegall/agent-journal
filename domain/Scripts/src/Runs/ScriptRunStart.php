<?php

declare(strict_types=1);

namespace Domain\Scripts\Runs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\RegisteredScope;
use App\Engine\Scripting\RegisteredTrigger;
use Domain\Scripts\Commands\CreateScriptRunRecord\CreateScriptRunRecordCommand;
use Domain\Scripts\Data\CreateScriptRunRecordData;
use Domain\Scripts\Data\ScriptRunStepData;
use Domain\Scripts\Data\ScriptValuesData;
use Domain\Scripts\Dtos\ActorPayload;

/**
 * What a run of one block for an actor starts from: the block, its trigger, the actor and its type, and the occurrence
 * of the trigger.
 */
final readonly class ScriptRunStart
{
    public function __construct(
        public CachedBlock $cached,
        public RegisteredTrigger $trigger,
        public Actor $actor,
        public RegisteredScope $type,
        public string $occurrenceKey,
    ) {}

    /**
     * The command that writes the run down with the values its trigger gave, and the steps of a run that already ran.
     *
     * @param  object  $values
     * @param  list<ScriptRunStepData>  $steps
     * @return CreateScriptRunRecordCommand
     */
    public function commandOf(object $values, array $steps): CreateScriptRunRecordCommand
    {
        $data = CreateScriptRunRecordData::from([
            'block' => $this->cached->index,
            'actorType' => $this->type->key(),
            'trigger' => $this->trigger->name(),
            'occurrenceKey' => $this->occurrenceKey,
            'values' => $this->savedValuesOf($values),
            'steps' => $steps,
        ]);

        $actorId = $this->actor->getKey();

        return new CreateScriptRunRecordCommand($this->cached->scriptId, $this->cached->revisionId, $actorId, $data);
    }

    /**
     * What the block reads, by name: the trigger's values and the actor.
     *
     * @param  object  $values
     * @return ScriptValuesData
     */
    private function savedValuesOf(object $values): ScriptValuesData
    {
        $actor = ActorPayload::from([
            'id' => $this->actor->getKey(),
            'name' => $this->actor->name(),
            'type' => $this->type->name(),
        ]);

        return ScriptValuesData::byName([$this->trigger->valuesName() => $values, 'actor' => $actor]);
    }
}
