<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Records\Dtos\Support\MomentSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Domain\Reporting\Models\ReporterRun;
use PhpOption\Option;

/**
 * Whether a reporter run started since the moment.
 *
 * @extends AbstractResolver<bool>
 *
 * @deprecated
 */
final class StartedRunResolver extends AbstractResolver
{
    /**
     * @param  ReporterRunResolver<Option<ReporterRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ReporterRunResolver $run,

        // ----------[ Dependencies ]----------

        private readonly MomentSelection $page,

    ) {}

    /**
     * The resolver of whether a run started since the moment.
     */
    public static function since(CarbonImmutable $moment): self
    {
        $selection = new MomentSelection($moment);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): bool
    {
        return $this->run->startedSince($this->page->moment)->exists();
    }
}
