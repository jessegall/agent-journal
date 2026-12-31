<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use App\Http\Data\ShippedCommands;
use Domain\Skills\Commands\BringBackSkill\BringBackSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\KeepSkillText\KeepSkillTextCommand;
use Domain\Skills\Commands\ResetSkill\ResetSkillCommand;
use Domain\Skills\Commands\TakeBackSkillReset\TakeBackSkillResetCommand;
use Domain\Skills\Http\SkillRequirement;
use Domain\Skills\Models\Skill;

/**
 * A skill's actions in its list item's menu and on its reader, built from the model.
 */
final class SkillActionsData extends RecordActionsData
{
    /**
     * Making the skill required or optional, what a user does with a shipped one, then deleting it; a deleted one is
     * only put back.
     */
    public static function fromSkill(Skill $skill): self
    {
        if ($skill->isRemoved()) {
            $bringBack = PageActionData::ofCommand(__('core.shipped.bring_back'), BringBackSkillCommand::class, $skill->id);

            return self::of([])->withAction($bringBack);
        }

        $toggle = SkillRequirement::of($skill->is_required)->toPageAction($skill->id);
        $actions = self::of([])->withAction($toggle);

        if ($skill->isShipped()) {
            $actions = $actions->withShippedActions($skill, $skill->id, self::shippedCommands(), self::partLabels());
        }

        if ($skill->isShipped() && $skill->isEssential()) {
            return $actions;
        }

        return $actions->withDelete(
            DeleteSkillCommand::class,
            $skill->id,
            __('skills.actions.delete_question'),
            __('skills.actions.deleted'),
        );
    }

    /**
     * The word for each part of a shipped skill.
     *
     * @return array<string, string>
     */
    public static function partLabels(): array
    {
        return [
            Skill::TEXT_PART => __('skills.parts.text'),
            Skill::REQUIRED_PART => __('skills.editor.required'),
            Skill::TRIGGERS_PART => __('skills.parts.triggers'),
        ];
    }

    /**
     * The commands of the shipped parts of a skill.
     */
    public static function shippedCommands(): ShippedCommands
    {
        return new ShippedCommands(
            ResetSkillCommand::class,
            KeepSkillTextCommand::class,
            TakeBackSkillResetCommand::class,
        );
    }
}
