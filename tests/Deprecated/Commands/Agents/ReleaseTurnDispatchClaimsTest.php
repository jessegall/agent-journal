<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\ClaimTurnDispatch\ClaimTurnDispatchCommand;
use App\Agents\Commands\ReleaseTurnDispatchClaims\ReleaseTurnDispatchClaimsCommand;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\TurnDispatch;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A dispatcher that starts after one was killed takes back the turns the killed one held, due at once.
 */
#[TestsCommand(ReleaseTurnDispatchClaimsCommand::class)]
final class ReleaseTurnDispatchClaimsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_turn_a_killed_dispatcher_held_is_due_again_at_once(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $session = AgentResolver::one($agent->id)->resolve()->liveSession ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        TurnDispatch::create($request);
        $this->journal->asSystem(new ClaimTurnDispatchCommand(),
            'turn dispatch claim',
        );

        $release = new ReleaseTurnDispatchClaimsCommand(16);
        $this->journal->asSystem($release, 'turn dispatch claims release');

        $dispatch = TurnDispatch::query()->findOrFail($request->id);
        $this->assertSame([null, false], [$dispatch->claim, $dispatch->due_at?->isFuture()]);
    }
}
