<?php

declare(strict_types=1);

namespace Tests\Commands\Hosts;

use App\Bus\Exceptions\CommandNotRegistered;
use App\Exceptions\HostProtocolRefused;
use App\Exceptions\WorkerReplaced;
use App\Hosts\Commands\TakeHostProcessSnapshot\TakeHostProcessSnapshotCommand;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\HostProcessReportType;
use App\Values\HostInstructionSource;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\Hosts\TestHostProcess;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A snapshot instruction asks for one frame now; a replaced worker and an ended process are refused.
 */
#[TestsCommand(TakeHostProcessSnapshotCommand::class)]
final class TakeHostProcessSnapshotTest extends TestCase
{
    use RefreshHookDatabase;

    private const string NOW = '2026-11-26 10:00:00';

    private const array PAYLOAD = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal
            ->useServerClockAt(CarbonImmutable::parse(self::NOW))
            ->enrollHost('Mac', [base_path()])
            ->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('shell'));
    }

    public function test_it_instructs_the_host_with_its_payload_and_expiry(): void
    {
        $id = $this->journal->asSystem($this->command(HostInstructionSource::fromJournal()));
        $instruction = $this->journal->hostInstructionsOf('shell')[1];

        $this->journal->assertResult(
            [$id, HostInstructionType::Snapshot, self::PAYLOAD, CarbonImmutable::parse(self::NOW)->addSeconds(30)->toIso8601String()],
            [$instruction->id, $instruction->type, $this->journal->payloadOf($instruction), $instruction->expires_at->toIso8601String()],
        );
    }

    public function test_a_replaced_worker_is_refused_and_a_repeated_step_makes_no_second_instruction(): void
    {
        $replaced = HostInstructionSource::forStep('request-1', 'step', 0, 1);
        $current = HostInstructionSource::forStep('request-1', 'step', 0, 0);

        $this->journal->assertRefused(
            WorkerReplaced::class,
            fn () => $this->journal->asSystem($this->command($replaced)),
        );
        $first = $this->journal->asSystem($this->command($current));
        $again = $this->journal->asSystem($this->command($current));

        $instructions = $this->journal->hostInstructionsOf('shell');

        $this->journal->assertResult(
            [$first, 'request-1:step:0', 2],
            [$again, $instructions[1]->idempotency_key, count($instructions)],
        );
    }

    public function test_a_process_that_exited_takes_no_instruction(): void
    {
        $this->journal->hostProcess('shell', fn (TestHostProcess $shell) => $shell
            ->report(HostProcessReportType::Exited, 0));

        $this->journal->assertRefused(
            HostProtocolRefused::class,
            fn () => $this->journal->asSystem($this->command(HostInstructionSource::fromJournal())),
        );
    }

    public function test_a_driver_worker_can_run_it_and_a_web_request_can_not(): void
    {
        $this->journal->asSystem($this->command(HostInstructionSource::fromJournal()));

        $this->journal->assertRefused(
            CommandNotRegistered::class,
            fn () => $this->journal->run($this->command(HostInstructionSource::fromJournal())),
        );
    }

    private function command(HostInstructionSource $source): TakeHostProcessSnapshotCommand
    {
        return new TakeHostProcessSnapshotCommand($this->journal->hostProcessCalled('shell')->id, $source);
    }
}
