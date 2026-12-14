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
        $versions = $this->versionsOf($script->allNewestRevisions()->values()->all());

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
     * Every version, newest first, each with the text of the version before it.
     *
     * @param  list<ScriptRevision>  $revisions
     * @return list<ScriptVersionData>
     */
    private function versionsOf(array $revisions): array
    {
        $olderRevisions = array_slice($revisions, 1);
        $olderSources = array_map(static fn (ScriptRevision $revision): string => $revision->source, $olderRevisions);

        $sourcesBefore = [
            ...$olderSources,
            '',
        ];

        $versions = [];

        foreach ($revisions as $index => $revision) {
            $versions[] = $this->versionOf($revision, $sourcesBefore[$index], $index === 0);
        }

        return $versions;
    }

    /**
     * One version with who saved it, when, and the text before it.
     */
    private function versionOf(ScriptRevision $revision, string $sourceBefore, bool $isCurrent): ScriptVersionData
    {
        $savedAt = $revision->created_at?->toIso8601String();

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
