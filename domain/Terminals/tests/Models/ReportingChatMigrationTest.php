<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Models;

use App\Engine\Options\Some;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Data\CreateChatData;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Core\Agents\Dto\StartedAgent;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Terminals\Commands\DisconnectTerminalChat\DisconnectTerminalChatCommand;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\EndedAgentReader;
use Domain\Terminals\Tests\Concerns\OffersMachines;
use Domain\Terminals\Tests\Concerns\SignsInOnMachines;
use Domain\Terminals\Tests\Concerns\StartsTerminalChats;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/database/migrations/2027_02_26_130000_keep_whether_a_chat_ends_with_its_report.php')]
final class ReportingChatMigrationTest extends EngineTestCase
{
    use OffersMachines;
    use SignsInOnMachines;
    use StartsTerminalChats;

    private const string MIGRATION = 'domain/Terminals/database/migrations/'
        .'2027_02_26_130000_keep_whether_a_chat_ends_with_its_report.php';

    public function test_a_chat_of_a_user_on_a_machine_outlasts_its_turn_and_a_dispatched_run_does_not(): void
    {
        Queue::fake([PackProjectBundle::class]);

        $parent = $this->startedChat();
        $machine = $this->onlineMachine();
        $project = TerminalChat::query()->forRun($parent->id)->firstOrFail()->project_id;

        $dispatched = $this->asActor(
            $parent->actorId,
            fn (): StartedAgent => $this->dispatch($this->startOnMachine($machine, $parent)),
        );

        $ofUser = $this->dispatch(new CreateChatCommand(
            $this->codexAccount('Work'),
            CreateChatData::new('Fixture review', 'gpt-6-luna', 'low'),
            new Some($project),
            machine: new Some(OnMachine::ANY),
        ));

        $work = TerminalChat::query()->forAgent($dispatched->agent->actorId)->sole();
        $chat = TerminalChat::query()->forAgent($ofUser->agentActorId)->sole();

        $this->assertFalse($chat->has_terminal_window);
        $this->assertCleanedOnly($work, $chat);

        $migration = require base_path(self::MIGRATION);

        $migration->down();

        $migration->up();

        $this->assertCleanedOnly($work, $chat);
    }

    /**
     * Asserts that once both programs are gone only the first run is over, and only its copy goes with its agent.
     */
    private function assertCleanedOnly(TerminalChat $work, TerminalChat $kept): void
    {
        $this->assertTrue($work->refresh()->ends_with_report);
        $this->assertFalse($kept->refresh()->ends_with_report);

        foreach ([$work, $kept] as $chat) {
            if ($chat->is_connected) {
                $this->dispatch(new DisconnectTerminalChatCommand($chat->id));
            }
        }

        $this->travel(6)->minutes();

        $reader = $this->app->make(EndedAgentReader::class);

        $this->assertSame([$work->driver_run_id], $reader->endedAmong([$work->driver_run_id, $kept->driver_run_id]));
    }
}
