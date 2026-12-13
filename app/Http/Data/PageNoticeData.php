<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notice a page shows in place of its items, such as the notice of an empty list.
 */
#[TypeScript]
final class PageNoticeData extends JournalData
{
    public function __construct(
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string $text,
    ) {}

    /**
     * The notice with its icon, title and text.
     */
    public static function of(Icon $icon, string $title, string $text): self
    {
        return new self($icon, $title, $text);
    }
}
