<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One file whose name answers a search.
 */
#[TypeScript]
final class ProjectFoundFileData extends JournalData
{
    /**
     * @param  string  $path  its path from the project
     * @param  list<int>  $marks  the places of the typed letters in the path, counted as a browser counts a text
     */
    public function __construct(
        public readonly string $path,
        public readonly array $marks,
    ) {}
}
