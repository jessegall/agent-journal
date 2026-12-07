<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Agents\Commands\WatchTurn\WatchTurnCommand;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The queue worker watches only a turn whose container runs; a turn still reserved, or one never reserved, needs no
 * watching.
 */
#[TestsCommand(WatchTurnCommand::class)]
final class WatchTurnTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_turn_not_running_needs_no_watching(): void
    {
        $session = AgentResolver::one($this->journal->owner()->createAgent('Main')->id)->resolve()->liveSession ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        $this->journal->runAtTrustedEntry(CommandEntry::DriverWorker, 'turn start', new StartTurnCommand($request));

        $this->assertFalse($this->watch($session->id, $request->id));
        $this->assertFalse($this->watch($session->id, '01jnoturn000000000000000000'));
    }

    private function watch(string $sessionId, string $turnId): bool
    {
        return $this->journal->runAtTrustedEntry(
            CommandEntry::DriverWorker,
            'turn watch',
            new WatchTurnCommand($sessionId, $turnId),
        )->get();
    }
}
