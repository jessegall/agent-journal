<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Enums\IconStatus;
use Domain\Skills\Models\Skill;

/**
 * A skill as an item of its list, built from the model.
 */
final class SkillListItemData extends ListPageItemData
{
    /**
     * The skill as an item of the skills list.
     */
    public static function fromSkill(Skill $skill): ListPageItemData
    {
        $item = self::ofWrittenText($skill, Icon::Book, 'skills.show', $skill->description);

        if ($skill->isShipped()) {
            return $item->withIcon(Icon::Lock)->withIconStatus(IconStatus::Faint, __('skills.shipped'));
        }

        return $item;
    }
}
