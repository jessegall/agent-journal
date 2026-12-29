<?php

declare(strict_types=1);

namespace App\Http\Data\Help;

use App\Engine\Data\JournalData;
use App\Http\Data\Reading\ReadingLinkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One first page an extension fills: its title, its line and its subjects.
 */
#[TypeScript]
final class HelpFrontData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $line
     * @param  list<ReadingLinkData>  $subjects
     */
    public function __construct(
        public readonly string $title,
        public readonly string $line,
        #[DataCollectionOf(ReadingLinkData::class)]
        public readonly array $subjects,
    ) {}
}
