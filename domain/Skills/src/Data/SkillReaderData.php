<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Publishing\Models\AgentPublication;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Skills\Http\SkillRequirement;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\SkillFileSource;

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
        $destination = SkillFileSource::pathOf($skill)->key();
        $holders = AgentPublication::query()->inUse()->holdingFile($destination)->count();

        return self::titled($skill->name)
            ->withIcon(Icon::Book)
            ->withMeta(__('skills.from_skill.with_meta', ['number' => $skill->number, 'folder' => $skill->folder_name]))
            ->withSubtitle($skill->description)
            ->withState($toggle->stateLabel(), $toggle->tone())
            ->withField(__('skills.from_skill.agents_label'), trans_choice('skills.from_skill.agents', $holders, ['count' => $holders]))
            ->withMarkdownBody($skill->body);
    }
}
