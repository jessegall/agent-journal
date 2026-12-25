<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a list and the cover say of a book beside its text: how many of its pages are written, its project, who writes it
 * and when it changed last.
 */
#[TypeScript]
final class BookFactsData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $href
     * @param  string  $title
     * @param  Option<string>  $summary
     * @param  int  $pageCount
     * @param  int  $writtenCount
     * @param  Option<string>  $project
     * @param  Option<BookWriterData>  $writer
     * @param  Carbon  $changedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $href,
        public readonly string $title,
        public readonly Option $summary,
        public readonly int $pageCount,
        public readonly int $writtenCount,
        public readonly Option $project,
        public readonly Option $writer,
        public readonly Carbon $changedAt,
    ) {}
}
