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
     * Making the skill required or optional, then deleting it, unless the journal ships it.
     */
    public static function fromSkill(Skill $skill): self
    {
        $toggle = SkillRequirement::of($skill->is_required)->toPageAction($skill->id);

        $actions = self::of([])->withAction($toggle);

        if ($skill->shipped_key !== null) {
            return $actions;
        }

        return $actions
            ->withDelete(
                DeleteSkillCommand::class,
                $skill->id,
                __('skills.actions.delete_question'),
                __('skills.actions.deleted'),
            );
    }
}
