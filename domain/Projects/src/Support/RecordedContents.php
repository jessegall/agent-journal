<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Dto\ContentsRecord;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\InspectStorageContents;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps what the last inspection of each storage found, and asks for a new one.
 */
final readonly class RecordedContents
{
    /**
     * How long, in minutes, a record counts.
     */
    private const int KEPT_MINUTES = 10;

    /**
     * How long, in seconds, a record is shown before the storage is inspected again.
     */
    private const int FRESH_SECONDS = 60;

    public function __construct(private Repository $cache, private Dispatcher $jobs) {}

    /**
     * Keeps what was found in the storage.
     */
    public function record(ProjectStorage $storage, ContentsRecord $found): void
    {
        $this->cache->put(self::keyOf($storage), [
            'contents' => $found->contents->map(static fn (StorageContentsData $data): array => $data->toArray())
                ->getOrElse([]),
            'changed' => $found->changed,
            'at' => CarbonImmutable::now()->getTimestamp(),
        ], CarbonImmutable::now()->addMinutes(self::KEPT_MINUTES));
    }

    /**
     * What was found in the storage lately; none while nothing was.
     *
     * @param  ProjectStorage  $storage
     * @return Option<ContentsRecord>
     */
    public function find(ProjectStorage $storage): Option
    {
        if ($storage->status->is(ProjectStorageStatus::Failed)) {
            return new Some(self::nothingIn());
        }

        return Option::fromValue($this->cache->get(self::keyOf($storage)))->map(ContentsRecord::fromKept(...));
    }

    /**
     * What would be lost with the storage as last recorded, refused while that is unknown.
     *
     * @param  ProjectStorage  $storage
     * @return StorageContentsData
     *
     * @throws ProjectRefused when the storage was not inspected lately, or could not be read
     */
    public function contentsOf(ProjectStorage $storage): StorageContentsData
    {
        $record = $this->find($storage)->getOrThrow(ProjectRefused::filesNotChecked());

        return $record->contents->getOrThrow(ProjectRefused::changesUnread());
    }

    /**
     * What would be lost with each of the storages as last recorded, by its id.
     *
     * @param  iterable<ProjectStorage>  $storages
     * @return array<string, StorageContentsData>
     */
    public function contentsOfEach(iterable $storages): array
    {
        $contents = [];

        foreach ($storages as $storage) {
            $contents[$storage->id] = $this->contentsOf($storage);
        }

        return $contents;
    }

    /**
     * Asks for an inspection of the storage, unless its record is still fresh.
     */
    public function inspectWhenDue(ProjectStorage $storage): void
    {
        $freshFrom = CarbonImmutable::now()->subSeconds(self::FRESH_SECONDS)->getTimestamp();

        foreach ($this->find($storage) as $record) {
            if ($record->at >= $freshFrom) {
                return;
            }
        }

        $this->jobs->dispatch(new InspectStorageContents($storage->project_id, $storage->id));
    }

    /**
     * Drops what was found and asks for a new inspection.
     */
    public function inspectAgain(ProjectStorage $storage): void
    {
        $this->cache->forget(self::keyOf($storage));

        $this->inspectWhenDue($storage);
    }

    /**
     * The record of a volume that could not be made, which holds no files.
     */
    private static function nothingIn(): ContentsRecord
    {
        $nothing = StorageContentsData::combined([]);

        return ContentsRecord::of($nothing);
    }

    /**
     * The cache key of what was found in the storage, which a storage made again does not share.
     */
    private static function keyOf(ProjectStorage $storage): string
    {
        return "projects.contents:{$storage->id}:{$storage->generation}";
    }
}
