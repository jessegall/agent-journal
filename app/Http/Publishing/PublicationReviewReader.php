<?php

declare(strict_types=1);

namespace App\Http\Publishing;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Publishing\AgentFileGatherer;
use App\Engine\Publishing\BehindAgentReader;
use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dto\BehindAgent;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Dto\PublicationSnapshot;
use App\Http\Data\AgentChangesData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PublicationReviewData;
use App\Http\Data\PublishedFileChangeData;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Override;

/**
 * Compares the files each agent that started before would get now with the version it has in use, file by file.
 */
final readonly class PublicationReviewReader implements Contracts\PublicationReviewReader
{
    public function __construct(
        private AgentFileGatherer $gatherer,
        private FilePublisher $publisher,
        private ActorResolver $actors,
        private ActorNameReader $names,
        private BehindAgentReader $behind,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function review(Option $among = new None()): PublicationReviewData
    {
        $behind = $this->behind->agents(withSnapshots: true, among: $among);

        $review = PublicationReviewData::from([
            'agents' => $this->allChangesOf($behind),
            'upToDate' => __('core.publishing.review.up_to_date'),
        ]);

        if ($behind === []) {
            return $review;
        }

        return $review->withPublishAction(self::publishActionOf($behind));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pendingAction(DialogReferenceData $dialog, Option $among = new None()): Option
    {
        $behind = $this->behind->agents(among: $among);

        if ($behind === []) {
            return None::create();
        }

        $open = PageActionData::dialog(self::publishLabelOf($behind), $dialog);

        return new Some($open);
    }

    /**
     * What each of the agents would get differently, under its name.
     *
     * @param  list<BehindAgent>  $behind
     * @return list<AgentChangesData>
     */
    private function allChangesOf(array $behind): array
    {
        $names = $this->names->namesOrGone(
            array_map(static fn (BehindAgent $agent): string => $agent->actorId, $behind),
        );

        $changes = [];

        foreach ($behind as $agent) {
            $changes[] = $this->changesOf($agent, $names[$agent->actorId]);
        }

        return $changes;
    }

    /**
     * What the agent would get differently, with the reason of a failed delivery.
     */
    private function changesOf(BehindAgent $agent, string $name): AgentChangesData
    {
        $retry = $agent->failure->map(static fn (): PageActionData => self::retryOf($agent));

        $changes = AgentChangesData::from([
            'actorId' => $agent->actorId,
            'name' => $name,
            'files' => $this->changedFilesOf($agent),
            'failure' => $agent->failure,
            'retry' => $retry,
        ]);

        if ($agent->isInternal) {
            return $changes->withNote(__('core.publishing.review.internal'));
        }

        return $changes;
    }

    /**
     * Each file the agent would get differently: new, changed or gone.
     *
     * @param  BehindAgent  $agent
     * @return list<PublishedFileChangeData>
     */
    private function changedFilesOf(BehindAgent $agent): array
    {
        $actor = $this->actors->actorOf($agent->actorId);
        $now = $this->gatherer->filesFor(PublicationRequest::of($actor));

        $inUse = $agent->snapshot->map(
            static fn (PublicationSnapshot $snapshot): array => $snapshot->files,
        )->getOrElse([]);

        $inUseDigests = array_column(array_map(self::digestEntryOf(...), $inUse), 1, 0);
        $changes = [];

        foreach ($now as $file) {
            $key = $file->destination()->key();
            $digest = hash('sha256', $file->contents());
            $isUnchanged = ($inUseDigests[$key] ?? null) === $digest;

            if ($isUnchanged) {
                continue;
            }

            $changes[] = $this->changeOf($agent, $file, array_key_exists($key, $inUseDigests));
        }

        $nowKeys = array_map(static fn (AgentFile $file): string => $file->destination()->key(), $now);

        foreach ($inUse as $file) {
            if (! in_array($file->destination, $nowKeys, true)) {
                $changes[] = $this->removalOf($agent, $file);
            }
        }

        return $changes;
    }

    /**
     * A new or changed file, with the lines that change.
     */
    private function changeOf(BehindAgent $agent, AgentFile $file, bool $isChanged): PublishedFileChangeData
    {
        $change = self::changeLabelOf($isChanged);

        $path = $file->destination();
        $before = $this->contentsBefore($isChanged, $agent, $path);

        return self::fileChangeOf($path, $change, $before, new Some($file->contents()));
    }

    /**
     * A file the agent would no longer get.
     */
    private function removalOf(BehindAgent $agent, PublishedFileData $file): PublishedFileChangeData
    {
        $path = PublicationPath::fromKey($file->destination);

        $before = $this->contentsIn($agent, $path);

        return self::fileChangeOf($path, __('core.publishing.review.removed'), $before);
    }

    /**
     * The file in the selected version from this review, if it was delivered.
     *
     * @param  BehindAgent  $agent
     * @param  PublicationPath  $path
     * @return Option<string>
     */
    private function contentsIn(BehindAgent $agent, PublicationPath $path): Option
    {
        return $agent->snapshot->flatMap(fn (PublicationSnapshot $version): Option => $this->publisher->read(
            $version->actorId,
            $version->digest,
            $path->relative,
        ));
    }

    /**
     * The file at the path as the agent would get it, against the version it has in use; none for a file it would no
     * longer get.
     *
     * @param  PublicationPath  $path
     * @param  string  $change
     * @param  Option<string>  $before
     * @param  Option<string>  $after
     * @return PublishedFileChangeData
     */
    private static function fileChangeOf(
        PublicationPath $path,
        string $change,
        Option $before = new None(),
        Option $after = new None(),
    ): PublishedFileChangeData {
        $bytes = $after->map(strlen(...))->getOrElse(0);
        $size = Number::fileSize($bytes);

        return PublishedFileChangeData::from([
            'path' => $path->relative,
            'change' => $change,
            'size' => $size,
            'lines' => self::changedLines($before, $after),
        ]);
    }

    /**
     * New, or Changed for a file the agent has already.
     */
    private static function changeLabelOf(bool $isChanged): string
    {
        if ($isChanged) {
            return __('core.publishing.review.changed');
        }

        return __('core.publishing.review.added');
    }

    /**
     * The file's destination and digest as a pair.
     *
     * @param  PublishedFileData  $file
     * @return array{0: string, 1: string}
     */
    private static function digestEntryOf(PublishedFileData $file): array
    {
        return [$file->destination, $file->digest];
    }

    /**
     * Publish to the agents, which confirms first.
     *
     * @param  list<BehindAgent>  $behind
     * @return PageActionData
     */
    private static function publishActionOf(array $behind): PageActionData
    {
        $actorIds = array_map(static fn (BehindAgent $agent): string => $agent->actorId, $behind);
        $href = route('publications.store', ['actors' => $actorIds]);

        $confirm = __('core.publishing.review.confirm', ['who' => self::namesOf($behind)]);

        return PageActionData::post(self::publishLabelOf($behind), $href, ['review'])->withConfirm($confirm);
    }

    /**
     * The label of publishing to the agents.
     *
     * @param  list<BehindAgent>  $behind
     * @return string
     */
    private static function publishLabelOf(array $behind): string
    {
        return __('core.publishing.review.publish', ['who' => self::namesOf($behind)]);
    }

    /**
     * How many agents of the user those are, as the page of the agents lists them, and how many child agents; only
     * those the journal uses for itself when it is none of either.
     *
     * @param  list<BehindAgent>  $behind
     * @return string
     */
    private static function namesOf(array $behind): string
    {
        $agents = new Collection($behind)
            ->reject(static fn (BehindAgent $agent): bool => $agent->isInternal);

        return trans_choice('core.publishing.review.agents', $agents->count())
            ?: __('core.publishing.review.journal_agents');
    }

    /**
     * Try again for one agent.
     */
    private static function retryOf(BehindAgent $agent): PageActionData
    {
        $href = route('publications.store', ['actors' => [$agent->actorId]]);

        return PageActionData::post(__('core.frontend.words.try_again'), $href, ['review']);
    }

    /**
     * The changed lines, the removed ones first; a text that is none has no lines.
     *
     * @param  Option<string>  $before
     * @param  Option<string>  $after
     * @return string
     */
    private static function changedLines(Option $before = new None(), Option $after = new None()): string
    {
        $beforeLines = self::linesOf($before);
        $afterLines = self::linesOf($after);
        $removedLines = array_diff($beforeLines, $afterLines);
        $addedLines = array_diff($afterLines, $beforeLines);
        $removed = array_map(static fn (string $line): string => "- {$line}", $removedLines);
        $added = array_map(static fn (string $line): string => "+ {$line}", $addedLines);

        return implode("\n", [...$removed, ...$added]);
    }

    /**
     * The text's lines; none for no text or an empty one.
     *
     * @param  Option<string>  $text
     * @return list<string>
     */
    private static function linesOf(Option $text = new None()): array
    {
        return $text->flatMap(Option::fromValue(...))
            ->map(explode("\n", ?))
            ->getOrElse([]);
    }

    /**
     * What stands at the path before, when it is changed.
     *
     * @param  bool  $isChanged
     * @param  BehindAgent  $agent
     * @param  PublicationPath  $path
     * @return Option<string>
     */
    private function contentsBefore(bool $isChanged, BehindAgent $agent, PublicationPath $path): Option
    {
        if (! $isChanged) {
            return new None();
        }

        return $this->contentsIn($agent, $path);
    }
}
