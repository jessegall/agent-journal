<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The one value a card shows beside its title as quiet text: a text, such as 12 of 30, or how long its record ran,
 * counted on while it runs.
 */
#[TypeScript]
final class RecordCardValueData extends JournalData
{
    /**
     * @param  Option<string>  $text
     * @param  Option<int>  $elapsedMs
     * @param  bool  $isCounting
     */
    private function __construct(
        public readonly Option $text,
        public readonly Option $elapsedMs,
        public readonly bool $isCounting,
    ) {}

    /**
     * A value written out, such as 12 of 30.
     */
    public static function text(string $text): self
    {
        return new self(new Some($text), new None(), false);
    }

    /**
     * How long the record ran so far, counted on by the page while it runs.
     */
    public static function elapsed(int $elapsedMs, bool $isCounting): self
    {
        return new self(new None(), new Some($elapsedMs), $isCounting);
    }
}
