<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordFileChanges\RecordFileChangesCommand;
use App\Engine\Sessions\Data\RecordFileChangesData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\StateTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorContract;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Notifications\Tests\Support\ResolvesNotifications;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\States\ScriptStopState;
use Tests\Support\TimeLimits\TimeLimit;

#[StateTest(ScriptStopState::class)]
final class ScriptStopStateTest extends EngineTestCase
{
    use ResolvesMessages;
    use ResolvesNotifications;
    use SeedsAccounts;

    /**
     * The sample seen.
     */
    private const string SAMPLE_SEEN = 'Seen.';

    /**
     * The run folder.
     */
    private const string RUN_FOLDER = '/workspace/shop';

    /**
     * The look again.
     */
    private const string LOOK_AGAIN = 'Read {file} once more before you stop.';

    public function test_the_third_stop_of_an_agent_requests_a_handover_while_another_agent_counts_apart(): void
    {
        $this->actor();

        $first = $this->agentActor();
        $second = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nACTOR STORE stops = 0\n\nON StopRequested AS hook\n  SET stops = stops + 1\n  IF stops IS 3\n    SEND \"".self::SAMPLE_SEEN."\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Third stop', source: $source)),
        );

        $call = new HookCall('Stop', [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $firstStops = [
            $this->dispatch(new ListenHookCommand($first->actorId(), $call)),
            $this->dispatch(new ListenHookCommand($first->actorId(), $call)),
            $this->dispatch(new ListenHookCommand($first->actorId(), $call)),
        ];

        $this->dispatch(new ListenHookCommand($second->actorId(), $call));

        $this->assertNotSame(HookDecision::Deny, $firstStops[1]->decision);
        $this->assertSame(HookDecision::Deny, $firstStops[2]->decision);

        $this->assertDatabaseHas('script_store_values', [
            'actor_id' => $first->actorId(),
            'name' => 'stops',
            'value' => '{"value":3}',
        ]);

        $this->assertDatabaseHas('script_store_values', [
            'actor_id' => $second->actorId(),
            'name' => 'stops',
            'value' => '{"value":1}',
        ]);
    }

    #[TimeLimit(seconds: 10, reason: 'Two agents and their scripts write twenty messages before the chain stops.')]
    public function test_a_stop_names_each_php_file_the_agent_changed_outside_vendor(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON StopRequested AS hook\n  FOR EACH file IN hook.changedFiles\n    IF file ENDS WITH \".php\" AND NOT (file STARTS WITH \"vendor/\")\n      SEND \"".self::LOOK_AGAIN."\"\n    END\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Look again', source: $source)),
        );

        $runId = $this->openRunOf($agent);

        $changes = [
            $this->changedFile(self::RUN_FOLDER.'/app/Order.php'),
            $this->changedFile(self::RUN_FOLDER.'/vendor/acme/Lib.php'),
            $this->changedFile(self::RUN_FOLDER.'/app/Invoice.php'),
            $this->changedFile(self::RUN_FOLDER.'/notes.md'),
        ];

        $this->dispatch(new RecordFileChangesCommand($runId, RecordFileChangesData::new($changes)));

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall()));
        $given = $response->context->getOrElse('').$response->reason->getOrElse('');

        $orderLine = str_replace('{file}', 'app/Order.php', self::LOOK_AGAIN);
        $invoiceLine = str_replace('{file}', 'app/Invoice.php', self::LOOK_AGAIN);

        $this->assertStringContainsString($orderLine, $given);
        $this->assertStringContainsString($invoiceLine, $given);
        $this->assertStringNotContainsString('vendor/', $given);
        $this->assertStringNotContainsString('notes.md', $given);
    }

    public function test_a_stop_without_changed_files_sends_nothing(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON StopRequested AS hook\n  FOR EACH file IN hook.changedFiles\n    SEND \"".self::LOOK_AGAIN."\"\n  END\nEND\n";

        $this->dispatch(
            new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Look again', source: $source)),
        );

        $this->openRunOf($agent);

        $response = $this->dispatch(new ListenHookCommand($agent->actorId(), $this->stopCall()));

        $this->assertNotSame(HookDecision::Deny, $response->decision);
        $this->assertTrue($response->context->isEmpty());
    }

    public function test_a_line_sent_at_a_stop_refuses_the_stop_once_a_turn(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $source = "USE Journal.Agents.Hooks\n\nGLOBAL SCOPE Journal.Actors.Scope.Agent\n\nON StopRequested AS hook\n  SEND \"Name the tests you ran.\"\nEND\n";

        $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: 'Tests', source: $source)));

        $call = new HookCall('Stop', [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());
        $first = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
        $second = $this->dispatch(new ListenHookCommand($agent->actorId(), $call));

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertNotSame(HookDecision::Deny, $second->decision);
    }

    /**
     * Opens a run of the agent in the run folder, and gives its id.
     */
    private function openRunOf(ActorContract $agent): string
    {
        $command = new CreateDriverRunCommand(
            $agent->actorId(),
            'stop',
            DriverRun::hashOf('token'),
            StreamJsonDriver::class,
            workingFolder: new Some(self::RUN_FOLDER),
        );

        return $this->dispatch($command)->id;
    }

    /**
     * A one-line change of the file at the path.
     */
    private function changedFile(string $path): FileChangeData
    {
        return new FileChangeData($path, FileChangeType::Update, 1, 1, []);
    }

    /**
     * The hook call of an agent that wants to stop.
     */
    private function stopCall(): HookCall
    {
        return new HookCall('Stop', [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());
    }
}
