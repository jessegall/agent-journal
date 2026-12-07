<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ClaimTurnDispatch\ClaimTurnDispatchCommand;
use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\TurnDispatch;
use PhpOption\Option;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The dispatcher takes the turn due longest under a claim of its own, which holds it until the claim runs out.
 */
#[TestsCommand(ClaimTurnDispatchCommand::class)]
final class ClaimTurnDispatchTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_dispatcher_takes_the_due_turn_and_holds_it_against_a_second_take(): void
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $session = AgentResolver::one($agent->id)->resolve()->liveSession ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        TurnDispatch::create($request);

        $first = $this->claim();
        $second = $this->claim();

        $dispatch = TurnDispatch::query()->findOrFail($request->id);
        $this->assertSame([$request->id, $dispatch->claim, true], [$first->get()->id, $first->get()->claim, $second->isEmpty()]);
    }

    public function test_nothing_is_taken_while_no_turn_is_due(): void
    {
        $this->journal->owner();

        $this->assertTrue($this->claim()->isEmpty());
    }

    /**
     * @return Option<TurnDispatchClaim>
     */
    private function claim(): Option
    {
        return $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'turn dispatch claim',
            new ClaimTurnDispatchCommand(),
        );
    }
}
