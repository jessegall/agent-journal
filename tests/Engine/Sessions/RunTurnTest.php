<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunTurn;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunTurn::class)]
final class RunTurnTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private const string INBOX_ID = '01jbbbbbbbbbbbbbbbbbbbbbb7';

    public function test_an_agent_number_in_the_run_subject_is_no_proof_of_delivery(): void
    {
        $run = $this->workInRun($this->actor(), self::INBOX_ID);

        $this->use($run, 'mcp__journal__messages_create', ToolType::Journal, ['to' => 'agent:7']);

        $this->assertFalse($run->turn()->hasJustAnswered());
    }

    /**
     * @param  class-string<Driver>  $driver
     */
    #[TestWith([StreamJsonDriver::class])]
    #[TestWith([AppServerDriver::class])]
    public function test_only_a_delivery_to_the_run_subject_before_further_work_counts(string $driver): void
    {
        Queue::fake();
        $actor = $this->actor();
        $recipient = $this->agentActor();
        $chat = $this->inboxWith($actor, $recipient);
        $other = $this->inboxWith($actor);
        $run = $this->runOn($actor->actorId(), DriverRunType::Turn, $chat->id, $driver);

        $this->sendFrom($run, $actor, $other->id);
        $this->assertFalse($run->turn()->hasJustAnswered());

        $outside = $this->agentOn($this->codexAccount('Recipient'));
        $this->sendFrom($run, $actor, "agent:{$outside->number}", isRefused: true);
        $this->assertFalse($run->turn()->hasJustAnswered());

        $observed = new OpenObservedRunCommand($recipient->actorId(), $run->id, $chat->id, 'child');
        $child = DriverRun::query()->findOrFail($this->dispatch($observed)->id);
        $this->sendFrom($child, $recipient, $chat->id);
        $this->assertTrue($child->turn()->hasJustAnswered());
        $this->assertFalse($run->turn()->hasJustAnswered());

        $this->sendFrom($run, $actor, "inbox:{$chat->id}");
        $this->use($run, 'mcp__journal__memories_create', ToolType::Journal);
        $stop = new HookCall('Stop', ['last_assistant_message' => 'I sent the report.'], ToolType::Other);
        $this->dispatch(new RecordHookCallCommand($run->id, $stop, HookResponse::neutral()));

        $this->assertTrue($run->turn()->hasJustAnswered());

        $this->use($run, 'Bash', ToolType::Shell);

        $this->assertFalse($run->turn()->hasJustAnswered());
    }

    /**
     * @param  class-string<Driver>  $driver
     */
    #[TestWith([AppServerDriver::class, 'webrun', ToolType::Web])]
    #[TestWith([StreamJsonDriver::class, 'WebSearch', ToolType::Web])]
    #[TestWith([StreamJsonDriver::class, 'Read', ToolType::Read])]
    #[TestWith([AppServerDriver::class, 'mcp__journal__search', ToolType::Journal])]
    #[TestWith([StreamJsonDriver::class, 'mcp__journal__documents_read', ToolType::Journal])]
    #[TestWith([StreamJsonDriver::class, 'mcp__journal__tasks_index', ToolType::Journal])]
    public function test_what_an_agent_writes_after_it_looked_something_up_does_not_only_close_its_reply(
        string $driver,
        string $tool,
        ToolType $type,
    ): void {
        Queue::fake();
        $agent = $this->agentActor();
        $chat = $this->inboxWith($this->actor(), $agent);
        $run = $this->runOn($agent->actorId(), DriverRunType::Turn, $chat->id, $driver);

        $this->sendFrom($run, $agent, "inbox:{$chat->id}");
        $this->assertTrue($run->turn()->hasJustAnswered());

        $this->use($run, $tool, $type);

        $this->assertFalse($run->turn()->hasJustAnswered());
    }

    public function test_a_headless_run_is_one_turn_and_a_terminal_is_in_none_before_its_first_call(): void
    {
        $actorId = $this->actor()->actorId();

        $headless = $this->runOn($actorId, DriverRunType::Turn);
        $terminal = $this->runOn($actorId, DriverRunType::Terminal);

        $this->assertSame([$headless->id], [...$headless->turn()->id()]);
        $this->assertTrue($terminal->turn()->id()->isEmpty());
        $this->assertTrue($terminal->turn()->lastId()->isEmpty());
    }

    public function test_a_late_call_belongs_to_the_turn_that_was_stopped(): void
    {
        $terminal = $this->runOn($this->actor()->actorId(), DriverRunType::Terminal);
        $prompt = new HookCall('UserPromptSubmit', ['prompt' => 'Go on.'], ToolType::Other);

        $this->dispatch(new RecordHookCallCommand($terminal->id, $prompt, HookResponse::neutral()));

        $turnId = $terminal->refresh()->turn()->id()->get();

        $this->dispatch(new StopDriverRunCommand($terminal->id));

        $turn = $terminal->refresh()->turn();

        $this->assertTrue($turn->id()->isEmpty());
        $this->assertSame($turnId, $turn->lastId()->get());
        $this->assertSame($turnId, $turn->idFor($prompt, isLate: true));
        $this->assertNotSame($turnId, $turn->idFor($prompt));
    }

    /**
     * A run of the actor on the given driver.
     *
     * @param  string  $actorId
     * @param  DriverRunType  $type
     * @param  string  $inboxId
     * @param  class-string<Driver>  $driver
     * @return DriverRun
     */
    private function runOn(
        string $actorId,
        DriverRunType $type,
        string $inboxId = self::INBOX_ID,
        string $driver = StreamJsonDriver::class,
    ): DriverRun {
        $command = new CreateDriverRunCommand(
            $actorId,
            $inboxId,
            DriverRun::hashOf(Str::random()),
            $driver,
            $type,
        );

        return DriverRun::query()->whereKey($this->dispatch($command)->id)->firstOrFail();
    }

    /**
     * Sends a message through the tool between its request and finish.
     */
    private function sendFrom(DriverRun $run, Actor $actor, string $to, bool $isRefused = false): void
    {
        $name = 'mcp__journal__messages_create';
        $callId = (string) Str::ulid();
        $payload = ['tool_name' => $name, 'tool_use_id' => $callId, 'tool_input' => ['to' => $to]];
        $tool = new Some($name);
        $request = new HookCall('PreToolUse', $payload, ToolType::Journal, toolName: $tool);
        $finish = new HookCall('PostToolUse', $payload, ToolType::Journal, toolName: $tool);

        $this->dispatch(new RecordHookCallCommand($run->id, $request, HookResponse::neutral()));

        $this->asActor($actor, function () use ($run, $to, $isRefused): void {
            $this->app->make(CurrentRun::class)->enter($run->asResource());

            $response = JournalServer::tool(CreateMessageTool::class, ['to' => $to, 'body' => 'A report.']);

            if ($isRefused) {
                $response->assertHasErrors();
            } else {
                $response->assertHasNoErrors();
            }
        });

        $this->dispatch(new RecordHookCallCommand($run->id, $finish, HookResponse::neutral()));
    }

    /**
     * The run asks to use the tool.
     *
     * @param  DriverRun  $run
     * @param  string  $name
     * @param  ToolType  $type
     * @param  array<string, mixed>  $input
     */
    private function use(DriverRun $run, string $name, ToolType $type, array $input = []): void
    {
        $payload = ['tool_name' => $name, 'tool_input' => $input];
        $call = new HookCall('PreToolUse', $payload, $type, toolName: new Some($name), shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));
    }
}
