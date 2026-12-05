<?php

declare(strict_types=1);

namespace App\Processes\Commands\VerifyRestoredOutput;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Data\RestoredCaptures;
use App\Processes\Data\SegmentCapture;
use App\Processes\ManifestCheck;
use App\Processes\Models\ProcessRun;

/**
 * Sets each segment's capture from its manifest as the disk holds it now: complete only when every chunk is there with
 * its original digest, otherwise incomplete or corrupt; nothing is made up.
 */
final readonly class VerifyRestoredOutputHandler implements CommandHandler
{
    public function __construct(private ManifestCheck $manifests) {}

    public function handle(VerifyRestoredOutputCommand $command): RestoredCaptures
    {
        $run = ProcessRun::query()->acrossActors()->whereKey($command->runId)->sole();
        $captures = [];

        foreach ($run->segments()->limit(ProcessRun::SEGMENT_LIMIT)->get() as $segment) {
            $segment->markCapture($this->manifests->stateOf($segment));
            $captures[] = new SegmentCapture($segment->id, $segment->capture_state);
        }

        return new RestoredCaptures($captures);
    }
}
