<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\StateTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The state a reader shows as a badge: its word and its tone.
 */
#[TypeScript]
final class ReaderStateData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly StateTone $tone,
    ) {}

    /**
     * The word in its tone.
     */
    public static function of(string $label, StateTone $tone): self
    {
        return new self($label, $tone);
    }
}
