<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Http\Data\RecordReaderData;
use Domain\Skills\Http\SkillRequirement;
use Domain\Skills\Models\Skill;

/**
 * A skill as the reader beside its list shows it, built from the model.
 */
final class SkillReaderData extends RecordReaderData
{
    /**
     * The skill with its description and its body.
     */
    public static function fromSkill(Skill $skill): RecordReaderData
    {
        $toggle = SkillRequirement::of($skill->is_required);

        return self::titled($skill->name)
            ->withMeta(__('skills.from_skill.with_meta', ['number' => $skill->number, 'folder' => $skill->folder_name]))
            ->withSubtitle($skill->description)
            ->withState($toggle->stateLabel(), $toggle->tone())
            ->withMarkdownBody($skill->body);
    }
}
