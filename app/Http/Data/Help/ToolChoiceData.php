<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the shapes a field of a tool takes, by the value that picks it, with the fields of that shape.
 */
#[TypeScript]
final class ToolChoiceData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<ToolFieldData>  $fields
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(ToolFieldData::class)]
        public readonly array $fields,
    ) {}
}
