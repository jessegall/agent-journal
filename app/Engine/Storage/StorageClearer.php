<?php

declare(strict_types=1);

namespace App\Engine\Storage;

use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Storage\Contracts\ClearableStorageSource;
use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Enums\StorageKind;
use Psr\Log\LoggerInterface;

/**
 * Makes room once the journal is over its limit or the disk nearly full, with what can be made again and nothing else.
 */
final readonly class StorageClearer
{
    /**
     * The part of the disk that stays free.
     */
    private const float FREE_SHARE = 0.1;

    public function __construct(
        private Settings $settings,
        private VolumeDiskReader $disk,
        private StorageReport $report,
        private LoggerInterface $log,
    ) {}

    /**
     * The bytes that have to go: what is over the limit, or what the disk lacks to stay free, whichever is more.
     *
     * @param  Option<DiskSpace>  $space
     * @return int
     */
    public function neededBytes(Option $space = new None()): int
    {
        $overLimit = $this->overLimitBytes();

        $lacking = $space
            ->map(static fn (DiskSpace $space): int => (int) ($space->totalBytes * self::FREE_SHARE) - $space->freeBytes)
            ->getOrElse(0);

        return max(0, $overLimit, $lacking);
    }

    /**
     * How many bytes the journal takes over its limit; less than nothing while it is under it.
     */
    public function overLimitBytes(): int
    {
        $limit = $this->settings->numberOf(StorageLimit::SETTING) * StorageLimit::GIGABYTE;

        return $this->report->totalBytes() - $limit;
    }

    /**
     * Clears the oldest first of each kind that can be made again, in their order, until at least the bytes are free.
     *
     * @param  int  $bytes
     * @param  list<StorageSource>  $sources
     * @return int the bytes that came back
     */
    public function clear(int $bytes, array $sources): int
    {
        $freed = 0;

        foreach (StorageKind::clearingOrder() as $kind) {
            if ($freed >= $bytes) {
                break;
            }

            $freed += $this->clearKind($kind, $bytes - $freed, $sources);
        }

        $this->log->info('Storage cleanup', [
            'needed' => $bytes,
            'freed' => $freed,
        ]);

        return $freed;
    }

    /**
     * Clears one kind until at least the bytes are free; a source that fails leaves the others.
     *
     * @param  StorageKind  $kind
     * @param  int  $bytes
     * @param  list<StorageSource>  $sources
     * @return int the bytes that came back
     */
    public function clearKind(StorageKind $kind, int $bytes, array $sources): int
    {
        $freed = 0;

        foreach ($sources as $source) {
            if ($source instanceof ClearableStorageSource && $source->clearedKind()->is($kind) && $freed < $bytes) {
                $wanted = $bytes - $freed;

                $freed += rescue(static fn (): int => $source->clearOldest($wanted), 0);
            }
        }

        return $freed;
    }

    /**
     * The space of the disk the volumes lie on; none while Docker does not answer.
     *
     * @return Option<DiskSpace>
     */
    public function space(): Option
    {
        return rescue(fn (): Option => new Some($this->disk->space()), new None());
    }
}
