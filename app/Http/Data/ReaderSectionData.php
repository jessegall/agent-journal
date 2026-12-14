<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A titled part of a record a reader shows, made of lines, such as a record's log.
 */
#[TypeScript]
final class ReaderSectionData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<ReaderLineData>  $lines
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(ReaderLineData::class)]
        public readonly array $lines,
    ) {}
}
