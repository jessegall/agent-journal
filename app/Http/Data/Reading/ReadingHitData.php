<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One place that holds the words searched for: its heading, the text around the words, and the page it stands on where
 * that is another name than the heading.
 */
#[TypeScript]
final class ReadingHitData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $href
     * @param  Option<string>  $excerpt
     * @param  Option<string>  $place
     * @param  bool  $isName  whether the title is a name from code, which shows in its letters
     */
    public function __construct(
        public readonly string $title,
        public readonly string $href,
        public readonly Option $excerpt,
        public readonly Option $place,
        public readonly bool $isName = false,
    ) {}
}
