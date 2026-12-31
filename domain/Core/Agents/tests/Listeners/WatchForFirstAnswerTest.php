<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Drivers\Codex\AppServerDriver;
use App\Drivers\Codex\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Jobs\LookForFirstAnswer;
use Domain\Core\Agents\Listeners\WatchForFirstAnswer;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An agent on the machine of a user says that its provider did not answer yet, whatever driver runs it there.
 */
#[TestSubject(WatchForFirstAnswer::class)]
final class WatchForFirstAnswerTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $agent;

    private string $runId;

    public function test_every_driver_on_a_machine_says_after_ten_silent_seconds_that_no_answer_came(): void
    {
        $registry = $this->app->make(DriverRegistry::class);

        foreach ($registry->machineKeys() as $key) {
            $driver = $registry->classOf($key);

            $this->beginTurnOn($driver);
            $this->travel(9)->seconds();
            $this->look();

            $this->assertTrue($this->wait()->isEmpty(), $key);

            $this->travel(1)->seconds();
            $this->look();

            $label = new ($driver::provider())()->mark()->label;

            $this->assertSame(AgentWaitReason::ProviderSilent, $this->wait()->get()->reason, $key);
            $this->assertStringContainsString($label, $this->wait()->get()->line, $key);
        }
    }

    public function test_the_wait_goes_with_the_first_tool(): void
    {
        $this->beginTurnOn(TerminalDriver::class);
        $this->passSilently();
        $this->hook('PreToolUse', ['tool_name' => 'Bash', 'tool_input' => ['command' => 'ls']], ToolType::Shell);

        $this->assertTrue($this->wait()->isEmpty());
    }

    public function test_the_wait_goes_with_the_end_of_a_turn_that_used_no_tool(): void
    {
        $this->beginTurnOn(TerminalDriver::class);
        $this->passSilently();
        $this->hook('Stop', ['last_assistant_message' => 'Hello.']);

        $this->assertTrue($this->wait()->isEmpty());
    }

    public function test_a_turn_that_did_something_or_is_over_says_nothing(): void
    {
        $this->beginTurnOn(TerminalDriver::class);
        $this->hook('PreToolUse', ['tool_name' => 'Bash', 'tool_input' => ['command' => 'ls']], ToolType::Shell);
        $this->passSilently();

        $this->assertTrue($this->wait()->isEmpty());

        $this->beginTurnOn(TerminalDriver::class);
        $this->hook('Stop', ['last_assistant_message' => 'Hello.']);
        $this->passSilently();

        $this->assertTrue($this->wait()->isEmpty());
    }

    public function test_a_turn_whose_stream_the_journal_reads_is_not_watched(): void
    {
        $this->beginTurnOn(AppServerDriver::class);

        Queue::assertNotPushed(LookForFirstAnswer::class);
    }

    /**
     * Begins a turn of a new agent on the driver, for a chat with its user.
     *
     * @param  class-string<Driver>  $driver
     */
    private function beginTurnOn(string $driver): void
    {
        Queue::fake();

        $provider = new ($driver::provider())();
        $model = $provider->models()->everyday()->key();
        $data = CreateAgentData::new(driver: $driver, model: $model, effort: 'low');

        $this->agent = $this->dispatch(new CreateAgentCommand($this->heldAccount($provider, $driver::key()), $data));

        $inboxId = $this->openInbox('Talk', [$this->actor(), $this->agent])->id;
        $token = DriverRun::hashOf($driver::key().$inboxId);

        $this->runId = $this->dispatch(new CreateDriverRunCommand(
            $this->agent->actorId(),
            $inboxId,
            $token,
            $driver,
            DriverRunType::Terminal,
        ))->id;

        $this->hook('UserPromptSubmit', ['prompt' => 'Say apple.']);
    }

    /**
     * Has the driver of the agent call the hook.
     *
     * @param  string  $event
     * @param  array<string, mixed>  $payload
     * @param  ToolType  $type
     */
    private function hook(string $event, array $payload, ToolType $type = ToolType::Other): void
    {
        $toolName = Option::fromArraysValue($payload, 'tool_name');
        $call = new HookCall($event, $payload, $type, toolName: $toolName);

        $this->asActor($this->agent, fn (): mixed => $this->dispatch(new ReceiveHookCallCommand($this->runId, $call)));
    }

    /**
     * Lets the ten seconds of the provider pass and looks.
     */
    private function passSilently(): void
    {
        $this->travel(10)->seconds();
        $this->look();
    }

    /**
     * Runs the look that was put in line for the turn.
     */
    private function look(): void
    {
        foreach (Queue::pushed(LookForFirstAnswer::class) as $look) {
            $this->app->call($look->handle(...));
        }
    }

    /**
     * What the agent waits for now.
     *
     * @return Option<AgentWaitData>
     */
    private function wait(): Option
    {
        return AgentStart::query()
            ->forActor($this->agent)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->flatMap(static fn (AgentStart $start): Option => StartProgressData::waitAmong($start->steps->items()));
    }
}
