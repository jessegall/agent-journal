<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude;
use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Enums\CompactionEnd;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Enums\RunCompaction;
use App\Engine\Sessions\Events\RunCompactionBesideWork;
use App\Engine\Sessions\Events\RunCompactionEnded;
use App\Engine\Sessions\Events\RunCompactionStarted;
use App\Engine\Sessions\Models\DriverRun;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RunCompaction::class)]
final class RunCompactionTest extends EngineTestCase
{
    #[TestWith(['claude'])]
    #[TestWith(['codex'])]
    public function test_the_recorded_hook_of_a_driver_starts_a_compaction_of_its_run(string $provider): void
    {
        $runId = $this->startRun();
        $recording = json_decode(
            (string) file_get_contents(base_path("tests/Recordings/Hooks/{$provider}-hooks.json")),
            true,
        );
        $protocol = $provider === 'claude' ? new Claude\HookProtocol() : new Codex\HookProtocol();
        $call = $protocol->callOf($recording['payloads']['pre-compaction'], None::create());

        $this->recordEvents();
        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $this->assertSame(RunCompaction::StandsStill, $this->compactionOf($runId));
        $this->assertRaisedTimes(RunCompactionStarted::class, 1);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[TestWith(['PostCompact', [], CompactionEnd::Finished])]
    #[TestWith(['SessionStart', ['source' => 'compact'], CompactionEnd::Finished])]
    #[TestWith(['UserPromptSubmit', [], CompactionEnd::Stopped])]
    #[TestWith(['Stop', [], CompactionEnd::Stopped])]
    #[TestWith(['SessionEnd', [], CompactionEnd::Died])]
    public function test_a_call_that_shows_the_compaction_is_over_ends_it_once(
        string $event,
        array $payload,
        CompactionEnd $end,
    ): void {
        $runId = $this->startRun();
        $this->record($runId, 'PreCompact');

        $this->recordEvents();
        $this->record($runId, $event, $payload);
        $this->record($runId, 'PostCompact');

        $this->assertSame(RunCompaction::NotCompacting, $this->compactionOf($runId));
        $this->assertRaisedTimes(RunCompactionEnded::class, 1);
        $this->assertRaised(RunCompactionEnded::class, static fn (RunCompactionEnded $ended): bool => $ended->end === $end);
    }

    public function test_an_agent_that_uses_a_tool_meanwhile_does_not_stand_still(): void
    {
        $runId = $this->startRun();
        $this->record($runId, 'PreCompact');

        $this->recordEvents();
        $this->record($runId, 'PreToolUse');
        $this->record($runId, 'PreToolUse');

        $this->assertSame(RunCompaction::BesideWork, $this->compactionOf($runId));
        $this->assertRaisedTimes(RunCompactionBesideWork::class, 1);
    }

    #[TestWith([true, CompactionEnd::Stopped])]
    #[TestWith([false, CompactionEnd::Died])]
    public function test_a_stopped_or_ended_run_compacts_no_longer(bool $isStopped, CompactionEnd $end): void
    {
        $runId = $this->startRun();
        $this->record($runId, 'PreCompact');

        $this->recordEvents();
        $this->dispatch($isStopped ? new StopDriverRunCommand($runId) : new EndDriverRunCommand($runId, hasFailed: true));

        $this->assertSame(RunCompaction::NotCompacting, $this->compactionOf($runId));
        $this->assertRaised(RunCompactionEnded::class, static fn (RunCompactionEnded $ended): bool => $ended->end === $end);
    }

    /**
     * Opens a run of Claude Code in a terminal.
     */
    private function startRun(): string
    {
        $command = new CreateDriverRunCommand(
            $this->actor()->actorId(),
            'chat',
            DriverRun::hashOf('token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
        );

        return $this->dispatch($command)->id;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function record(string $runId, string $event, array $payload = []): void
    {
        $call = new HookCall($event, $payload, ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));
    }

    /**
     * Where a compaction of the run stands.
     */
    private function compactionOf(string $runId): RunCompaction
    {
        return $this->domain(DriverRunStore::class)
            ->findFirst(DriverRunFilters::all()->only($runId))
            ->map(static fn (DriverRunContract $run): RunCompaction => $run->compaction)
            ->get();
    }
}
