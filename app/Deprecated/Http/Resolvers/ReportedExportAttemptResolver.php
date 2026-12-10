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
 * The export attempt a folder reported with this code, whoever owns it; none for an unknown code.
 *
 * @extends AbstractResolver<Option<ProjectExportAttempt>>
 */
final class ReportedExportAttemptResolver extends AbstractResolver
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
     * The resolver of the attempt reported with the code of this digest.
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
        return $this->attempt->acrossActors()->reportedWith($this->page->codeDigest)->resolve();
    }
}
