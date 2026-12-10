<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\States\Dtos\WorkReference;
use App\Deprecated\Support\Resolver\AbstractResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Domain\Scripts\Dtos\Support\ScriptTriggerSelection;
use Domain\Scripts\Models\ScriptRun;
use PhpOption\Option;
use Domain\Scripts\Resolvers\ScriptRunResolver;

/**
 * The sequence the actor's next run on this work takes, after the others.
 *
 * @extends AbstractResolver<int>
 *
 * @deprecated
 */
final class NextRunSequenceResolver extends AbstractResolver
{
    /**
     * @param  ScriptRunResolver<Option<ScriptRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ScriptRunResolver $run,

        // ----------[ Dependencies ]----------

        private readonly ScriptTriggerSelection $page,

    ) {}

    /**
     * The resolver of the actor's next sequence on this work.
     */
    public static function of(ActorReference $actor, WorkReference $work): self
    {
        $selection = new ScriptTriggerSelection($actor, $work->key, '');
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    protected function resolveValue(): int
    {
        return $this->run->ofWork($this->page->work)->ownedBy($this->page->actor)->acrossActors()->newestSequenceFirst()->resolve()->map(self::sequenceAfter(...))->getOrElse(1);
    }

    private static function sequenceAfter(ScriptRun $run): int
    {
        return $run->sequence + 1;
    }
}
