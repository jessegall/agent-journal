<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\OldActivityCleaner;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Models\Process;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(OldActivityCleaner::class)]
final class OldActivityCleanerTest extends EngineTestCase
{
    public function test_old_steps_and_commands_go_and_those_of_a_run_that_goes_on_or_is_newer_stay(): void
    {
        $this->actor();

        $ended = $this->runWithCommand('ended');
        $goingOn = $this->runWithCommand('going-on');

        $this->dispatch(new EndDriverRunCommand($ended));
        $this->travel(31)->days();

        $newer = $this->runWithCommand('newer');

        $this->dispatch(new EndDriverRunCommand($newer));

        $this->app->make(OldActivityCleaner::class)();

        $kept = DB::table('driver_run_hook_calls')->pluck('driver_run_id')->all();

        $this->assertEqualsCanonicalizing([$goingOn, $newer], $kept);
        $this->assertEqualsCanonicalizing([$goingOn, $newer], Process::query()->pluck('run_id')->all());
        $this->assertSame(3, DriverRun::query()->count());
    }

    public function test_steps_of_ended_runs_beyond_the_newest_kept_go_and_those_of_a_run_that_goes_on_stay(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(OldActivityCleaner::KEPT_HOOK_CALLS, 1));

        $older = $this->runWithCommand('older');
        $goingOn = $this->runWithCommand('going-on');
        $newest = $this->runWithCommand('newest');

        $this->dispatch(new EndDriverRunCommand($older));
        $this->dispatch(new EndDriverRunCommand($newest));

        $this->app->make(OldActivityCleaner::class)();

        $kept = DB::table('driver_run_hook_calls')->pluck('driver_run_id')->all();

        $this->assertEqualsCanonicalizing([$goingOn, $newest], $kept);
    }

    /**
     * A run in which the agent ran one command.
     */
    private function runWithCommand(string $token): string
    {
        $runId = $this->dispatch(new CreateDriverRunCommand(
            $this->current()->actor()->actorId(),
            'chat',
            DriverRun::hashOf($token),
            StreamJsonDriver::class,
            DriverRunType::Turn,
            workingFolder: None::create(),
        ))->id;

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested("call-{$token}", "echo {$token}")),
        );

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        return $runId;
    }
}
