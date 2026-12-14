<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;

/**
 * A run of one block of a script for an actor: which block, what started it, the values it started with and, for a run
 * that already ran, its steps.
 */
final class CreateScriptRunRecordData extends JournalData
{
    /**
     * @param  int  $block  the place of the block among the blocks of its trigger
     * @param  string  $actorType  the key of the actor's type, such as Agent
     * @param  string  $trigger  the full name of the trigger
     * @param  string  $occurrenceKey  what tells this occurrence of the trigger apart; empty for a hook
     * @param  ScriptValuesData  $values  what the block reads, by name
     * @param  list<ScriptRunStepData>  $steps  the steps a run that already ran took; none for a run still to go
     */
    public function __construct(
        public readonly int $block,
        public readonly string $actorType,
        public readonly string $trigger,
        #[Present]
        public readonly string $occurrenceKey,
        public readonly ScriptValuesData $values,
        #[DataCollectionOf(ScriptRunStepData::class)]
        public readonly array $steps,
    ) {}
}
