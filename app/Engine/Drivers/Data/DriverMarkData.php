<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a driver's program is shown: its name, the address of its product mark and whether the mark keeps its own colours
 * or takes the text colour.
 */
#[TypeScript]
final class DriverMarkData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $markUrl,
        public readonly bool $hasBrandColours,
    ) {}

    /**
     * The mark of a driver whose product mark keeps its own colours.
     */
    public static function inBrandColours(string $label, string $markUrl): self
    {
        return new self($label, $markUrl, true);
    }

    /**
     * The mark of a driver whose product mark takes the text colour.
     */
    public static function inTextColour(string $label, string $markUrl): self
    {
        return new self($label, $markUrl, false);
    }
}
