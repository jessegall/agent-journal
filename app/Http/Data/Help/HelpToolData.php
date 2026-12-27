<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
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
     * @param  Option<ToolAnswerData>  $answer  none for a tool whose answer nobody recorded, such as one of a plugin
     * @param  list<ReadingLinkData>  $related
     */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        #[DataCollectionOf(ToolFieldData::class)]
        public readonly array $fields,
        public readonly Option $answer,
        #[DataCollectionOf(ReadingLinkData::class)]
        public readonly array $related,
    ) {}
}
