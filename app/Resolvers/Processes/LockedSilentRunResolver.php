<?php

declare(strict_types=1);

namespace App\Resolvers\Processes;

use App\Processes\Models\ProcessRun;
use App\Records\Dtos\Support\IdMomentSelection;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use PhpOption\Option;

/**
 * The run of this id, of any actor, locked for a change, when it sent nothing since the moment; none once it was heard.
 *
 * @extends AbstractResolver<Option<ProcessRun>>
 */
final class LockedSilentRunResolver extends AbstractResolver
{
    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS), Scoped(ProcessRunResolver::SILENT_SINCE)]
        private readonly ProcessRunResolver $run,

    ) {}

    /**
     * The resolver of the run of this id, when it is still silent.
     */
    public static function withId(string $id, CarbonImmutable $moment): self
    {
        $selection = new IdMomentSelection($id, $moment);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ProcessRun>
     */
    protected function resolveValue(): Option
    {
        return $this->run->resolve();
    }
}
