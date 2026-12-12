<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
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

        return self::of($skill->id, $skill->name, Icon::Book, $href)->withLine($skill->description);
    }
}
