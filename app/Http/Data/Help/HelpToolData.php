<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use App\Http\Data\Reading\ReadingLinkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The page about a tool: its name, what it does, the fields it takes and the help about its subject.
 */
#[TypeScript]
final class HelpToolData extends JournalData
{
    /**
     * @param  string  $name
     * @param  string  $description  as safe HTML
     * @param  list<ToolFieldData>  $fields  the ones a call needs first
     * @param  list<ReadingLinkData>  $related
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        #[DataCollectionOf(ToolFieldData::class)]
        public readonly array $fields,
        #[DataCollectionOf(ReadingLinkData::class)]
        public readonly array $related,
    ) {}
}
