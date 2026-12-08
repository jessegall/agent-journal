<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessRun;
use App\Records\Dtos\Support\RecordIdSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * These runs with all their segments, keyed by id; an id no run has is left out.
 *
 * @extends AbstractResolver<Collection<string, ProcessRun>>
 */
final class SegmentedRunResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Bind('ids'), Scoped(ProcessRunResolver::WITH_ALL_SEGMENTS)]
        private readonly ProcessRunResolver $runs,

    ) {}

    /**
     * The resolver of these runs with their segments.
     *
     * @param  list<string>  $ids
     */
    public static function among(array $ids): self
    {
        $selection = new RecordIdSelection($ids);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<string, ProcessRun>
     */
    protected function resolveValue(): Collection
    {
        return $this->runs->resolve()->keyBy('id');
    }
}
