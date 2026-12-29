<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One screen in the rows: its title, its size and where it opens.
 */
#[TypeScript]
final class ScreenEntryData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $size
     * @param  string  $href
     * @param  Option<string>  $line  why it cannot be seen now
     */
    public function __construct(
        public readonly string $title,
        public readonly string $size,
        public readonly string $href,
        public readonly Option $line,
    ) {}
}
