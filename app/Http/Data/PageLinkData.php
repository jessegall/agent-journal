<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A link a page offers, such as one of its views or filters: its label, where it goes, whether it is the one shown,
 * how many records it holds for a list that counts them, and the icon a view shows with.
 */
#[TypeScript]
final class PageLinkData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isCurrent,
        public readonly int|Optional $count = new Optional(),
        public readonly Icon|Optional $icon = new Optional(),
    ) {}

    /**
     * A link with its label and address, marked when it is the page open.
     */
    public static function of(string $label, string $href, bool $isCurrent): self
    {
        return self::from(['label' => $label, 'href' => $href, 'isCurrent' => $isCurrent]);
    }

    /**
     * The link with how many records it holds.
     */
    public function withCount(int $count): self
    {
        return clone ($this, ['count' => $count]);
    }

    /**
     * The link with the icon it shows with.
     */
    public function withIcon(Icon $icon): self
    {
        return clone ($this, ['icon' => $icon]);
    }

    /**
     * The action that goes where the link goes, for a menu.
     */
    public function asAction(): PageActionData
    {
        return PageActionData::visit($this->label, $this->href);
    }
}
