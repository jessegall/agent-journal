<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\RecordActionsData;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Http\SkillRequirement;
use Domain\Skills\Models\Skill;
use Domain\Skills\Support\SkillFormFactory;

/**
 * A skill's actions in its list item's menu and on its reader, built from the model.
 */
final class SkillActionsData extends RecordActionsData
{
    /**
     * Editing the skill, making it required or optional, then deleting it.
     */
    public static function fromSkill(Skill $skill): self
    {
        $toggle = SkillRequirement::of($skill->is_required)->toPageAction($skill->id);

        $address = ReaderActionAddress::of(UpdateSkillCommand::class, $skill->id, [
            'notice' => __('skills.actions.saved'),
        ]);

        $edit = SkillFormFactory::edit($address, $skill->name, $skill->description, $skill->body);

        return self::of([])
            ->withPrimaryForm(__('skills.actions.edit'), $edit)
            ->withAction($toggle)
            ->withDelete(DeleteSkillCommand::class, $skill->id, __('skills.actions.delete_question'), __('skills.actions.deleted'));
    }
}
