<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\OpenSessionStack;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\States\Support\SessionBaseStateFactory;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\Concerns\PushesStates;
use App\Deprecated\States\MomentReplyDriver;
use App\Deprecated\States\StackRestorer;
use App\Deprecated\States\StackTransaction;
use App\Deprecated\States\StateTypeCatalogue;
use App\Deprecated\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;

/**
 * Opens the session's stack on its base states, the profile state at the bottom, or leaves the one a racing start
 * opened first.
 *
 * @deprecated
 */
final readonly class OpenSessionStackHandler implements CommandHandler
{
    use PushesStates;
    use ResolvesTargetStacks;

    public function __construct(
        private StackTransaction $transaction,
        private StateTypeCatalogue $types,
        private StackRestorer $restorer,
        private MomentReplyDriver $moments,
        private SessionBaseStateFactory $baseStates,
    ) {}

    public function handle(OpenSessionStackCommand $command): void
    {
        $target = AgentSessionResolver::one($command->sessionId)->resolve()->target;

        $this->transaction->assertOpen($target);

        $states = $this->baseStates->statesFor($target);
        $frames = $this->baseStates->framesFor($states);
        $existing = $this->lockedAuthorizedStackOf($target);
        $record = $existing->getOrCall(fn (): AgentStackRecord => AgentStackRecord::create($target, $frames, $this->types->ticking()));

        $record->assertOpen($target);
        $record->frames->assertBottom();

        if ($existing->isEmpty()) {
            $this->pushInitialChildren($target, $record, $states);
        }
    }

    /**
     * @param  list<AgentState>  $states
     */
    private function pushInitialChildren(StackTarget $target, AgentStackRecord $record, array $states): void
    {
        foreach ($states as $state) {
            foreach ($state->initialChildren() as $child) {
                $this->pushState($target, $record, $child);
            }
        }
    }
}
