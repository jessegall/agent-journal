<?php

declare(strict_types=1);

namespace Domain\Skills\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\InstructionPreviewData;
use App\Http\Pages\Contracts\InstructionPreviewExtension;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\ProjectSkillReader;
use Override;

/**
 * Says in an agent's preview which skills it reads from its project in place of the journal's.
 */
final readonly class ReplacedSkillPreviewExtension implements InstructionPreviewExtension
{
    public function __construct(private ProjectSkillReader $projectSkills) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(InstructionPreviewData $preview, Actor $agent): InstructionPreviewData
    {
        $paths = $this->projectSkills->pathsOf($agent);
        $replaced = Skill::offeredQuery()->inFolders(array_keys($paths))->oldestNumberFirst()->get();
        $added = $preview;

        foreach ($replaced as $skill) {
            $note = __('skills.instructions.replaced', [
                'number' => $skill->number,
                'name' => $skill->name,
                'path' => $paths[$skill->folder_name],
            ]);

            $added = $added->withNote($note);
        }

        return $added;
    }
}
