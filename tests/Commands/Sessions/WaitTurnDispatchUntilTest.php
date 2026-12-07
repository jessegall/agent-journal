<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Agents\Commands\ClaimTurnDispatch\ClaimTurnDispatchCommand;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Commands\WaitTurnDispatchUntil\WaitTurnDispatchUntilCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\TurnDispatch;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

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
        $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'turn dispatch claim',
            new ClaimTurnDispatchCommand(),
        );

        $this->journal->asSystem(new WaitTurnDispatchUntilCommand($request->id));

        $dispatch = TurnDispatchResolver::one($request->id)->resolve();
        $this->assertSame([null, false], [$dispatch->claim, $dispatch->due_at?->isFuture()]);
    }
}
