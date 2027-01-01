<?php

declare(strict_types=1);

namespace App\Engine\Storage;

use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Options\Option;
use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Utils\Contracts\SharedValues;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps what each part of the journal took when it was last measured, so no page asks Docker or the disk.
 */
#[Scoped]
final readonly class StorageReport
{
    private const string KEY = 'storage:shares';

    private const string OVER_KEY = 'storage:is-over-limit';

    private const string DISK_KEY = 'storage:server-disk';

    private const string DISK_RETRY_KEY = 'storage:disk-cleanup-retry';

    private const string CLEAR_REQUEST_KEY = 'storage:clear-requests';

    private const int CLEAR_REQUEST_SECONDS = 86400;

    private const int DISK_RETRY_SECONDS = 21600;

    private const int KEPT_SECONDS = 2592000;

    public function __construct(private SharedValues $values) {}

    /**
     * Records the shares of each source; one that fails keeps its last.
     *
     * @param  list<StorageSource>  $sources
     */
    public function measure(array $sources): void
    {
        foreach ($sources as $source) {
            rescue(fn () => $this->record($source::class, $source->storageShares()));
        }
    }

    /**
     * Keeps what the source took now, in place of what it took before.
     *
     * @param  class-string  $source
     * @param  list<StorageShare>  $shares
     */
    public function record(string $source, array $shares): void
    {
        $rows = array_map(self::rowOf(...), $shares);

        $this->values->change(
            self::KEY,
            self::KEPT_SECONDS,
            static fn (array $kept): array => array_replace($kept, [$source => $rows]),
        );
    }

    /**
     * Forgets every source but these, such as one of a domain that was switched off.
     *
     * @param  list<class-string>  $sources
     */
    public function keepOnly(array $sources): void
    {
        $this->values->change(
            self::KEY,
            self::KEPT_SECONDS,
            static fn (array $kept): array => array_intersect_key($kept, array_flip($sources)),
        );
    }

    /**
     * Every share that was measured.
     *
     * @return list<StorageShare>
     */
    public function shares(): array
    {
        $shares = [];

        foreach ($this->values->read(self::KEY) as $rows) {
            foreach ($rows as $row) {
                $shares[] = self::shareOf($row);
            }
        }

        return $shares;
    }

    /**
     * The bytes of each kind that was measured, by the value of the kind.
     *
     * @return array<string, int>
     */
    public function bytesByKind(): array
    {
        $bytes = [];

        $shares = $this->shares();

        foreach (StorageKind::cases() as $kind) {
            $ofKind = array_filter($shares, static fn (StorageShare $share): bool => $share->kind->is($kind));

            if ($ofKind !== []) {
                $bytes[$kind->value] = array_sum(array_column($ofKind, 'bytes'));
            }
        }

        return $bytes;
    }

    /**
     * The bytes that the journal can clear on the server.
     */
    public function clearableBytes(): int
    {
        $server = array_filter($this->shares(), static fn (StorageShare $share): bool => $share->isOnServer);

        return array_sum(array_column($server, 'clearableBytes'));
    }

    /**
     * Records a manual clear request for storage cleared by a connected machine.
     */
    public function requestClear(StorageKind $kind): void
    {
        $at = CarbonImmutable::now()->getTimestamp();

        $this->values->change(
            self::CLEAR_REQUEST_KEY,
            self::CLEAR_REQUEST_SECONDS,
            static fn (array $requests): array => array_replace($requests, [$kind->value => $at]),
        );
    }

    /**
     * The latest manual clear request for this kind, or none.
     *
     * @param  StorageKind  $kind
     * @return Option<int>
     */
    public function requestedClearAt(StorageKind $kind): Option
    {
        $requests = $this->values->read(self::CLEAR_REQUEST_KEY);

        $cutoff = CarbonImmutable::now()->getTimestamp() - self::CLEAR_REQUEST_SECONDS;

        return Option::fromArraysValue($requests, $kind->value)->filter(static fn (int $at): bool => $at > $cutoff);
    }

    /**
     * Keeps the space of the server's disk.
     */
    public function recordDisk(DiskSpace $space): void
    {
        $this->values->change(
            self::DISK_KEY,
            self::KEPT_SECONDS,
            static fn (array $kept): array => [
                'total' => $space->totalBytes,
                'free' => $space->freeBytes,
            ],
        );
    }

    /**
     * The space of the server's disk as it was measured last; none before the first measurement.
     *
     * @return Option<DiskSpace>
     */
    public function disk(): Option
    {
        $kept = $this->values->read(self::DISK_KEY);

        return Option::when($kept !== [], static fn (): DiskSpace => new DiskSpace($kept['total'], $kept['free']));
    }

    /**
     * Delays another low-disk cleanup after one failed to free enough space.
     */
    public function delayDiskCleanup(): void
    {
        $retryAt = CarbonImmutable::now()->getTimestamp() + self::DISK_RETRY_SECONDS;

        $this->values->change(self::DISK_RETRY_KEY, self::DISK_RETRY_SECONDS, static fn (): array => [$retryAt]);
    }

    /**
     * Whether low disk space can trigger cleanup again.
     */
    public function canClearForDisk(): bool
    {
        $retryAt = array_sum($this->values->read(self::DISK_RETRY_KEY));

        return $retryAt <= CarbonImmutable::now()->getTimestamp();
    }

    /**
     * Keeps whether the journal takes more than its limit, and says whether it was under it until now.
     */
    public function recordOverLimit(bool $isOver): bool
    {
        $wasOver = $this->values->read(self::OVER_KEY) !== [];

        $this->values->change(
            self::OVER_KEY,
            self::KEPT_SECONDS,
            static fn (array $kept): array => array_filter(['isOver' => $isOver]),
        );

        return $isOver && ! $wasOver;
    }

    /**
     * The share as plain values.
     *
     * @param  StorageShare  $share
     * @return array{kind: string, bytes: int, at: int, hrefs: list<string>, clearableBytes: int, isOnServer: bool}
     */
    private static function rowOf(StorageShare $share): array
    {
        return [
            'kind' => $share->kind->value,
            'bytes' => $share->bytes,
            'clearableBytes' => $share->clearableBytes,
            'isOnServer' => $share->isOnServer,
            'at' => $share->measuredAt->getTimestamp(),
            'hrefs' => [...$share->href],
        ];
    }

    /**
     * The share of the plain values.
     *
     * @param  array{kind: string, bytes: int, at: int, hrefs: list<string>, clearableBytes?: int, isOnServer?: bool}  $row
     * @return StorageShare
     */
    private static function shareOf(array $row): StorageShare
    {
        $href = Option::when($row['hrefs'] !== [], static fn (): string => $row['hrefs'][0]);
        $measuredAt = CarbonImmutable::createFromTimestamp($row['at']);

        $row += [
            'clearableBytes' => 0,
            'isOnServer' => true,
        ];

        return new StorageShare(
            StorageKind::from($row['kind']),
            $row['bytes'],
            $measuredAt,
            $href,
            $row['clearableBytes'],
            $row['isOnServer'],
        );
    }
}
