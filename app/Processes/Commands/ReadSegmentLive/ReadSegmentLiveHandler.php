<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadSegmentLive;

use App\Bus\Contracts\CommandHandler;
use App\Processes\LiveReader;
use App\Processes\Models\SegmentRun;

final readonly class ReadSegmentLiveHandler implements CommandHandler
{
    public function __construct(private LiveReader $reader) {}

    public function handle(ReadSegmentLiveCommand $command): string
    {
        $segment = SegmentRun::ownedForUpdate($command->segmentRunId);

        return $this->reader->read($segment);
    }
}
