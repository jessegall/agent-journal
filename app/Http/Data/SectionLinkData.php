<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A link to one section of a page: its label, address and whether it is the open one.
 */
#[TypeScript]
final class SectionLinkData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isCurrent,
        public readonly bool $needsUser = false,
    ) {}

    /**
     * The link to a section.
     */
    public static function of(string $label, string $href, bool $isCurrent, bool $needsUser = false): self
    {
        return self::from([
            'label' => $label,
            'href' => $href,
            'isCurrent' => $isCurrent,
            'needsUser' => $needsUser,
        ]);
    }
}
