<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\CutOffDriverRun\CutOffDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\OpenObservedRun\OpenObservedRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunCutOff;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Str;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CutOffDriverRunCommand::class)]
final class CutOffDriverRunTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_run_cut_off_in_its_turn_ends_once_and_has_its_agent_go_on(): void
    {
        $run = $this->newRun($this->actor()->actorId());

        $this->recordEvents();

        $this->cutOff($run);
        $this->cutOff($run);

        $this->assertTrue($run->is_ended);
        $this->assertTrue($run->is_to_go_on);
        $this->assertSame(1, $run->times_cut_off);
        $this->assertRaisedTimes(DriverRunEnded::class, 1);
        $this->assertRaisedTimes(DriverRunCutOff::class, 1);
    }

    public function test_a_run_somebody_stopped_just_ends(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $run = $this->newRun($this->actor()->actorId());

        $this->dispatch(new StopDriverRunCommand($run->id));
        $this->cutOff($run);

        $this->assertTrue($run->is_ended);
        $this->assertFalse($run->is_to_go_on);
    }

    public function test_a_run_whose_driver_ended_its_turn_already_just_ends(): void
    {
        $run = $this->newRun($this->actor()->actorId());

        $this->record($run, HookType::PromptSubmitted);
        $this->record($run, HookType::StopRequested);
        $this->cutOff($run);

        $this->assertTrue($run->is_ended);
        $this->assertFalse($run->is_to_go_on);
    }

    public function test_the_third_cut_off_in_a_row_has_the_agent_wait(): void
    {
        $actorId = $this->actor()->actorId();

        $goesOn = array_map(fn (): bool => $this->cutOff($this->newRun($actorId))->is_to_go_on, range(1, 3));

        $this->assertSame([true, true, false], $goesOn);
    }

    public function test_a_turn_that_ended_well_in_between_starts_the_count_anew(): void
    {
        $actorId = $this->actor()->actorId();

        $this->cutOff($this->newRun($actorId));
        $this->cutOff($this->newRun($actorId));
        $this->dispatch(new EndDriverRunCommand($this->newRun($actorId)->id));

        $this->assertSame(1, $this->cutOff($this->newRun($actorId))->times_cut_off);
    }

    public function test_the_conversation_of_a_first_turn_is_kept_for_the_next(): void
    {
        $run = $this->newRun($this->actor()->actorId());

        $this->record($run, HookType::SessionStarted, ['session_id' => 'conversation']);
        $this->cutOff($run);

        $this->assertSame('conversation', AgentSession::query()->sole()->provider_session_id);
    }

    public function test_the_subagents_the_driver_started_itself_end_with_the_run_and_never_go_on_alone(): void
    {
        $this->actor();

        $host = $this->host();
        $hostRunId = $this->runOf($host->actorId, 'claude', type: DriverRunType::Turn);
        $child = $this->startedChildOf($host, $hostRunId);
        $command = new OpenObservedRunCommand($child->actorId, $hostRunId, '01JAAAAAAAAAAAAAAAAAAAAAAA', 'key');
        $childRun = DriverRun::query()->findOrFail($this->dispatch($command)->id);

        $this->assertTrue($this->cutOff(DriverRun::query()->findOrFail($hostRunId))->is_to_go_on);
        $this->assertTrue($childRun->refresh()->is_ended);
        $this->assertFalse($childRun->is_to_go_on);
    }

    /**
     * A new turn of the actor in one chat.
     */
    private function newRun(string $actorId): DriverRun
    {
        $this->travel(1)->seconds();

        $command = new CreateDriverRunCommand(
            $actorId,
            'chat',
            DriverRun::hashOf(Str::random()),
            StreamJsonDriver::class,
            workingFolder: None::create(),
        );

        return DriverRun::query()->findOrFail($this->dispatch($command)->id);
    }

    /**
     * Cuts the run off and gives it as it is after.
     */
    private function cutOff(DriverRun $run): DriverRun
    {
        $this->dispatch(new CutOffDriverRunCommand($run->actor_id, $run->id));

        return $run->refresh();
    }

    /**
     * Records a hook call of the run's driver.
     *
     * @param  DriverRun  $run
     * @param  HookType  $type
     * @param  array<string, mixed>  $payload
     */
    private function record(DriverRun $run, HookType $type, array $payload = []): void
    {
        $call = new HookCall(
            $type->value,
            $payload,
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));
    }
}
