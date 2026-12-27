<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a tool gives back: what it holds, the fields inside it, and what stands for an answer without fields.
 */
#[TypeScript]
final class ToolAnswerData extends JournalData
{
    /**
     * @param  string  $typeLabel  what it holds, such as text
     * @param  bool  $isList  whether it is a list of what its fields or its example say
     * @param  list<ToolFieldData>  $fields
     * @param  Option<ToolExampleData>  $example  none for an answer with fields
     */
    public function __construct(
        public readonly string $typeLabel,
        public readonly bool $isList,
        #[DataCollectionOf(ToolFieldData::class)]
        public readonly array $fields,
        public readonly Option $example = new None(),
    ) {}
}
