<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\OutputChunkCommitted;
use App\Processes\Models\SegmentRun;
use App\Processes\RunUpdateSender;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

/**
 * A committed chunk changes its segment's activity view: the pages that show the run get a live update, at most one a
 * second.
 */
#[InCommandTransaction]
final readonly class RefreshRunActivity implements Listener
{
    /**
     * @param  SegmentRunResolver<Option<SegmentRun>>  $segment
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('segmentRunId')]
        private SegmentRunResolver $segment,

        // ----------[ Dependencies ]----------

        private RunUpdateSender $updates,

    ) {}

    public function handle(OutputChunkCommitted $committed): void
    {
        $segment = $this->segment->resolve();
        $segment->forAll($this->updates->progressed(...));
    }
}
