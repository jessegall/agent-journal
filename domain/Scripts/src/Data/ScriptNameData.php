<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Reflector;
use Domain\Scripts\Attributes\WordOf;
use Domain\Scripts\Contracts\DispatchableCommand;
use Domain\Scripts\Contracts\ScriptTrigger;
use Domain\Scripts\Language\GroupedName;
use Domain\Scripts\Language\RegisteredDispatch;
use Domain\Scripts\Language\RegisteredTrigger;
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
     * @param  list<ScriptValueData>  $values
     * @param  Option<string>  $valuesName  what a block calls its values, such as event; none for a name with none
     */
    public function __construct(
        public readonly string $name,
        public readonly string $key,
        #[DataCollectionOf(ScriptValueData::class)]
        public readonly array $values,
        public readonly Option $valuesName,
    ) {}

    /**
     * A trigger with the values a block reads.
     */
    public static function fromRegisteredTrigger(RegisteredTrigger $registered): self
    {
        $name = self::named($registered, $registered->trigger);

        return clone ($name, ['valuesName' => new Some($registered->valuesName())]);
    }

    /**
     * A command with the values a DISPATCH names.
     */
    public static function fromRegisteredDispatch(RegisteredDispatch $registered): self
    {
        return self::named($registered, $registered->command);
    }

    /**
     * The name with the values of its word.
     */
    private static function named(GroupedName $registered, ScriptTrigger|DispatchableCommand $word): self
    {
        $values = Reflector::of(WordOf::of($word)->values)->properties();

        return self::from([
            'name' => $registered->name(),
            'key' => $registered->key(),
            'values' => ScriptValueData::collect($values),
        ]);
    }
}
