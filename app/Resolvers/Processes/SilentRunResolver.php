<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessRun;
use App\Records\Dtos\Support\MomentBatchSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * At most this many runs, of any actor, that sent nothing since the moment.
 *
 * @extends AbstractResolver<Collection<int, ProcessRun>>
 */
final class SilentRunResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(ProcessRunResolver::ACROSS_ACTORS), Scoped(ProcessRunResolver::SILENT_SINCE), Scoped(ProcessRunResolver::AT_MOST)]
        private readonly ProcessRunResolver $runs,

    ) {}

    /**
     * The resolver of at most this many runs silent since the moment.
     */
    public static function since(CarbonImmutable $moment, int $limit): self
    {
        $selection = new MomentBatchSelection($moment, $limit);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, ProcessRun>
     */
    protected function resolveValue(): Collection
    {
        return $this->runs->resolve();
    }
}
