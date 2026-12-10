<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Resolvers;

use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Reporting\Models\ReporterRun;
use Domain\Reporting\Resolvers\ReporterRunResolver;
use PhpOption\Option;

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

        #[Optional]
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
        return $this->run->filed()->newestWindowFirst()->resolve();
    }
}
