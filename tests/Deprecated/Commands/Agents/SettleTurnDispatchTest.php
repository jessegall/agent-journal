<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\AdmitTurnDispatch\AdmitTurnDispatchCommand;
use App\Agents\Commands\ClaimTurnDispatch\ClaimTurnDispatchCommand;
use App\Agents\Commands\FailTurn\FailTurnCommand;
use App\Agents\Commands\SettleTurnDispatch\SettleTurnDispatchCommand;
use App\Agents\Data\TurnDispatchClaim;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Data\TurnFailure;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Enums\TurnFailureCategory;
use App\Sessions\Models\TurnDispatch;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * After a start the dispatch settles: a turn still reserved is tried again shortly, and a turn past its reservation
 * ends the dispatch, which drops its prompt.
 */
#[TestsCommand(SettleTurnDispatchCommand::class)]
final class SettleTurnDispatchTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_turn_still_reserved_after_its_start_is_tried_again_shortly(): void
    {
        $claim = $this->admitted();

        $this->settle($claim);

        $dispatch = TurnDispatchResolver::one($claim->id)->resolve();
        $this->assertSame([null, true], [$dispatch->claim, $dispatch->due_at?->isFuture()]);
    }

    public function test_a_turn_past_its_reservation_ends_the_dispatch_and_drops_its_prompt(): void
    {
        $claim = $this->admitted();
        $sessionId = (string) TurnDispatchResolver::one($claim->id)->resolve()->request?->sessionId;
        $failure = TurnFailure::of(TurnFailureCategory::StartRefused, 'no container');
        $this->journal->asSystem(new FailTurnCommand($sessionId, $claim->id, $failure),
            'turn failure',
        );

        $this->settle($claim);

        $dispatch = TurnDispatchResolver::one($claim->id)->resolve();
        $this->assertSame([null, null, null], [$dispatch->claim, $dispatch->due_at, $dispatch->request]);
    }

    private function admitted(): TurnDispatchClaim
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $session = AgentResolver::one($agent->id)->resolve()->liveSession ?? $this->fail('No session.');
        TurnDispatch::create(TurnRequest::forSession($session, 'Go on.', []));
        $claim = $this->journal->asSystem(new ClaimTurnDispatchCommand(),
            'turn dispatch claim',
        )->getOrCall(fn () => $this->fail('Nothing was due.'));
        $admit = new AdmitTurnDispatchCommand($claim->id, $claim->claim);
        $this->journal->asSystem($admit, 'turn preparation');

        return $claim;
    }

    private function settle(TurnDispatchClaim $claim): void
    {
        $settle = new SettleTurnDispatchCommand($claim->id, $claim->claim);
        $this->journal->asSystem($settle, 'turn dispatch settlement');
    }
}
