<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Scripting\Attributes\Help;
use App\Engine\Scripting\Enums\ScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A value a script reads or gives, with its type in words and one line of help.
 */
#[TypeScript]
final class ScriptValueData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $type
     * @param  Option<string>  $help  one line about the value; none when it has none
     */
    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly Option $help = new None(),
    ) {}

    /**
     * The value a property of a values class holds.
     */
    public static function fromReflectedProperty(ReflectedProperty $property): self
    {
        $phpType = $property->namedType()->getOrElse('mixed');
        $help = $property->findAttribute(Help::class)->map(static fn (Help $found): string => $found->text());

        return self::from([
            'name' => $property->name(),
            'type' => self::typeOf($phpType),
            'help' => $help,
        ]);
    }

    /**
     * The type in words, for a PHP type a script reads; the PHP type itself for any other.
     */
    private static function typeOf(string $phpType): string
    {
        return match ($phpType) {
            'string' => ScriptType::Text->label(),
            'int', 'float' => ScriptType::Number->label(),
            'bool' => ScriptType::YesNo->label(),
            'array' => ScriptType::List->label(),
            default => $phpType,
        };
    }
}
