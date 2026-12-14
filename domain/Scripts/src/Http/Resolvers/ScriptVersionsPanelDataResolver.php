<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\ActorResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Scripts\Data\ScriptVersionData;
use Domain\Scripts\Data\ScriptVersionsPanelData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\ScriptRevision;
use Override;

/**
 * Every version of the script for its Versions panel, newest first, each with the text before it.
 *
 * @implements PageResolver<ScriptVersionsPanelData>
 */
final readonly class ScriptVersionsPanelDataResolver implements PageResolver
{
    public function __construct(private ScriptRequest $request, private ActorResolver $actors) {}

    /**
     * The Versions panel's content.
     */
    #[Override]
    public function resolve(): ScriptVersionsPanelData
    {
        $script = $this->request->record();
        $revisions = $script->allNewestRevisions()->values()->all();
        $versions = [];

        foreach ($revisions as $index => $revision) {
            $before = $revisions[$index + 1] ?? null;
            $versions[] = $this->versionOf($revision, $before?->source ?? '', $index === 0);
        }

        return ScriptVersionsPanelData::from([
            'title' => __('scripts.versions_panel.title'),
            'turnBackLabel' => __('scripts.versions_panel.turn_back'),
            'currentLabel' => __('scripts.versions_panel.current'),
            'updateHref' => route('scripts.update', $script->id),
            'currentSource' => $script->source,
            'versions' => $versions,
        ]);
    }

    /**
     * One version with who saved it, when, and the text before it.
     */
    private function versionOf(ScriptRevision $revision, string $sourceBefore, bool $isCurrent): ScriptVersionData
    {
        $savedAt = $revision->created_at?->toIso8601String() ?? '';

        return ScriptVersionData::from([
            'number' => $revision->number,
            'savedBy' => $this->actors->actorOf($revision->actor_id)->name(),
            'savedAt' => $savedAt,
            'source' => $revision->source,
            'sourceBefore' => $sourceBefore,
            'isCurrent' => $isCurrent,
        ]);
    }
}
