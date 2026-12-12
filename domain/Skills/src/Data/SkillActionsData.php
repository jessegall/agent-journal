<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Models\Skill;

/**
 * A skill's actions, in its list item's menu, built from the model.
 */
final class SkillActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this skill?';

    private const string DELETED = 'Skill deleted.';

    /**
     * Deleting the skill, once it is confirmed.
     */
    public static function fromSkill(Skill $skill): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteSkillCommand::class,
            $skill->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
