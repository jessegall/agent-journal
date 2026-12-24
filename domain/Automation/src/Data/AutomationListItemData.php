<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An automation list row with the time of its visible check status.
 */
#[TypeScript]
final class AutomationListItemData extends ListPageItemData
{
    /**
     * @param  Option<string>  $line
     * @param  Option<string>  $href
     * @param  Option<string>  $section
     * @param  Option<string>  $checkedAt
     */
    public function __construct(
        string $key,
        string $label,
        Option $line,
        Icon $icon,
        Option $href = new None(),
        Option $section = new None(),
        public readonly Option $checkedAt = new None(),
    ) {
        parent::__construct($key, $label, $line, $icon, href: $href, section: $section);
    }

    /**
     * The row with the moment of its displayed check status.
     *
     * @param  Option<string>  $at
     */
    public function withCheckTime(Option $at): self
    {
        return clone ($this, ['checkedAt' => $at]);
    }
}
