<?php

declare(strict_types=1);

namespace App\Engine\Storage;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Storage\Contracts\DiskSource;
use App\Engine\Storage\Dto\Disk;
use App\Engine\Storage\Events\DiskRanLow;
use App\Engine\Utils\Contracts\SharedValues;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Says once when a disk has little room left, and again only after it had enough in between.
 */
final readonly class DiskWatch
{
    private const string KEY = 'storage:low-disks';

    private const int KEPT_SECONDS = 2592000;

    public function __construct(
        private Journal $journal,
        private SharedValues $values,
        private Dispatcher $events,
    ) {}

    /**
     * Every disk the journal writes on.
     *
     * @return list<Disk>
     */
    public function disks(): array
    {
        $disks = [];

        foreach ($this->journal->extensions()->implementing(DiskSource::class)->make() as $source) {
            array_push($disks, ...$source->disks());
        }

        return $disks;
    }

    /**
     * Raises each disk that got low since the last look, and forgets those with room again.
     */
    public function look(): void
    {
        foreach ($this->disks() as $disk) {
            if ($disk->isLow()) {
                $this->note($disk);
            } else {
                $this->forget($disk);
            }
        }
    }

    /**
     * Raises the disk unless it was raised already.
     */
    private function note(Disk $disk): void
    {
        if (isset($this->values->read(self::KEY)[$disk->key])) {
            return;
        }

        $since = CarbonImmutable::now()->getTimestamp();

        $this->values->change(
            self::KEY,
            self::KEPT_SECONDS,
            static fn (array $low): array => array_replace($low, [$disk->key => $since]),
        );

        $this->events->dispatch(new DiskRanLow($disk->name, $disk->freeBytes, "disk:{$disk->key}:{$since}"));
    }

    /**
     * Forgets the disk, so it is raised again when it gets low again.
     */
    private function forget(Disk $disk): void
    {
        $this->values->change(
            self::KEY,
            self::KEPT_SECONDS,
            static fn (array $low): array => array_diff_key($low, [$disk->key => true]),
        );
    }
}
