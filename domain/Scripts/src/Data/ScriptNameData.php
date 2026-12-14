<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A name a domain registered, such as a trigger or a command, with its short key, the name its values have in a block
 * and the values it has.
 */
#[TypeScript]
final class ScriptNameData extends JournalData
{
    /**
     * @param  string  $name  the full name, such as Journal.Tasks.Events.TaskCreated
     * @param  string  $key  the last part, such as TaskCreated
     * @param  string  $valuesName  what a block calls its values, such as event; empty for a name with none
     * @param  list<ScriptValueData>  $values
     */
    public function __construct(
        public readonly string $name,
        public readonly string $key,
        public readonly string $valuesName,
        #[DataCollectionOf(ScriptValueData::class)]
        public readonly array $values,
    ) {}
}
