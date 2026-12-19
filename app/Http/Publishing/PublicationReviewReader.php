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
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dto\BehindAgent;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\PublishedFileReader;
use App\Http\Data\AgentChangesData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PublicationReviewData;
use App\Http\Data\PublishedFileChangeData;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/**
 * Compares the files each agent that started before would get now with the version it has in use, file by file.
 */
final readonly class PublicationReviewReader
{
    public function __construct(
        private AgentFileGatherer $gatherer,
        private PublishedFileReader $published,
        private ActorResolver $actors,
        private ActorNameReader $names,
        private BehindAgentReader $behind,
    ) {}

    /**
     * The agents whose files would change, with the action that publishes to them.
     *
     * @param  Option<list<string>>  $among  the only agents to review; every agent without them
     * @return PublicationReviewData
     */
    public function review(Option $among = new None()): PublicationReviewData
    {
        $behind = $this->behind->agents($among);
        $names = $this->names->namesOf(array_map(static fn (BehindAgent $agent): string => $agent->actorId, $behind));
        $agents = [];

        foreach ($behind as $agent) {
            $agents[] = $this->changesOf($agent, $names[$agent->actorId] ?? $agent->actorId);
        }

        return PublicationReviewData::from([
            'agents' => $agents,
            'publish' => self::publishActionOf($behind),
            'upToDate' => __('core.publishing.review.up_to_date'),
        ]);
    }

    /**
     * The action that opens the review, named after how many of the user's agents it reaches; none while nothing waits.
     *
     * @param  Option<list<string>>  $among
     * @return Option<PageActionData>
     */
    public function pendingAction(Option $among = new None()): Option
    {
        $behind = $this->behind->agents($among);

        if ($behind === []) {
            return None::create();
        }

        $dialog = DialogReferenceData::to(PublicationReviewData::class);
        $open = PageActionData::dialog(self::publishLabelOf($behind), $dialog);

        return new Some($open);
    }

    /**
     * What the agent would get differently, with the reason of a failed delivery.
     */
    private function changesOf(BehindAgent $agent, string $name): AgentChangesData
    {
        $retry = $agent->failure->map(static fn (): PageActionData => self::retryOf($agent));

        return AgentChangesData::from([
            'actorId' => $agent->actorId,
            'name' => $name,
            'files' => $this->changedFilesOf($agent->actorId),
            'note' => self::noteOf($agent),
            'failure' => $agent->failure,
            'retry' => $retry,
        ]);
    }

    /**
     * Each file the agent would get differently: new, changed or gone.
     *
     * @param  string  $actorId
     * @return list<PublishedFileChangeData>
     */
    private function changedFilesOf(string $actorId): array
    {
        $now = $this->gatherer->filesFor(PublicationRequest::of($this->actors->actorOf($actorId)));
        $inUse = $this->published->filesInUse($actorId);
        $inUseDigests = array_column(array_map(self::digestEntryOf(...), $inUse), 1, 0);
        $changes = [];

        foreach ($now as $file) {
            $key = $file->destination()->key();
            $digest = hash('sha256', $file->contents());
            $isUnchanged = ($inUseDigests[$key] ?? null) === $digest;

            if ($isUnchanged) {
                continue;
            }

            $changes[] = $this->changeOf($actorId, $file, array_key_exists($key, $inUseDigests));
        }

        $nowKeys = array_map(static fn (AgentFile $file): string => $file->destination()->key(), $now);

        foreach ($inUse as $file) {
            if (! in_array($file->destination, $nowKeys, true)) {
                $changes[] = $this->removalOf($actorId, $file);
            }
        }

        return $changes;
    }

    /**
     * A new or changed file, with the lines that change.
     */
    private function changeOf(string $actorId, AgentFile $file, bool $isChanged): PublishedFileChangeData
    {
        $change = self::changeLabelOf($isChanged);

        return $this->fileChangeOf($actorId, $file->destination(), $change, new Some($file->contents()));
    }

    /**
     * A file the agent would no longer get.
     */
    private function removalOf(string $actorId, PublishedFileData $file): PublishedFileChangeData
    {
        $path = PublicationPath::fromKey($file->destination);

        return $this->fileChangeOf($actorId, $path, __('core.publishing.review.removed'));
    }

    /**
     * The file at the path as the agent would get it, against the version it has in use; none for a file it would no
     * longer get.
     *
     * @param  string  $actorId
     * @param  PublicationPath  $path
     * @param  string  $change
     * @param  Option<string>  $after
     * @return PublishedFileChangeData
     */
    private function fileChangeOf(
        string $actorId,
        PublicationPath $path,
        string $change,
        Option $after = new None(),
    ): PublishedFileChangeData {
        $before = $this->published->read($actorId, $path);
        $bytes = $after->map(strlen(...))->getOrElse(0);
        $size = Number::fileSize($bytes);

        return PublishedFileChangeData::from([
            'path' => $path->relative,
            'change' => $change,
            'size' => $size,
            'lines' => LineComparer::changedLines($before, $after),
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
     * Publish to the agents, which confirms first; none when no agent would get anything new.
     *
     * @param  list<BehindAgent>  $behind
     * @return Option<PageActionData>
     */
    private static function publishActionOf(array $behind): Option
    {
        if ($behind === []) {
            return None::create();
        }

        $actorIds = array_map(static fn (BehindAgent $agent): string => $agent->actorId, $behind);
        $href = route('publications.store', ['actors' => $actorIds]);

        $count = count(self::usersAgentsOf($behind));
        $confirm = trans_choice('core.publishing.review.confirm', $count, ['count' => $count]);

        return new Some(PageActionData::post(self::publishLabelOf($behind), $href, ['review'])->withConfirm($confirm));
    }

    /**
     * The label of publishing to the agents, which counts only the user's own.
     *
     * @param  list<BehindAgent>  $behind
     * @return string
     */
    private static function publishLabelOf(array $behind): string
    {
        $count = count(self::usersAgentsOf($behind));

        return trans_choice('core.publishing.review.publish', $count, ['count' => $count]);
    }

    /**
     * The agents that the journal does not use for itself.
     *
     * @param  list<BehindAgent>  $behind
     * @return list<BehindAgent>
     */
    private static function usersAgentsOf(array $behind): array
    {
        $agents = new Collection($behind);

        return $agents->reject(static fn (BehindAgent $agent): bool => $agent->isInternal)->values()->all();
    }

    /**
     * That the journal uses the agent itself; none for an agent of the user.
     *
     * @param  BehindAgent  $agent
     * @return Option<string>
     */
    private static function noteOf(BehindAgent $agent): Option
    {
        if ($agent->isInternal) {
            return new Some(__('core.publishing.review.internal'));
        }

        return None::create();
    }

    /**
     * Try again for one agent.
     */
    private static function retryOf(BehindAgent $agent): PageActionData
    {
        $href = route('publications.store', ['actors' => [$agent->actorId]]);

        return PageActionData::post(__('core.publishing.review.retry'), $href, ['review']);
    }
}
