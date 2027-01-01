<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notice a page shows in place of its items, such as the notice of an empty list.
 */
#[TypeScript]
final class PageNoticeData extends JournalData
{
    /**
     * @param  Icon  $icon
     * @param  string  $title
     * @param  Option<string>  $text
     */
    public function __construct(
        public readonly Icon $icon,
        public readonly string $title,
        public readonly Option $text,
    ) {}

    /**
     * The notice with its icon, title and text.
     */
    public static function of(Icon $icon, string $title, string $text): self
    {
        return self::from([
            'icon' => $icon,
            'title' => $title,
            'text' => $text,
        ]);
    }

    /**
     * The notice with its icon and title, and no text under it.
     */
    public static function titled(Icon $icon, string $title): self
    {
        return self::from([
            'icon' => $icon,
            'title' => $title,
        ]);
    }

    /**
     * The notice of a terminal, with its title and no text under it.
     */
    public static function ofTerminal(string $title): self
    {
        return self::titled(Icon::Terminal, $title);
    }
}
