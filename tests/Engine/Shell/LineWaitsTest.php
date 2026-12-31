<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Machine\Dto\ReportedMemory;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Commands\CreateBackgroundProcess\CreateBackgroundProcessCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Data\CreateBackgroundProcessData;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Dto\LinePlace;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\ProcessType;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Jobs\TryProcessLineAgain;
use App\Engine\Shell\LineWaits;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use App\Engine\Shell\Resources\ProcessResource;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\Drivers\AgentContainerTestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\WritesMachineFiles;

#[TestSubject(LineWaits::class)]
final class LineWaitsTest extends AgentContainerTestCase
{
    use CountsDatabaseQueries;
    use WritesMachineFiles;

    public function test_the_next_long_command_waits_for_memory_says_why_and_starts_once_there_is_room(): void
    {
        $log = Mockery::spy(LoggerInterface::class);
        $this->app->instance(LoggerInterface::class, $log);

        $this->threeSlotsAtOnce();
        $this->writeMachine(14, 1.0);

        $first = $this->startTest();
        $start = RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, now()->getTimestamp());
        $this->dispatch(new RecordShellSegmentSignalCommand($first->id, $start));
        $this->travel(2)->minutes();

        $second = $this->startTest();
        $third = $this->startTest();

        $this->assertSame(ProcessStatus::Running, $this->statusOf($first));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($second));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($third));

        $receipt = $this->domain(ProcessReader::class)->progressOf($second)->receiptAt(now());
        $position = ['place' => '1st'];
        $amounts = ['free' => '1.0', 'needed' => '1.5'];

        $this->assertSame(__('core.engine.shell.process_observation.queued', $position), $receipt['statusLabel']);
        $this->assertSame(__('core.engine.shell.memory_wait.containers', $amounts), $receipt['waitReason']);
        $place = LinePlace::of(Process::query()->findOrFail($second->id));

        $this->assertTrue($this->app->make(LineWaits::class)->isShortOfMemory($place));
        Queue::assertPushed(TryProcessLineAgain::class, 1);

        $words = __('core.engine.shell.line_wait.memory_amounts', $amounts);
        $behind = __('core.engine.shell.process_observation.queued', ['place' => '2nd'])
            .' · '.lcfirst(__('core.engine.shell.line_wait.memory'));

        $this->assertSame($words, $this->rowLabelOf($second));
        $this->assertSame($behind, $this->rowLabelOf($third));

        $this->travel(30)->seconds();
        $this->writeMachine(14, 2.0);
        // A job of the queue begins with services of its own.
        $this->forgetSharedServices();
        $this->app->call([new TryProcessLineAgain(), 'handle']);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($second));
        // What the second will still take leaves no room for the third.
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($third));

        $receipt = $this->domain(ProcessReader::class)->progressOf($third)->receiptAt(now());
        $amounts = ['free' => '2.0', 'needed' => '1.5', 'starting' => '1.5'];

        $this->assertSame(__('core.engine.shell.memory_wait.containers_starting', $amounts), $receipt['waitReason']);

        $log->shouldHaveReceived('info')->withArgs(
            static fn (string $message, array $context): bool => ($context['seconds'] ?? null) === 30
                && $context['process'] === $second->number->get(),
        )->once();
    }

    public function test_a_machine_short_of_memory_runs_one_long_command_at_a_time_and_still_a_short_one(): void
    {
        $this->threeSlotsAtOnce();
        $first = $this->startTest();
        $actorId = Process::query()->findOrFail($first->id)->machineActorId();

        $this->notifyMemory($actorId, isShort: true);

        $second = $this->startTest();
        $short = $this->startTest(isShort: true);

        $this->assertSame(ProcessStatus::Queued, $this->statusOf($second));
        $this->assertSame(ProcessStatus::Running, $this->statusOf($short));

        $details = $this->detailsOf($second->id);
        $this->assertSame(__('core.engine.shell.memory_wait.computer'), $details['waitReason']);

        // With the first gone it is the only long one, so it starts whatever the machine has.
        $this->recordEnd($first, 0);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($second));
    }

    public function test_a_second_short_command_waits_for_memory_too_and_says_so_apart_from_the_long_ones(): void
    {
        $this->threeSlotsAtOnce();
        $long = $this->startTest();
        $actorId = Process::query()->findOrFail($long->id)->machineActorId();

        $first = $this->startTest(isShort: true);

        $this->notifyMemory($actorId, isShort: true);

        $second = $this->startTest(isShort: true);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($first));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($second));

        $details = $this->detailsOf($second->id);
        $this->assertSame(__('core.engine.shell.memory_wait.computer'), $details['waitReason']);

        $this->recordEnd($first, 0);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($second));
    }

    public function test_a_report_that_is_two_minutes_old_holds_nothing_up(): void
    {
        $this->threeSlotsAtOnce();
        $first = $this->startTest();
        $actorId = Process::query()->findOrFail($first->id)->machineActorId();

        $this->notifyMemory($actorId, isShort: true);
        $this->travel(3)->minutes();

        $this->assertSame(ProcessStatus::Running, $this->statusOf($this->startTest()));
    }

    public function test_with_the_wait_turned_off_waiting_commands_start_at_once_however_little_memory_is_free(): void
    {
        $this->threeSlotsAtOnce();
        $this->writeMachine(14, 1.0);

        $first = $this->startTest();
        $second = $this->startTest();

        $this->assertSame(ProcessStatus::Queued, $this->statusOf($second));

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::WAITS_FOR_MEMORY, false));

        $this->assertNotSame(ProcessStatus::Queued, $this->statusOf($first));
        $this->assertNotSame(ProcessStatus::Queued, $this->statusOf($second));
    }

    public function test_while_the_processor_is_full_one_long_command_runs_and_a_short_one_still_starts(): void
    {
        $this->threeSlotsAtOnce();
        $this->measureProcessor(99);

        $first = $this->startTest();

        $this->assertSame(ProcessStatus::Running, $this->statusOf($first));

        $asked = $this->queriesOn('health_alerts', function () use (&$second): void {
            $second = $this->startTest();
        });
        $third = $this->startTest();
        $short = $this->startTest(isShort: true);

        $this->assertCount(1, $asked);
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($second));
        $this->assertSame(ProcessStatus::Queued, $this->statusOf($third));
        $this->assertSame(ProcessStatus::Running, $this->statusOf($short));

        $details = $this->detailsOf($second->id);
        $this->assertSame(__('core.engine.shell.memory_wait.processor'), $details['waitReason']);

        $this->measureProcessor(10);
        $this->forgetSharedServices();
        $this->app->call([new TryProcessLineAgain(), 'handle']);

        $this->assertSame(ProcessStatus::Running, $this->statusOf($second));
        $this->assertSame(ProcessStatus::Running, $this->statusOf($third));
    }

    public function test_with_the_wait_for_the_processor_turned_off_a_full_one_holds_nothing_up(): void
    {
        $this->threeSlotsAtOnce();
        $this->measureProcessor(99);
        $this->startTest();
        $second = $this->startTest();

        $this->assertSame(ProcessStatus::Queued, $this->statusOf($second));

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::WAITS_FOR_PROCESSOR, false));

        $this->assertNotSame(ProcessStatus::Queued, $this->statusOf($second));
    }

    private function measureProcessor(float $percent): void
    {
        $this->dispatch(new RecordHealthCommand([new HealthReading(HealthMeasure::Processor, $percent, 90)]));
    }

    private function threeSlotsAtOnce(): void
    {
        // The queue of the tests has no later: it would try the line again in the middle of the command that filled it.
        Queue::fake([TryProcessLineAgain::class]);

        $this->workingAgent();
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 3));
    }

    private function notifyMemory(string $actorId, bool $isShort): void
    {
        $memory = new ReportedMemory(24 * MachineShares::GIGABYTE, $isShort);

        $this->app->make(ReportedMemoryCache::class)->record($actorId, $memory);
    }

    private function startTest(bool $isShort = false): ProcessResource
    {
        $data = CreateBackgroundProcessData::new('tests', 'npm test', ProcessType::Test, isShort: $isShort);

        return $this->dispatch(new CreateBackgroundProcessCommand($data));
    }

    /**
     * What processes_read says of the process, with its last line.
     *
     * @return array<string, mixed>
     */
    private function detailsOf(string $processId): array
    {
        $process = Process::query()->withOutputEnd()->whereKey($processId)->firstOrFail();

        return $this->domain(ProcessReader::class)->observationOf($process, 1)->detailsAt(now());
    }

    private function rowLabelOf(ProcessResource $process): string
    {
        return $this->domain(ProcessReader::class)->progressOf($process)->rowLabel();
    }

    private function statusOf(ProcessResource $process): ProcessStatus
    {
        return Process::query()->findOrFail($process->id)->status;
    }
}
