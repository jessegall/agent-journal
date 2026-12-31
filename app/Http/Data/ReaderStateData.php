<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\StateTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The state a reader shows as a badge: its word and its tone.
 */
#[TypeScript]
final class ReaderStateData extends JournalData
{
    /**
     * @param  string  $label
     * @param  StateTone  $tone
     * @param  Option<string>  $href  where the word leads; none for one that is only shown
     */
    public function __construct(
        public readonly string $label,
        public readonly StateTone $tone,
        public readonly Option $href = new None(),
    ) {}

    /**
     * The word in its tone.
     *
     * @param  string  $label
     * @param  StateTone  $tone
     * @param  Option<string>  $href
     * @return self
     */
    public static function of(string $label, StateTone $tone, Option $href = new None()): self
    {
        return new self($label, $tone, $href);
    }
}
