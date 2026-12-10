<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers;

use App\Deprecated\Projects\Dtos\Support\ReportCodeSelection;
use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Resolvers\Projects\ProjectExportAttemptResolver;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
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

        #[Optional]
        private readonly ProjectExportAttemptResolver $attempt,

        // ----------[ Dependencies ]----------

        private readonly ReportCodeSelection $page,

    ) {}

    /**
     * The resolver of the live attempt waiting on the code of this digest.
     */
    public static function withCodeDigest(string $digest): self
    {
        $selection = new ReportCodeSelection($digest);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<ProjectExportAttempt>
     */
    protected function resolveValue(): Option
    {
        return $this->attempt->acrossActors()->waitingOn($this->page->codeDigest)->resolve()->filter(self::isLive(...));
    }

    private static function isLive(ProjectExportAttempt $attempt): bool
    {
        return $attempt->isLive();
    }
}
