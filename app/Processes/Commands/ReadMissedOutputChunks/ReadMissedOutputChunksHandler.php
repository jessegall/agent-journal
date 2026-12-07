<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadMissedOutputChunks;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Processes\LiveReader;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Database\Eloquent\Collection;

// ----------[ Scopes ]----------

#[Scoped(SegmentRun::class, new PredicateScope('writtenRecently'))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::HostControl, 'process catch-up readers')]

/**
 * Reads the live readers on over the segments written recently.
 */
final readonly class ReadMissedOutputChunksHandler implements CommandHandler
{
    /**
     * @param  SegmentRunResolver<Collection<int, SegmentRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock]
        private SegmentRunResolver $runs,

        // ----------[ Dependencies ]----------

        private LiveReader $reader,

    ) {}

    /**
     * Reads on each segment written within the lookback, the newest first and each locked; a segment already read to its
     * end does nothing. Answers how many segments were looked at.
     */
    public function handle(ReadMissedOutputChunksCommand $command): int
    {
        $segments = $this->runs->resolve();

        foreach ($segments as $segment) {
            $this->reader->read($segment);
        }

        return $segments->count();
    }
}
