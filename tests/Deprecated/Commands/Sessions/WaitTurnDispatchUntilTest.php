<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Agents\Commands\ClaimTurnDispatch\ClaimTurnDispatchCommand;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Sessions\TurnDispatchResolver;
use App\Deprecated\Sessions\Commands\WaitTurnDispatchUntil\WaitTurnDispatchUntilCommand;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Models\TurnDispatch;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A claimed turn dispatch let go of has no claim and is due at once.
 */
#[TestsCommand(WaitTurnDispatchUntilCommand::class)]
final class WaitTurnDispatchUntilTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_dispatch_loses_its_claim_and_is_due_at_once(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $session = AgentResolver::one($agent->id)->resolve()->liveSession ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        TurnDispatch::create($request);
        $this->journal->asSystem(new ClaimTurnDispatchCommand(),
            'turn dispatch claim',
        );

        $this->journal->asSystem(new WaitTurnDispatchUntilCommand($request->id));

        $dispatch = TurnDispatchResolver::one($request->id)->resolve();
        $this->assertSame([null, false], [$dispatch->claim, $dispatch->due_at?->isFuture()]);
    }
}
