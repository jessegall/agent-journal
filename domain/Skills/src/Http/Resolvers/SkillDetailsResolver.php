<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Publishing\Models\AgentPublication;
use App\Http\Data\EditorDetailData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Skills\Http\Requests\SkillRequest;
use Domain\Skills\Publishing\SkillFileSource;
use Override;

/**
 * When to read the skill the address names, whether every agent must, and its facts.
 *
 * @implements PageResolver<list<EditorDetailData>>
 */
final readonly class SkillDetailsResolver implements PageResolver
{
    public function __construct(private SkillRequest $request, private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $skill = $this->request->record();
        $file = SkillFileSource::pathOf($skill->asResource())->key();
        $holders = AgentPublication::query()->inUse()->holdingFile($file)->count();
        $agents = trans_choice('skills.from_skill.agents', $holders, ['count' => $holders]);

        $details = [
            EditorDetailData::text(
                'description',
                __('skills.editor.when_to_read'),
                $skill->description,
                __('skills.editor.when_to_read_placeholder'),
            ),
            EditorDetailData::switch('required', __('skills.editor.required'), $skill->is_required),
            EditorDetailData::fact('agents', __('skills.from_skill.agents_label'), $agents),
        ];

        if (! $skill->isDraft()) {
            $details[] = EditorDetailData::fact('folder', __('skills.editor.folder'), $skill->folder_name);
        }

        $author = $skill->isShipped() ? __('core.editor.journal') : $this->names->nameOf($skill->actor_id);

        return [
            ...$details,
            EditorDetailData::fact('number', __('core.editor.number'), (string) $skill->number),
            EditorDetailData::fact('author', __('core.editor.made_by'), $author),
        ];
    }
}
