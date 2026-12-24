<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The findings of one file that is opened in the list of files.
 */
#[TypeScript]
final class OpenedFindingFileData extends JournalData
{
    /**
     * @param  string  $path
     * @param  list<FindingLineData>  $lines
     */
    public function __construct(
        public readonly string $path,
        #[DataCollectionOf(FindingLineData::class)]
        public readonly array $lines,
    ) {}
}
