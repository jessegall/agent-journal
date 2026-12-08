<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Dtos\Support\RunSelection;
use App\Processes\Models\SegmentRun;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * A run's segments, as many as a run keeps.
 *
 * @extends AbstractResolver<Collection<int, SegmentRun>>
 */
final class SegmentBatchResolver extends AbstractResolver
{
    /**
     * @param  SegmentRunResolver<Collection<int, SegmentRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(SegmentRunResolver::OF_RUN_BATCH)]
        private readonly SegmentRunResolver $runs,

    ) {}

    /**
     * The resolver of the run's segments.
     */
    public static function ofRun(string $runId): self
    {
        $selection = new RunSelection($runId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, SegmentRun>
     */
    protected function resolveValue(): Collection
    {
        return $this->runs->resolve();
    }
}
