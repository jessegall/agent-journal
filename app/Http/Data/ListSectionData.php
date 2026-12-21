<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use BackedEnum;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of the lists on a list page: its key, the name in its heading, how many items it holds on all pages together, and
 * whether it holds the rest, which needs no heading when it stands alone.
 */
#[TypeScript]
final class ListSectionData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly int $total,
        public readonly bool $isRest,
    ) {}

    /**
     * A list with a heading of its own.
     */
    public static function of(BackedEnum $section, string $label, int $total): self
    {
        return new self((string) $section->value, $label, $total, false);
    }

    /**
     * The list of what stands in none of the others.
     */
    public static function ofRest(BackedEnum $section, string $label, int $total): self
    {
        return new self((string) $section->value, $label, $total, true);
    }

    /**
     * Whether the list holds any item.
     */
    public function hasItems(): bool
    {
        return $this->total > 0;
    }
}
