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
            $word = match (true) {
                $skill->partsWithNewVersion() !== [] => __('core.shipped.new_version'),
                $skill->changedParts() !== [] => __('core.shipped.changed'),
                default => __('skills.shipped'),
            };

            return $item->withIconStatus(IconStatus::Faint, $word);
        }

        return $item;
    }
}
