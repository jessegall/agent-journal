<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A link a page offers, such as one of its views or filters: its label, where it goes and whether it is the one shown.
 */
#[TypeScript]
final class PageLinkData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isCurrent,
    ) {}

    /**
     * A link with its label and address, marked when it is the page open.
     */
    public static function of(string $label, string $href, bool $isCurrent): self
    {
        return self::from(['label' => $label, 'href' => $href, 'isCurrent' => $isCurrent]);
    }

    /**
     * The action that goes where the link goes, for a menu.
     */
    public function asAction(): PageActionData
    {
        return PageActionData::visit($this->label, $this->href);
    }
}
