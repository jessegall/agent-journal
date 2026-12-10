<?php

declare(strict_types=1);

namespace Domain\Reporting\Resolvers;

use App\Actors\ActorReference;
use App\Resolvers\Dtos\Support\ActorSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Reporting\Models\ReporterRun;
use PhpOption\Option;

/**
 * The reporter's running run; none while it runs none.
 *
 * @extends AbstractResolver<Option<ReporterRun>>
 *
 * @deprecated
 */
final class RunningReporterRunResolver extends AbstractResolver
{
    /**
     * @param  ReporterRunResolver<Option<ReporterRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ReporterRunResolver $run,

        // ----------[ Dependencies ]----------

        private readonly ActorSelection $page,

    ) {}

    /**
     * The resolver of the reporter's running run.
     */
    public static function of(ActorReference $reporter): self
    {
        $selection = new ActorSelection($reporter);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<ReporterRun>
     */
    protected function resolveValue(): Option
    {
        return $this->run->ofReporter($this->page->actor)->running()->resolve();
    }
}
