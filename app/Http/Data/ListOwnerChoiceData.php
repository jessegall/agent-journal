<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Dto\OwnerGroup;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat, or another group, a list can be narrowed to: its name, who works there, its mark and how many records it holds.
 */
#[TypeScript]
final class ListOwnerChoiceData extends JournalData
{
    /**
     * @param  string  $label
     * @param  string  $href
     * @param  bool  $isCurrent
     * @param  int  $count
     * @param  Option<string>  $detail  who works there, beside its name
     * @param  Option<Icon>  $icon  none for all of them together
     * @param  Option<DriverMarkData>  $mark  the mark of the agent's driver, in place of the icon
     */
    public function __construct(
        public readonly string $label,
        public readonly string $href,
        public readonly bool $isCurrent,
        public readonly int $count,
        public readonly Option $detail = new None(),
        public readonly Option $icon = new None(),
        public readonly Option $mark = new None(),
    ) {}

    /**
     * The choice of a group.
     */
    public static function ofGroup(OwnerGroup $group, string $href, bool $isCurrent, int $count): self
    {
        return self::from([
            'label' => $group->label,
            'href' => $href,
            'isCurrent' => $isCurrent,
            'count' => $count,
            'detail' => $group->detail,
            'icon' => $group->icon,
            'mark' => $group->mark,
        ]);
    }
}
