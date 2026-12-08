<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Actors\ActorReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Sequences\Dtos\Support\FollowedRunSelection;
use Domain\Sequences\Models\SequenceRun;

/**
 * The journal's own read of a run the actor follows, outside that actor's requests; refused when the actor follows no
 * such run.
 *
 * @extends AbstractResolver<SequenceRun>
 */
final class FollowedRunResolver extends AbstractResolver
{
    /**
     * @param  SequenceRunResolver<SequenceRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Scoped(SequenceRunResolver::OWNED_BY, 'actor')]
        private readonly SequenceRunResolver $run,

    ) {}

    /**
     * The resolver of the run with this id that the actor follows.
     */
    public static function of(ActorReference $follower, string $runId): self
    {
        $selection = new FollowedRunSelection($follower, $runId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): SequenceRun
    {
        return $this->run->resolve();
    }
}
