<?php

declare(strict_types=1);

namespace App\Deprecated\Access\StateEvents;

use App\Deprecated\Access\Contracts\AuthoritySource;
use App\Deprecated\Access\Dtos\FrameGrant;
use App\Deprecated\Access\Dtos\TrustedEntryAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\SystemActor;
use App\Agents\AgentContext;
use App\Deprecated\States\Data\StackTarget;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The original actor, authority and resolved targets admitted for an event.
 *
 * @deprecated
 */
final readonly class StateEventAudience
{
    /**
     * @param  list<StackTarget>  $targets
     * @param  Option<AgentContext>  $session
     * @param  Option<FrameGrant>  $engineFrame
     */
    public function __construct(
        public ActorReference $actor,
        public AuthoritySource $authority,
        public array $targets,
        public Option $session,
        public Option $engineFrame,
    ) {}

    /**
     * The caller of what a state answers to a fact it received by listening on its own stack: the engine, under a grant
     * for that one frame, as for a ticking state.
     */
    public static function listening(StackTarget $target, string $frameId): self
    {
        return new self(
            ActorReference::of(new SystemActor()),
            new TrustedEntryAuthority('state listener'),
            [$target],
            None::create(),
            new Some(new FrameGrant($target, $frameId)),
        );
    }

    public function allowsTarget(StackTarget $target): bool
    {
        return array_any($this->targets, fn (StackTarget $admitted) => $admitted->isSameAs($target));
    }
}
