<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Engine\Data\JournalData;
use App\Engine\Reflection\ReflectedProperty;
use App\Engine\Scripting\Attributes\Help;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A value a script reads or gives, with its type in words and one line of help.
 */
#[TypeScript]
final class ScriptValueData extends JournalData
{
    private const array TYPE_WORDS = [
        'string' => 'text',
        'int' => 'number',
        'float' => 'number',
        'bool' => 'yes or no',
        'array' => 'list',
    ];

    public function __construct(
        public readonly string $name,
        public readonly string $type,
        public readonly string $help,
    ) {}

    /**
     * The value a property of a values class holds.
     */
    public static function ofProperty(ReflectedProperty $property): self
    {
        $phpType = $property->namedType()->getOrElse('mixed');
        $help = $property->findAttribute(Help::class)->map(static fn (Help $found): string => $found->text());

        return self::from([
            'name' => $property->name(),
            'type' => self::TYPE_WORDS[$phpType] ?? $phpType,
            'help' => $help->getOrElse(''),
        ]);
    }
}
