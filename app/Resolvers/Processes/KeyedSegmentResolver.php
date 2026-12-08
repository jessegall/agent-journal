<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Dtos\SegmentKey;
use App\Processes\Dtos\Support\RunSegmentSelection;
use App\Processes\Models\SegmentRun;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

/**
 * The segment of a run at its key; refused when the run has none there.
 *
 * @extends AbstractResolver<SegmentRun>
 */
final class KeyedSegmentResolver extends AbstractResolver
{
    /**
     * @param  SegmentRunResolver<SegmentRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(SegmentRunResolver::AT_SEGMENT)]
        private readonly SegmentRunResolver $run,

    ) {}

    /**
     * The resolver of the run's segment at this key.
     */
    public static function at(string $runId, SegmentKey $segment): self
    {
        $selection = new RunSegmentSelection($runId, $segment);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): SegmentRun
    {
        return $this->run->resolve();
    }
}
