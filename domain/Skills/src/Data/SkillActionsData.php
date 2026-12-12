<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Http\Data\RecordActionsData;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Http\SkillRequirement;
use Domain\Skills\Models\Skill;

/**
 * A skill's actions in its list item's menu and on its reader, built from the model.
 */
final class SkillActionsData extends RecordActionsData
{
    private const string DELETE_QUESTION = 'Delete this skill?';

    private const string DELETED = 'Skill deleted.';

    /**
     * Making the skill required or optional, then deleting it.
     */
    public static function fromSkill(Skill $skill): self
    {
        $toggle = SkillRequirement::of($skill->is_required)->toPageAction($skill->id);

        return self::of([])
            ->withAction($toggle)
            ->withDelete(DeleteSkillCommand::class, $skill->id, self::DELETE_QUESTION, self::DELETED);
    }
}
