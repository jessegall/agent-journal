<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Drivers;

use App\Agents\Commands\ChangeAgentRunSettings\ChangeAgentRunSettingsCommand;
use App\Deprecated\Drivers\Dtos\DriverContext;
use App\Deprecated\Drivers\Scenario\ScenarioDriver;
use App\Messages\Models\Message;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Fixtures\Agents\TestStart;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\Support\Wire\ScenarioWire;
use Tests\Deprecated\TestCase;

#[OverTheWire]
#[TimeLimit(seconds: 45, reason: 'Two replay turns send native hooks and MCP calls through the application.')]
final class ScenarioDriverTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = ['agent_stacks', 'skill_reads', 'messages', 'chat_messages', 'dock_entries'];

    private const string OUTPUT = 'journal-scenario-output';

    private const string ECHO_COMMAND = '/bin/echo '.self::OUTPUT;

    private const string SKILL = 'journal';

    private const string WORK_CONTAINER = 'recorded-work-container';

    private int $number;

    private string $skills;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skills = $this->useTemporaryFolderFor(RootFolder::SessionSkills);
    }

    public function test_replay_opens_and_continues_the_chat_and_delivers_output_and_a_tagged_reply(): void
    {
        config(['journal.processes.runner' => true]);
        $drivers = [...config('journal.drivers'), ScenarioDriver::class];
        config(['journal.drivers' => $drivers]);
        $this->journal->owner()->holdSupervisorStarts()->idleAgent('Scenario')->startSession(
            'Scenario',
            'Scenario',
            'scenario',
        );
        $start = $this->journal->testStartCalled('Scenario');
        $sessionId = $start->session->id;
        $agentId = $start->agent->id;
        $this->useRecordedDockerExec($sessionId);
        $this->journal->asOwner(new ChangeAgentRunSettingsCommand($sessionId, 'scenario-standard'));
        $this->journal->refreshSkills();
        $this->journal->handSkillsTo($start->session);
        self::assertTrue($start->session->hasSkill(self::SKILL));
        $start->session->runIn('recorded-container');
        $inbox = $this->journal->sharedInbox('Owner', 'Scenario')->sharedInboxOf('Owner', 'Scenario');
        $message = $this->journal->postMessage('Owner', $inbox, 'Check the scenario');

        $first = $this->replay($start, 'scenario-standard', 'low', isResumed: false);
        $this->journal->asOwner(new ChangeAgentRunSettingsCommand($sessionId, 'scenario-detailed'));
        $this->journal->asOwner(new ChangeAgentRunSettingsCommand($sessionId, null, 'high'));
        $settings = $start->session->refresh();
        $followUp = $this->journal->postMessage('Owner', $inbox, 'Check the resumed scenario');
        $second = $this->replay($start, $settings->model, $settings->effort, isResumed: true);
        $reply = Message::query()->where('target_message_id', $message->id)->sole();
        $secondReply = Message::query()->where('target_message_id', $followUp->id)->sole();
        $latest = $this->journal->runOfOutput($this->number);

        self::assertStringContainsString('scenario-standard', $first);
        self::assertStringContainsString('scenario-detailed', $second);
        self::assertStringContainsString('high', $second);
        self::assertStringContainsString('scenario-standard', $reply->body);
        self::assertStringContainsString('scenario-detailed', $secondReply->body);
        self::assertStringContainsString('high', $secondReply->body);
        self::assertSame(LifecycleStatus::Ended, $latest->lifecycle);
        self::assertTrue($start->session->skillReadEntries()->exists());
    }

    /**
     * One generation of the kept replay program: it opens, takes one prompt and ends with its input.
     */
    private function replay(TestStart $start, string $model, string $effort, bool $isResumed): string
    {
        $driver = $this->app->make(ScenarioDriver::class);
        $context = new DriverContext($start->session->id, 'generation', 'provider-session', $isResumed, $model, $effort);
        $arguments = array_slice($driver->protocolCommand($context), 1);
        $open = $driver->open($context)[0];
        $prompt = $driver->prompt('Check the chat', $context);
        $input = $open->line."\n".$prompt->line."\n";
        $wire = new ScenarioWire($this->journal, $start);

        return $wire->run(
            $arguments,
            ['JOURNAL_SCENARIO_SKILLS' => $this->skills.'/'.$start->session->id],
            $this->superviseWatchedOutput(...),
            $input,
        );
    }

    private function superviseWatchedOutput(string $path, string $body, string $response): void
    {
        if ($path !== '/agent/mcp/v1' || json_decode($body, true)['params']['name'] !== 'start_process') {
            return;
        }

        $this->number = json_decode($response, true)['result']['structuredContent']['output'];
        $this->journal->assertSupervisorStarted($this->number)->superviseOutput($this->number);
    }

    private function useRecordedDockerExec(string $sessionId): void
    {
        $recording = base_path('tests/Deprecated/Fixtures/Docker');
        $output = File::get($recording.'/scenario-exec-output.bin');
        $state = File::get($recording.'/scenario-exec-state.json');
        $inspection = File::get($recording.'/scenario-work-container.json');
        $container = self::WORK_CONTAINER;
        $inspectionAddresses = [
            "http://docker/containers/journal-work-{$sessionId}/json",
            "http://docker/containers/{$container}/json",
        ];
        Http::fake(function (Request $request, array $options) use (
            $output,
            $state,
            $inspection,
            $container,
            $inspectionAddresses,
        ) {
            $url = $request->url();

            if (in_array($url, $inspectionAddresses, true)) {
                return Http::response($inspection);
            }

            if ($url === "http://docker/containers/{$container}/exec") {
                self::assertSame(['-c', self::ECHO_COMMAND], array_slice($request['Cmd'], -2));

                return Http::response(['Id' => 'recorded-exec'], 201);
            }

            if ($url === 'http://docker/exec/recorded-exec/start') {
                $options['sink']->write($output);

                return Http::response('');
            }

            if ($url === 'http://docker/exec/recorded-exec/json') {
                return Http::response($state);
            }

            return null;
        });
    }
}
