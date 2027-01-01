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
use App\Http\Data\OpenedFileChangeData;
use App\Http\Data\PageActionData;
use App\Http\Data\PublicationReviewData;
use App\Http\Data\PublishedFileChangeData;
use App\Http\Requests\DialogRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Inertia\OptionalProp;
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
        private DialogRequest $request,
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
            'openedFile' => new OptionalProp(fn (): OpenedFileChangeData => $this->openedFile($among)),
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

        $files = $this->filesNowOfEach($behind);
        $changes = [];

        foreach ($behind as $at => $agent) {
            $changes[] = $this->changesOf($agent, $names[$agent->actorId], $files[$at]);
        }

        return $changes;
    }

    /**
     * What the agent would get differently, with the reason of a failed delivery.
     *
     * @param  BehindAgent  $agent
     * @param  string  $name
     * @param  array<string, AgentFile>  $now  what it would get now, by destination
     * @return AgentChangesData
     */
    private function changesOf(BehindAgent $agent, string $name, array $now): AgentChangesData
    {
        $retry = $agent->failure->map(static fn (): PageActionData => self::retryOf($agent));

        $changes = AgentChangesData::from([
            'actorId' => $agent->actorId,
            'name' => $name,
            'files' => self::changedFilesOf($agent, $now),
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
     * @param  array<string, AgentFile>  $now
     * @return list<PublishedFileChangeData>
     */
    private static function changedFilesOf(BehindAgent $agent, array $now): array
    {
        $inUse = self::filesInUseOf($agent);
        $inUseDigests = array_column($inUse, 'digest', 'destination');
        $changes = [];

        foreach ($now as $key => $file) {
            $digest = hash('sha256', $file->contents());
            $isUnchanged = ($inUseDigests[$key] ?? null) === $digest;

            if ($isUnchanged) {
                continue;
            }

            $change = self::changeLabelOf(array_key_exists($key, $inUseDigests));
            $bytes = strlen($file->contents());

            $changes[] = self::fileChangeOf($file->destination(), $change, $bytes);
        }

        foreach ($inUse as $file) {
            if (! array_key_exists($file->destination, $now)) {
                $path = PublicationPath::fromKey($file->destination);

                $changes[] = self::fileChangeOf($path, __('core.publishing.review.removed'), 0);
            }
        }

        return $changes;
    }

    /**
     * The changed lines of the file the dialog opened, of an agent it reviews.
     *
     * @param  Option<list<string>>  $among
     * @return OpenedFileChangeData
     */
    private function openedFile(Option $among = new None()): OpenedFileChangeData
    {
        $actorId = $this->request->reviewedActorId();
        $key = $this->request->reviewedFile();
        $isReviewed = $among->map(in_array($actorId, ?, true));

        abort_unless($isReviewed->getOrElse(true), 404);

        $agents = $this->behind->agents(withSnapshots: true, among: new Some([$actorId]));

        abort_if($agents === [], 404);

        $agent = $agents[0];
        $path = PublicationPath::fromKey($key);
        $now = $this->filesNowOfEach([$agent])[0];
        $after = Option::fromArraysValue($now, $key)->map(static fn (AgentFile $file): string => $file->contents());
        $isInUse = array_key_exists($key, array_column(self::filesInUseOf($agent), 'digest', 'destination'));
        $before = $this->contentsBefore($isInUse, $agent, $path);

        return OpenedFileChangeData::from([
            'actorId' => $actorId,
            'key' => $key,
            'lines' => self::changedLines($before, $after),
        ]);
    }

    /**
     * The files each of the agents would get now, by their destinations, in the order of the agents.
     *
     * @param  list<BehindAgent>  $behind
     * @return list<array<string, AgentFile>>
     */
    private function filesNowOfEach(array $behind): array
    {
        $requests = array_map(
            fn (BehindAgent $agent): PublicationRequest => PublicationRequest::of($this->actors->actorOf($agent->actorId)),
            $behind,
        );

        return array_map(self::byDestination(...), $this->gatherer->filesForEach($requests));
    }

    /**
     * The files by where they go.
     *
     * @param  list<AgentFile>  $files
     * @return array<string, AgentFile>
     */
    private static function byDestination(array $files): array
    {
        $keys = array_map(static fn (AgentFile $file): string => $file->destination()->key(), $files);

        return array_combine($keys, $files);
    }

    /**
     * The files of the version the agent has in use; none before the first delivery.
     *
     * @param  BehindAgent  $agent
     * @return list<PublishedFileData>
     */
    private static function filesInUseOf(BehindAgent $agent): array
    {
        return $agent->snapshot->map(
            static fn (PublicationSnapshot $snapshot): array => $snapshot->files,
        )->getOrElse([]);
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
     * One file of the list: where it goes, how it changes and how large it would be.
     */
    private static function fileChangeOf(PublicationPath $path, string $change, int $bytes): PublishedFileChangeData
    {
        return PublishedFileChangeData::from([
            'key' => $path->key(),
            'path' => $path->relative,
            'change' => $change,
            'size' => Number::fileSize($bytes),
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
     * Publish to the agents, at once, as the review they are read in is the question.
     *
     * @param  list<BehindAgent>  $behind
     * @return PageActionData
     */
    private static function publishActionOf(array $behind): PageActionData
    {
        $actorIds = array_map(static fn (BehindAgent $agent): string => $agent->actorId, $behind);
        $href = route('publications.store', ['actors' => $actorIds]);

        return PageActionData::post(self::publishLabelOf($behind), $href, ['review']);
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
