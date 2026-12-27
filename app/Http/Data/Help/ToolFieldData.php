<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One field a tool takes or gives back, as its schema says it: what it holds, whether it is always there, the values it
 * allows, the fields inside it, and what stands for it in an example.
 */
#[TypeScript]
final class ToolFieldData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $typeLabel  what it holds and its limits, such as number, 0 to 50
     * @param  bool  $isRequired  whether each call or answer has it
     * @param  bool  $isList  whether it holds a list of what its fields or its example say
     * @param  Option<string>  $mark  the words beside it, such as Required
     * @param  Option<string>  $description  as safe HTML
     * @param  list<string>  $values  those it allows; none when it takes any
     * @param  list<ToolFieldData>  $fields
     * @param  list<ToolChoiceData>  $choices  the shapes to choose from
     * @param  Option<ToolExampleData>  $example  none for a field that holds others
     */
    public function __construct(
        public readonly string $name,
        public readonly string $typeLabel,
        public readonly bool $isRequired,
        public readonly bool $isList = false,
        public readonly Option $mark = new None(),
        public readonly Option $description = new None(),
        public readonly array $values = [],
        #[DataCollectionOf(self::class)]
        public readonly array $fields = [],
        #[DataCollectionOf(ToolChoiceData::class)]
        public readonly array $choices = [],
        public readonly Option $example = new None(),
    ) {}

    /**
     * Whether each call gives it: it is required, or its one value says which shape its object has.
     */
    public function isInEveryCall(): bool
    {
        return $this->isRequired || count($this->values) === 1;
    }
}
