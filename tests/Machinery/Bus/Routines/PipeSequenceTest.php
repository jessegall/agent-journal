<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus\Routines;

use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use App\Bus\Routines\Flow;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\PipeSequence;
use App\Bus\Routines\PipeSignature;
use App\Bus\Routines\Routine;
use App\Bus\Routines\RoutineRegistry;
use App\Bus\Routines\RoutineRunner;
use App\Bus\Routines\RoutineType;
use App\Bus\Routines\RoutineTypeSet;
use App\Bus\Routines\RoutineUpdateDelivery;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\Bus\Routines\ForkBranch;
use Tests\Fixtures\Bus\Routines\RoutineFork;
use Tests\Fixtures\Bus\Routines\SlotFixture;
use Tests\Fixtures\Bus\Routines\SlotInterrupted;
use Tests\Fixtures\Bus\Routines\SlotNotice;
use Tests\Fixtures\Bus\Routines\SlotPipelineRoutine;
use Tests\Fixtures\Bus\Routines\SlotPlan;
use Tests\Fixtures\Bus\Routines\SlotPollingRoutine;
use Tests\Fixtures\Bus\Routines\SlotProgress;
use Tests\Fixtures\Bus\Routines\WaitForSlot;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(PipeSequence::class)]
final class PipeSequenceTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'workflows', 'workflow_history', 'routine_updates', 'routine_attempts', 'routine_command_receipts',
    ];

    /**
     * @return array<string, array{int}>
     */
    public static function lengths(): array
    {
        return ['one poll' => [1], 'three polls' => [3]];
    }

    #[DataProvider('lengths')]
    public function test_both_forms_extend_every_forked_wait_with_the_same_history(int $iterations): void
    {
        $this->app->singleton(SlotFixture::class);
        $clock = CarbonImmutable::parse('2026-01-01T10:00:00Z');
        $this->journal->travelTo($clock);
        $type = new RoutineType('poll-slot', 1);
        $run = RoutineRun::prepare($type, 'slot:A', ['slot' => 'A', 'iterations' => $iterations]);
        $this->driver(SlotPollingRoutine::class)->resume($run->id);
        $notice = SlotNotice::from(['slot' => 'A', 'isRelevant' => true]);
        $observe = new RoutineType('observe', 1);
        $this->app->make(RoutineUpdateDelivery::class)->accept($run, 'initial-observation', $observe, $notice);
        $fork = $this->fork();

        for ($position = 0; $position < $iterations; $position++) {
            $clock = $clock->addSecond();
            $this->journal->travelTo($clock);
            $prefix = $fork->capture();

            try {
                $fromGenerator = $this->replay(
                    $fork, ForkBranch::Generator, $run, SlotPollingRoutine::class, $prefix, $position,
                );
                $fromPipeline = $this->replay(
                    $fork, ForkBranch::Pipeline, $run, SlotPipelineRoutine::class, $prefix, $position,
                );
                $this->assertSame($fromGenerator, $fromPipeline);
            } finally {
                $fork->remove(ForkBranch::Generator);
                $fork->remove(ForkBranch::Pipeline);
            }

            $this->driver(SlotPollingRoutine::class)->resume($run->id);
        }

        $this->assertDatabaseHas('workflows', [
            'id' => $run->id,
            'status' => RoutineStatus::Completed->value,
            'result->value' => $iterations,
        ]);
    }

    public function test_both_forms_catch_expiry_between_start_and_wait_after_forking(): void
    {
        $this->app->singleton(SlotFixture::class);
        $now = CarbonImmutable::parse('2026-01-01T10:00:00Z');
        $this->journal->travelTo($now);
        $type = new RoutineType('poll-slot', 1);
        $deadline = $now->addSecond()->toIso8601String();
        $run = RoutineRun::prepare($type, 'slot:A', ['slot' => 'A', 'iterations' => 1, 'deadline' => $deadline]);
        $generator = $this->driver(SlotPollingRoutine::class);
        $this->app->make(SlotFixture::class)->interruptWait();
        $this->assertThrows(fn () => $generator->resume($run->id), SlotInterrupted::class);
        $this->journal->travelTo($now->addSecond());

        $this->compareForks($run, 0);
        $generator->resume($run->id);
        $this->assertDatabaseHas('workflow_history', ['stream' => 'main', 'position' => 1, 'failure_code' => 'timeout']);
        $this->assertDatabaseHas('workflows', ['id' => $run->id, 'result->value' => 0]);
    }

    public function test_both_forms_undo_a_fresh_acquisition_when_cleanup_fails_after_forking(): void
    {
        $this->app->singleton(SlotFixture::class);
        $now = CarbonImmutable::parse('2026-01-01T10:00:00Z');
        $this->journal->travelTo($now);
        $type = new RoutineType('poll-slot', 1);
        $run = RoutineRun::prepare($type, 'slot:A', ['slot' => 'A', 'iterations' => 1]);
        $generator = $this->driver(SlotPollingRoutine::class);
        $generator->resume($run->id);
        $this->journal->travelTo($now->addSecond());

        $this->compareForks($run, 0, true);
        $this->app->make(SlotFixture::class)->failCleanup();
        $generator->resume($run->id);
        $this->assertDatabaseHas('workflows', ['id' => $run->id, 'status' => 'failed']);
        $this->assertDatabaseHas('workflow_history', ['request_type' => 'read-slow-slot', 'inverse_status' => 'completed']);
    }

    private function compareForks(RoutineRun $run, int $position, bool $failsCleanup = false): void
    {
        $fork = $this->fork();
        $prefix = $fork->capture();

        try {
            $generator = $this->replay($fork, ForkBranch::Generator, $run, SlotPollingRoutine::class, $prefix, $position, $failsCleanup);
            $pipeline = $this->replay($fork, ForkBranch::Pipeline, $run, SlotPipelineRoutine::class, $prefix, $position, $failsCleanup);
            $this->assertSame($generator, $pipeline);
        } finally {
            $fork->remove(ForkBranch::Generator);
            $fork->remove(ForkBranch::Pipeline);
        }
    }

    public function test_a_pipeline_with_a_different_public_result_is_refused_before_execution(): void
    {
        $this->app->singleton(SlotFixture::class);
        $this->driver(SlotPipelineRoutine::class);
        $registry = $this->app->make(RoutineRegistry::class);

        $this->expectException(RoutineSignatureInvalid::class);
        $registry->routine('invalid-slot-result', 1, SlotPipelineRoutine::class, SlotPlan::class, 'string');
    }

    public function test_a_repeat_predicate_that_cannot_receive_the_body_output_is_refused(): void
    {
        $this->app->singleton(SlotFixture::class);
        $this->driver(SlotPipelineRoutine::class);
        $registry = $this->app->make(RoutineRegistry::class);
        $reflection = $this->app->make(ReflectorFactory::class);
        $signature = new PipeSignature($registry, $reflection);
        $loop = Flow::repeatWhile([WaitForSlot::class], static fn (int $number): bool => $number > 0);
        $input = RoutineTypeSet::from(SlotProgress::class);

        $this->expectException(RoutineSignatureInvalid::class);
        $signature->outputOf([$loop], $input);
    }

    private function fork(): RoutineFork
    {
        $database = $this->app->make(DatabaseManager::class)->connection();

        return new RoutineFork($database->getPdo());
    }

    /**
     * @param  class-string<Routine>  $routine
     */
    private function driver(string $routine): RoutineRunner
    {
        $this->app->forgetInstance(RoutineRegistry::class);
        $registry = $this->app->make(RoutineRegistry::class);
        $this->app->make(SlotFixture::class)->registerTrace($registry, $routine);

        return $this->app->make(RoutineRunner::class);
    }

    /**
     * @param  class-string<Routine>  $routine
     * @param  array<string, list<array<string, mixed>>>  $prefix
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function replay(
        RoutineFork $fork,
        ForkBranch $branch,
        RoutineRun $run,
        string $routine,
        array $prefix,
        int $position,
        bool $failsCleanup = false,
    ): array {
        $fork->copy($branch);
        $fork->enter($branch);

        try {
            $driver = $this->driver($routine);

            if ($position === 1) {
                $fixture = $this->app->make(SlotFixture::class);
                $fixture->interruptPoll();
                $this->assertThrows(fn () => $driver->resume($run->id), SlotInterrupted::class);
            }

            if ($failsCleanup) {
                $this->app->make(SlotFixture::class)->failCleanup();
            }

            $driver->resume($run->id);

            return $fork->comparison($prefix);
        } finally {
            $fork->leave();
        }
    }
}
