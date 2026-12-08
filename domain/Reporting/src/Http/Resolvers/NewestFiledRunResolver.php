<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Reporting\Models\ReporterRun;
use PhpOption\Option;
use Domain\Reporting\Resolvers\ReporterRunResolver;

/**
 * The filed reporter run with the newest window; none before the first is filed.
 *
 * @extends AbstractResolver<Option<ReporterRun>>
 */
final class NewestFiledRunResolver extends AbstractResolver
{
    /**
     * @param  ReporterRunResolver<Option<ReporterRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ReporterRunResolver::FILED), Scoped(ReporterRunResolver::NEWEST_WINDOW_FIRST)]
        private readonly ReporterRunResolver $run,

    ) {}

    /**
     * The resolver of the newest filed run.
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
