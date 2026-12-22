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
    /**
     * Making the skill required or optional, then deleting it; none for a skill the journal ships, which stays as it is.
     */
    public static function fromSkill(Skill $skill): self
    {
        if ($skill->isShipped()) {
            return self::of([]);
        }

        $toggle = SkillRequirement::of($skill->is_required)->toPageAction($skill->id);

        return self::of([])->withAction($toggle)
            ->withDelete(
                DeleteSkillCommand::class,
                $skill->id,
                __('skills.actions.delete_question'),
                __('skills.actions.deleted'),
            );
    }
}
