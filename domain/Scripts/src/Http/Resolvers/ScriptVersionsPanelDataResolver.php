<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Scripts\Data\ScriptVersionData;
use Domain\Scripts\Data\ScriptVersionsPanelData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Models\ScriptRevision;
use Override;

/**
 * The newest versions of the script for its Versions panel, newest first, each with the text before it.
 *
 * @implements PageResolver<ScriptVersionsPanelData>
 */
final readonly class ScriptVersionsPanelDataResolver implements PageResolver, PlacedResolver
{
    /**
     * The most versions the panel shows, the newest.
     */
    private const int VERSIONS_LIMIT = 100;

    public function __construct(private ScriptRequest $request, private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Script::class, $this->request->recordId());
    }

    /**
     * The Versions panel's content.
     */
    #[Override]
    public function resolve(): ScriptVersionsPanelData
    {
        $script = $this->request->record();
        $revisions = $script->newestRevisions()->limit(self::VERSIONS_LIMIT + 1)->get();
        $versions = $this->versionsOf($revisions->values()->all());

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
     * The versions, newest first, each with the text of the version before it.
     *
     * @param  list<ScriptRevision>  $revisions
     * @return list<ScriptVersionData>
     */
    private function versionsOf(array $revisions): array
    {
        $versions = [];

        foreach ($revisions as $index => $revision) {
            $olderIndex = $index + 1;
            $sourceBefore = Option::fromArraysValue($revisions, $olderIndex)->map(self::sourceOf(...));

            $versions[] = $this->versionOf($revision, $index === 0, $sourceBefore);
        }

        return array_slice($versions, 0, self::VERSIONS_LIMIT);
    }

    /**
     * The text of a version.
     */
    private static function sourceOf(ScriptRevision $revision): string
    {
        return $revision->source;
    }

    /**
     * One version with who saved it, when, and the text of the version before it, when there is one.
     *
     * @param  ScriptRevision  $revision
     * @param  bool  $isCurrent
     * @param  Option<string>  $sourceBefore
     * @return ScriptVersionData
     */
    private function versionOf(
        ScriptRevision $revision,
        bool $isCurrent,
        Option $sourceBefore = new None(),
    ): ScriptVersionData {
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
