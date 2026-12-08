<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Dtos\Support\RunSelection;
use App\Processes\Models\ProcessRun;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;

/**
 * The process run of this id, whoever started it and in whatever project, locked for a change.
 *
 * @extends AbstractResolver<ProcessRun>
 */
final class LockedProcessRunResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private readonly ProcessRunResolver $run,

    ) {}

    /**
     * The resolver of the run of this id, locked.
     */
    public static function withId(string $runId): self
    {
        $selection = new RunSelection($runId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): ProcessRun
    {
        return $this->run->resolve();
    }
}
