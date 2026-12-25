<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\Builders\ListGroupDataBuilder;
use App\Http\Dto\OwnerGroupTally;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\ListGroupMenu;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The records of one chat, or of another owner, on a list page: its name, who works there, its mark, how many records it
 * holds, how many of them it does not show yet, and its menu.
 */
#[TypeScript]
#[Buildable]
final class ListGroupData extends JournalData
{
    use ListGroupDataBuilder;

    /**
     * @param  string  $key
     * @param  Option<string>  $section  the key of the section it stands in; none on a page without sections
     * @param  string  $label
     * @param  Option<string>  $detail  who works there, beside its name
     * @param  Icon  $icon
     * @param  Option<DriverMarkData>  $mark  the mark of the agent's driver, in place of the icon
     * @param  int  $total
     * @param  int  $hiddenCount
     * @param  bool  $isFolded  whether it starts folded
     * @param  bool  $isGone  whether its agent was deleted
     * @param  bool  $hasHead  whether its name stands above its records; not for the one chosen, within a section
     * @param  MenuData  $menu
     * @param  Option<PageActionData>  $handOver  the way to give away all a deleted agent left
     */
    public function __construct(
        public readonly string $key,
        public readonly Option $section,
        public readonly string $label,
        public readonly Option $detail,
        public readonly Icon $icon,
        public readonly Option $mark,
        public readonly int $total,
        public readonly int $hiddenCount,
        public readonly bool $isFolded,
        public readonly bool $isGone,
        public readonly bool $hasHead,
        public readonly MenuData $menu,
        public readonly Option $handOver,
    ) {}

    /**
     * The group as it stands in a list.
     *
     * @param  OwnerGroupTally  $tally
     * @param  int  $size  how many of its records it shows at most
     * @param  bool  $isFolded
     * @param  bool  $hasHead
     * @param  Option<PageActionData>  $handOver
     * @return self
     */
    public static function of(
        OwnerGroupTally $tally,
        int $size,
        bool $isFolded,
        bool $hasHead,
        Option $handOver = new None(),
    ): self {
        $group = $tally->group;

        $menu = ListGroupMenu::ofGroup($tally->key(), $group);

        return self::builder()
            ->key($tally->key())
            ->section($tally->section)
            ->label($group->label)
            ->detail($group->detail)
            ->icon($group->icon)
            ->mark($group->mark)
            ->total($tally->total())
            ->hiddenCount(max(0, $tally->total() - $size))
            ->isFolded($isFolded)
            ->isGone($group->isGone)
            ->hasHead($hasHead)
            ->menu($menu)
            ->handOver($handOver)
            ->build();
    }
}
