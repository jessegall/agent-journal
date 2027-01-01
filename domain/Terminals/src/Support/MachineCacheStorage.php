<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Settings\Contracts\Settings;
use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use App\Engine\Storage\StorageLimit;
use App\Engine\Storage\StorageReport;
use App\Engine\Utils\Contracts\SharedValues;
use Carbon\CarbonImmutable;
use Override;

/**
 * Keeps the cache last measured on connected machines and apportions the cache limit among them.
 */
final readonly class MachineCacheStorage implements StorageSource
{
    private const string KEY = 'terminals:machine-cache';

    private const int KEPT_SECONDS = 86400;

    public function __construct(
        private SharedValues $values,
        private StorageReport $report,
        private Settings $settings,
    ) {}

    /**
     * Keeps a machine's latest cache measurement and returns what it should clear, in KiB by kind.
     *
     * @param  string  $machine
     * @param  list<StorageShare>  $shares
     * @param  int  $clearedAt
     * @return array<string, int>
     */
    public function record(string $machine, array $shares, int $clearedAt): array
    {
        $at = CarbonImmutable::now()->getTimestamp();
        $rows = array_map(self::rowOf(...), $shares);

        $reports = $this->values->change(
            self::KEY,
            self::KEPT_SECONDS,
            static fn (array $kept): array => array_replace(self::current($kept, $at), [$machine => $rows]),
        );

        ksort($reports);

        $limit = $this->settings->numberOf(StorageLimit::SETTING) * StorageLimit::GIGABYTE;
        $available = $limit - $this->report->clearableBytes();

        foreach ($reports as $name => $other) {
            if ($name === $machine) {
                break;
            }

            $available -= array_sum(array_column($other, 'clearable'));
        }

        $needed = max(0, array_sum(array_column($rows, 'clearable')) - max(0, $available));
        $clear = [];
        $requestedAt = 0;

        foreach ($shares as $share) {
            $wanted = min($needed, $share->clearableBytes);

            $requested = $this->report->requestedClearAt($share->kind)
                ->filter(static fn (int $requestAt): bool => $requestAt > $clearedAt);

            foreach ($requested as $requestAt) {
                $wanted = $share->clearableBytes;
                $requestedAt = max($requestAt, $requestedAt);
            }

            $clear[$share->kind->value] = intdiv($wanted, 1024);

            $needed = max(0, $needed - $wanted);
        }

        $clear['requestedAt'] = $requestedAt;

        return $clear;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $now = CarbonImmutable::now()->getTimestamp();
        $reports = self::current($this->values->read(self::KEY), $now);
        $shares = [];

        foreach ($reports as $rows) {
            foreach ($rows as $row) {
                $kind = StorageKind::from($row['kind']);
                $measuredAt = CarbonImmutable::createFromTimestamp($row['at']);

                $shares[] = new StorageShare(
                    $kind,
                    $row['bytes'],
                    $measuredAt,
                    clearableBytes: $row['clearable'],
                    isOnServer: false,
                );
            }
        }

        return $shares;
    }

    /**
     * Cache reports less than a day old.
     *
     * @param  array<string, list<array{kind: string, bytes: int, clearable: int, at: int}>>  $reports
     * @param  int  $now
     * @return array<string, list<array{kind: string, bytes: int, clearable: int, at: int}>>
     */
    private static function current(array $reports, int $now): array
    {
        $cutoff = $now - self::KEPT_SECONDS;

        return array_filter($reports, static fn (array $rows): bool => max([0, ...array_column($rows, 'at')]) > $cutoff);
    }

    /**
     * The measured share as plain values.
     *
     * @param  StorageShare  $share
     * @return array{kind: string, bytes: int, clearable: int, at: int}
     */
    private static function rowOf(StorageShare $share): array
    {
        return [
            'kind' => $share->kind->value,
            'bytes' => $share->bytes,
            'clearable' => $share->clearableBytes,
            'at' => $share->measuredAt->getTimestamp(),
        ];
    }
}
