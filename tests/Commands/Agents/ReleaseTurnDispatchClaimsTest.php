<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ClaimTurnDispatch\ClaimTurnDispatchCommand;
use App\Agents\Commands\ReleaseTurnDispatchClaims\ReleaseTurnDispatchClaimsCommand;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\TurnDispatch;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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
        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'turn dispatch claim',
            new ClaimTurnDispatchCommand(),
        );

        $release = new ReleaseTurnDispatchClaimsCommand(16);
        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn dispatch claims release', $release);

        $dispatch = TurnDispatch::query()->findOrFail($request->id);
        $this->assertSame([null, false], [$dispatch->claim, $dispatch->due_at?->isFuture()]);
    }
}
