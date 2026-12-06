<?php

declare(strict_types=1);

namespace App\Processes\Commands\CatchUpLiveReaders;

use App\Bus\Contracts\CommandHandler;
use App\Processes\LiveReader;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Locked;
use Carbon\CarbonImmutable;

final readonly class CatchUpLiveReadersHandler implements CommandHandler
{
    /**
     * The most segments one scan reads on.
     */
    public const int SEGMENT_LIMIT = 100;

    /**
     * How far back the scan looks for written segments.
     */
    public const int LOOKBACK_MINUTES = 10;

    /**
     * @param  SegmentRunResolver<SegmentRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private SegmentRunResolver $run,

        // ----------[ Dependencies ]----------

        private LiveReader $reader,

    ) {}

    /**
     * Reads on each segment written within the lookback, the newest first and each locked; a segment already read to its
     * end does nothing. Answers how many segments were looked at.
     */
    public function handle(CatchUpLiveReadersCommand $command): int
    {
        $since = CarbonImmutable::now()->subMinutes(self::LOOKBACK_MINUTES);
        $segments = $this->run->withOutputSince($since, self::SEGMENT_LIMIT)->many()->resolve();

        foreach ($segments as $segment) {
            $this->reader->read($segment);
        }

        return $segments->count();
    }
}
