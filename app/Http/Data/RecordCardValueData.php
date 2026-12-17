<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The one value a card shows beside its title as quiet text: a text, such as 12 of 30, or how long its record ran,
 * counted on while it runs.
 */
#[TypeScript]
final class RecordCardValueData extends JournalData
{
    private function __construct(
        public readonly string|null $text,
        public readonly int|null $elapsedMs,
        public readonly bool $isCounting,
    ) {}

    /**
     * A value written out, such as 12 of 30.
     */
    public static function text(string $text): self
    {
        return new self($text, null, false);
    }

    /**
     * How long the record ran so far, counted on by the page while it runs.
     */
    public static function elapsed(int $elapsedMs, bool $isCounting): self
    {
        return new self(null, $elapsedMs, $isCounting);
    }
}
