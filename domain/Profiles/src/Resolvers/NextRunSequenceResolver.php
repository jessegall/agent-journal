<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Actors\ActorReference;
use App\States\Dtos\WorkReference;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Domain\Profiles\Dtos\Support\ProfileTriggerSelection;
use Domain\Profiles\Models\ProfileRun;
use PhpOption\Option;

/**
 * The sequence the actor's next run on this work takes, after the others.
 *
 * @extends AbstractResolver<int>
 */
final class NextRunSequenceResolver extends AbstractResolver
{
    /**
     * @param  ProfileRunResolver<Option<ProfileRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        #[Scoped(ProfileRunResolver::OF_WORK)]
        #[Scoped(ProfileRunResolver::OWNED_BY)]
        #[Scoped(ProfileRunResolver::ACROSS_ACTORS)]
        #[Scoped(ProfileRunResolver::NEWEST_SEQUENCE_FIRST)]
        private readonly ProfileRunResolver $run,

    ) {}

    /**
     * The resolver of the actor's next sequence on this work.
     */
    public static function of(ActorReference $actor, WorkReference $work): self
    {
        $selection = new ProfileTriggerSelection($actor, $work->key, '');
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    protected function resolveValue(): int
    {
        return $this->run->resolve()->map(self::sequenceAfter(...))->getOrElse(1);
    }

    private static function sequenceAfter(ProfileRun $run): int
    {
        return $run->sequence + 1;
    }
}
