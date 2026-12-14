<?php

declare(strict_types=1);

namespace App\Http\Publishing;

use App\Engine\Actors\ActorNameReader;
use App\Engine\Actors\ActorResolver;
use App\Engine\Publishing\AgentFileGatherer;
use App\Engine\Publishing\Contracts\AgentFile;
use App\Engine\Publishing\Data\PublishedFileData;
use App\Engine\Publishing\Dtos\PublicationPath;
use App\Engine\Publishing\Dtos\PublicationRequest;
use App\Engine\Publishing\PublishedFileReader;
use App\Http\Data\AgentChangesData;
use App\Http\Data\PageActionData;
use App\Http\Data\PublicationReviewData;
use App\Http\Data\PublishedFileChangeData;
use Illuminate\Support\Number;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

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
    ) {}

    /**
     * The agents whose files would change, with the action that publishes to them.
     */
    public function review(): PublicationReviewData
    {
        $actorIds = $this->published->actorIdsWithVersionInUse();
        $names = $this->names->namesOf($actorIds);
        $agents = [];

        foreach ($actorIds as $actorId) {
            $files = $this->changedFilesOf($actorId);

            if ($files !== []) {
                $agents[] = AgentChangesData::from([
                    'actorId' => $actorId,
                    'name' => $names[$actorId] ?? $actorId,
                    'files' => $files,
                ]);
            }
        }

        return new PublicationReviewData($agents, $this->publishActionOf($agents), __('core.publishing.review.up_to_date'));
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

        return $this->fileChangeOf($actorId, $file->destination(), $change, $file->contents());
    }

    /**
     * A file the agent would no longer get.
     */
    private function removalOf(string $actorId, PublishedFileData $file): PublishedFileChangeData
    {
        $path = PublicationPath::fromKey($file->destination);

        return $this->fileChangeOf($actorId, $path, __('core.publishing.review.removed'), '');
    }

    /**
     * The file at the path as the agent would get it, against the version it has in use.
     */
    private function fileChangeOf(
        string $actorId,
        PublicationPath $path,
        string $change,
        string $after,
    ): PublishedFileChangeData {
        $before = $this->published->read($actorId, $path)->getOrElse('');
        $size = Number::fileSize(strlen($after));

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
        return [
            $file->destination,
            $file->digest,
        ];
    }

    /**
     * Publish to the agents, which asks first; none when no agent would get anything new.
     *
     * @param  list<AgentChangesData>  $agents
     * @return Option<PageActionData>
     */
    private function publishActionOf(array $agents): Option
    {
        if ($agents === []) {
            return None::create();
        }

        $count = count($agents);
        $actorIds = array_map(static fn (AgentChangesData $agent): string => $agent->actorId, $agents);
        $href = route('publications.store', ['actors' => $actorIds]);
        $label = trans_choice('core.publishing.review.publish', $count, ['count' => $count]);
        $confirm = trans_choice('core.publishing.review.confirm', $count, ['count' => $count]);

        return new Some(PageActionData::post($label, $href, ['review'])->withConfirm($confirm));
    }
}
