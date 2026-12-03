<?php

declare(strict_types=1);

namespace App\Processes\Commands\CatchUpLiveReaders;

use App\Bus\Contracts\CommandHandler;
use App\Processes\LiveReader;
use App\Processes\Models\PartRun;
use Carbon\CarbonImmutable;

final readonly class CatchUpLiveReadersHandler implements CommandHandler
{
    /**
     * The most parts one scan reads on.
     */
    public const int PART_LIMIT = 100;

    /**
     * How far back the scan looks for written parts.
     */
    public const int LOOKBACK_MINUTES = 10;

    public function __construct(private LiveReader $reader) {}

    /**
     * Reads on each part written within the lookback, the newest first and each locked; a part already read to its
     * end does nothing. Answers how many parts were looked at.
     */
    public function handle(CatchUpLiveReadersCommand $command): int
    {
        $parts = PartRun::query()
            ->withOutputSince(CarbonImmutable::now()->subMinutes(self::LOOKBACK_MINUTES))
            ->limit(self::PART_LIMIT)
            ->lockForUpdate()
            ->get();

        foreach ($parts as $part) {
            $this->reader->read($part);
        }

        return $parts->count();
    }
}
