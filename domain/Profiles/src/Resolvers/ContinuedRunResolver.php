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
 * The run a trigger is answered by: the run it started, else the actor's unfinished run on this work, which the new
 * trigger continues; none when it starts a new run.
 *
 * @extends AbstractResolver<Option<ProfileRun>>
 */
final class ContinuedRunResolver extends AbstractResolver
{
    /**
     * @param  ProfileRunResolver<Option<ProfileRun>>  $started
     * @param  ProfileRunResolver<Option<ProfileRun>>  $unfinished
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        #[Scoped(ProfileRunResolver::ACROSS_ACTORS)]
        #[Scoped(ProfileRunResolver::OWNED_BY)]
        #[Scoped(ProfileRunResolver::OF_WORK)]
        #[Scoped(ProfileRunResolver::UNDER_TRIGGER)]
        private readonly ProfileRunResolver $started,

        #[Optional]
        #[Scoped(ProfileRunResolver::ACROSS_ACTORS)]
        #[Scoped(ProfileRunResolver::OWNED_BY)]
        #[Scoped(ProfileRunResolver::OF_WORK)]
        #[Scoped(ProfileRunResolver::UNFINISHED)]
        private readonly ProfileRunResolver $unfinished,

    ) {}

    /**
     * The resolver of the run this trigger continues.
     */
    public static function of(ActorReference $actor, WorkReference $work, string $reference): self
    {
        $selection = new ProfileTriggerSelection($actor, $work->key, $reference);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Option<ProfileRun>
     */
    protected function resolveValue(): Option
    {
        return $this->started->resolve()->orElse($this->unfinished->resolve());
    }
}
