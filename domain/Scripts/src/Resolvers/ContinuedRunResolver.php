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
 * The run a trigger is answered by: the run it started, else the actor's unfinished run on this work, which the new
 * trigger continues; none when it starts a new run.
 *
 * @extends AbstractResolver<Option<ScriptRun>>
 *
 * @deprecated
 */
final class ContinuedRunResolver extends AbstractResolver
{
    /**
     * @param  ScriptRunResolver<Option<ScriptRun>>  $started
     * @param  ScriptRunResolver<Option<ScriptRun>>  $unfinished
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ScriptRunResolver $started,

        #[Optional]
        private readonly ScriptRunResolver $unfinished,

        // ----------[ Dependencies ]----------

        private readonly ScriptTriggerSelection $page,

    ) {}

    /**
     * The resolver of the run this trigger continues.
     */
    public static function of(ActorReference $actor, WorkReference $work, string $reference): self
    {
        $selection = new ScriptTriggerSelection($actor, $work->key, $reference);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Option<ScriptRun>
     */
    protected function resolveValue(): Option
    {
        return $this->started->ofWork($this->page->work)->ownedBy($this->page->actor)->acrossActors()->underTrigger($this->page->reference)->resolve()->orElse($this->unfinished->ofWork($this->page->work)->ownedBy($this->page->actor)->unfinished()->acrossActors()->resolve());
    }
}
