<?php

declare(strict_types=1);

namespace App\Http\Resolvers;

use App\Projects\Dtos\Support\ReportCodeSelection;
use App\Projects\Models\ProjectExportAttempt;
use App\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * The live export attempt that waits on this code, whoever owns it; none when no live attempt waits on it.
 *
 * @extends AbstractResolver<Option<ProjectExportAttempt>>
 */
final class WaitingExportAttemptResolver extends AbstractResolver
{
    /**
     * @param  ProjectExportAttemptResolver<Option<ProjectExportAttempt>>  $attempt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ProjectExportAttemptResolver::ACROSS_ACTORS, ProjectExportAttemptResolver::WAITING_ON)]
        private readonly ProjectExportAttemptResolver $attempt,

    ) {}

    /**
     * The resolver of the live attempt waiting on the code of this digest.
     */
    public static function withCodeDigest(string $digest): self
    {
        $selection = new ReportCodeSelection($digest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ProjectExportAttempt>
     */
    protected function resolveValue(): Option
    {
        return $this->attempt->resolve()->filter(self::isLive(...));
    }

    private static function isLive(ProjectExportAttempt $attempt): bool
    {
        return $attempt->isLive();
    }
}
