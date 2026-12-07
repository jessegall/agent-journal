<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenSessionStack;

use App\Agents\Models\AgentStackRecord;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Sessions\States\Support\SessionBaseStateFactory;
use App\States\AgentState;
use App\States\Data\StackTarget;
use App\States\Mutations\StatePush;
use App\States\StackTransaction;
use App\States\StateTypeCatalogue;

/**
 * Opens the session's stack on its base states, the profile state at the bottom, or leaves the one a racing start
 * opened first.
 */
final readonly class OpenSessionStackHandler implements CommandHandler
{
    public function __construct(
        private StackTransaction $transaction,
        private StateTypeCatalogue $types,
        private StatePush $push,
        private SessionBaseStateFactory $baseStates,
    ) {}

    public function handle(OpenSessionStackCommand $command): void
    {
        $target = AgentSessionResolver::one($command->sessionId)->resolve()->target;

        $this->transaction->assertOpen($target);

        $states = $this->baseStates->statesFor($target);
        $frames = $this->baseStates->framesFor($states);

        $existing = AgentStackRecordResolver::authorizedFor($target)->locked()->optional()->resolve();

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
                $this->push->push($target, $record, $child);
            }
        }
    }
}
