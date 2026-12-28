<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Generator;
use Override;

/**
 * What an agent reads with its next prompt after a stopped turn, so it leaves that work until it is asked for again.
 */
#[State(AgentActorType::class, 'agents.stopped_work', uniqueBy: new Some(['subject']))]
final class StoppedWorkState extends ActorState
{
    /**
     * What the stopped turn was about.
     */
    public string $subject;

    /**
     * Whether the agent read it.
     */
    public bool $isTold = false;

    public function __construct(private readonly WalkedAgentReader $walked) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isTold;
    }

    /**
     * Names the stop with the first prompt about the same subject.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $isAboutSubject = $this->walked->openRunOf($this->actorId)
            ->filter(fn (DriverRunContract $open): bool => $open->subject === $this->subject)
            ->isDefined();

        if (! $isAboutSubject) {
            return;
        }

        yield new ContextLine(__('agents.prompts.work_stopped'));

        yield new OnDelivery(function (): array {
            $this->isTold = true;

            return [];
        });
    }
}
