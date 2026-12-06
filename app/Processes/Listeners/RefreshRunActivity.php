<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\RunUpdateSender;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * A committed chunk changes its segment's activity view: the pages that show the run get a live update, at most one a
 * second.
 */
#[InCommandTransaction]
final readonly class RefreshRunActivity implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SegmentRunResolver $run,

        // ----------[ Dependencies ]----------

        private RunUpdateSender $updates,

    ) {}

    public function handle(OutputChunkCommitted $committed): void
    {
        $segment = $this->run->option($committed->segmentRunId)->resolve();
        $segment->forAll($this->updates->progressed(...));
    }
}
