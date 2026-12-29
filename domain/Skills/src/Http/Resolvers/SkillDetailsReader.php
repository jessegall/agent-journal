<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorDetailData;
use App\Http\Pages\Contracts\PageReader;
use Domain\Skills\Events\SkillEvent;
use Domain\Skills\Http\Requests\SkillRequest;
use Domain\Skills\Models\Skill;
use Domain\Skills\Publishing\SkillFileSource;
use Override;

/**
 * When to read the skill the address names, whether every agent must, and its facts.
 *
 * @implements PageReader<list<EditorDetailData>>
 */
final readonly class SkillDetailsReader implements PageReader
{
    public function __construct(private SkillRequest $request, private ActorNameReader $names) {}

    /**
     * Gives the record that receives the page signals.
     */
    private function place(): RecordReference
    {
        return RecordReference::to(Skill::class, $this->request->recordId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): array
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

        return [
            ...$details,
            EditorDetailData::fact('number', __('core.editor.number'), (string) $skill->number),
            EditorDetailData::fact('author', __('core.editor.made_by'), $this->authorNameOf($skill)),
        ];
    }

    /**
     * Who made the skill: the journal itself for one that comes with it.
     */
    private function authorNameOf(Skill $skill): string
    {
        if ($skill->isShipped()) {
            return __('core.editor.journal');
        }

        return $this->names->nameOrGone($skill->actor_id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        $place = $this->place();
        $signals = [];

        $signals[] = ['broadcastName' => DataResolver::broadcastNameAt(SkillEvent::class, $place)];

        return $signals;
    }
}
