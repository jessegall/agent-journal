<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Enums\BadgeColour;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A short word about a record on its line in a list, with a dot in front in its colour.
 */
#[TypeScript]
final class ListBadgeData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly BadgeColour $colour,
    ) {}

    /**
     * The badge of a name, in the colour of the key that every spelling of it shares.
     */
    public static function named(string $name, string $key): self
    {
        return new self($name, BadgeColour::forKey($key));
    }
}
