<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Reporting\Models\ReporterRun;
use PhpOption\Option;

/**
 * The reporter run with the newest window, filed or not; none before the first starts.
 *
 * @extends AbstractResolver<Option<ReporterRun>>
 */
final class NewestWindowRunResolver extends AbstractResolver
{
    /**
     * @param  ReporterRunResolver<Option<ReporterRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ReporterRunResolver::NEWEST_WINDOW_FIRST)]
        private readonly ReporterRunResolver $run,

    ) {}

    /**
     * The resolver of the run with the newest window.
     */
    public static function now(): self
    {
        return ResolverFactory::build(self::class, ResolverContext::of([]));
    }

    /**
     * @return Option<ReporterRun>
     */
    protected function resolveValue(): Option
    {
        return $this->run->resolve();
    }
}
