<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The part of a file around a search hit.
 */
#[TypeScript]
final class SearchFileData extends JournalData
{
    /**
     * @param  string  $path
     * @param  list<string>  $lines
     * @param  int  $firstLine
     * @param  Option<int>  $hitLine
     */
    public function __construct(
        public readonly string $path,
        public readonly array $lines,
        public readonly int $firstLine,
        public readonly Option $hitLine = new None(),
    ) {}
}
