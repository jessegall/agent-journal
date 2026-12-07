<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus\Routines;

use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Enums\EntryStatus;
use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Exceptions\RoutineRunMissing;
use App\Bus\Routines\Exceptions\RoutineSignatureInvalid;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\RoutineRegistry;
use App\Bus\Routines\RoutineRunner;
use App\Bus\Routines\RoutineType;
use Tests\Fixtures\Bus\Routines\InvalidRunRoutine;
use Tests\Fixtures\Bus\Routines\MissingRunRoutine;
use Tests\Fixtures\Bus\Routines\SlotFixture;
use Tests\Fixtures\Bus\Routines\SlotInput;
use Tests\Fixtures\Bus\Routines\SlotInterrupted;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

#[TestsMachinery(RoutineRunner::class)]
final class RoutineRunnerTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['workflows', 'workflow_history', 'routine_updates', 'routine_attempts', 'routine_command_receipts'];

    public function test_interrupted_check_slot_replays_false_before_recording_the_second_intent(): void
    {
        $this->app->singleton(SlotFixture::class);
        $fixture = $this->app->make(SlotFixture::class);
        $fixture->register($this->app->make(RoutineRegistry::class));
        $run = $fixture->ready();
        $runner = $this->app->make(RoutineRunner::class);

        $this->assertThrows(fn () => $runner->resume($run->id), SlotInterrupted::class);
        $this->assertDatabaseCount('workflow_history', 1);
        $this->assertDatabaseHas('workflows', [
            'id' => $run->id,
            'status' => RoutineStatus::Running->value,
            'result' => null,
        ]);

        $first = $fixture->checks[0];
        $this->assertSame(ActionDirection::Forward, $first->direction);
        $this->assertDatabaseHas('workflow_history', [
            'id' => $first->entryId,
            'workflow_id' => $run->id,
            'stream' => 'main',
            'position' => 0,
            'request_type' => 'slot-available',
            'request_version' => 1,
            'status' => EntryStatus::Completed->value,
            'outcome_tag' => OutcomeTag::Returned->value,
            'result->value' => false,
            'completion_sequence' => 1,
            'inverse_type' => null,
        ]);

        $this->app->make(RoutineRunner::class)->resume($run->id);
        $this->assertCount(1, $fixture->checks);
        $this->assertCount(1, $fixture->descriptions);
        $this->assertDatabaseCount('workflow_history', 2);
        $this->assertDatabaseHas('workflow_history', [
            'id' => $fixture->descriptions[0]->entryId,
            'workflow_id' => $run->id,
            'stream' => 'main',
            'position' => 1,
            'request_type' => 'describe-slot',
            'request_version' => 1,
            'input->slot' => 'A',
            'input->available' => false,
            'status' => EntryStatus::Completed->value,
            'outcome_tag' => OutcomeTag::Returned->value,
            'result->value' => 'occupied',
            'completion_sequence' => 2,
            'inverse_type' => null,
        ]);
        $this->assertDatabaseHas('workflows', [
            'id' => $run->id,
            'status' => RoutineStatus::Completed->value,
            'result->value' => 'occupied',
        ]);

        $this->app->make(RoutineRunner::class)->resume($run->id);
        $this->assertCount(1, $fixture->checks);
        $this->assertCount(1, $fixture->descriptions);
        $this->assertDatabaseCount('workflow_history', 2);
    }

    public function test_registration_refuses_a_routine_without_run(): void
    {
        $registry = $this->app->make(RoutineRegistry::class);

        $this->expectException(RoutineRunMissing::class);
        $registry->routine('missing', 1, MissingRunRoutine::class, SlotInput::class, 'string');
    }

    public function test_registration_refuses_an_invalid_native_run_signature(): void
    {
        $registry = $this->app->make(RoutineRegistry::class);

        $this->expectException(RoutineSignatureInvalid::class);
        $registry->routine('invalid', 1, InvalidRunRoutine::class, SlotInput::class, 'string');
    }

    public function test_invalid_stored_input_never_reaches_an_action_handler(): void
    {
        $this->app->singleton(SlotFixture::class);
        $fixture = $this->app->make(SlotFixture::class);
        $fixture->register($this->app->make(RoutineRegistry::class));
        $run = RoutineRun::prepare(new RoutineType('check-slot', 1), 'slot:B', ['slot' => 'B']);
        $runner = $this->app->make(RoutineRunner::class);

        $this->assertThrows(fn () => $runner->resume($run->id), RoutinePayloadInvalid::class);
        $this->assertSame([], $fixture->checks);
        $this->assertDatabaseCount('workflow_history', 0);
    }
}
