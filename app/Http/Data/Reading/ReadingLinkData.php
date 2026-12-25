<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A link of a reading page: its words and its address, with the icon before them and the note at the right end where it
 * has those.
 */
#[TypeScript]
final class ReadingLinkData extends JournalData
{
    /**
     * @param  string  $label
     * @param  string  $href
     * @param  Option<Icon>  $icon
     * @param  Option<string>  $note  where it leads or how much is there, in a word or two
     * @param  Option<ReadingMark>  $mark
     */
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly Option $icon = new None(),
        public readonly Option $note = new None(),
        public readonly Option $mark = new None(),
    ) {}
}
