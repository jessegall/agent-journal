<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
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
        $href = route('skills.show', $skill->id);

        return self::of($skill->id, $skill->shownTitle(), Icon::Book, $href)->withLine(self::lineOf($skill));
    }

    /**
     * What stands below its name: that it is a draft, or what it is.
     */
    private static function lineOf(Skill $skill): string
    {
        if ($skill->isDraft()) {
            return __('core.editor.draft_line');
        }

        return $skill->description;
    }
}
