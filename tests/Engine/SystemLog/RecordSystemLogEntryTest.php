<?php

declare(strict_types=1);

namespace Tests\Engine\SystemLog;

use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use App\Engine\SystemLog\Events\SystemLogEntryRecorded;
use App\Engine\SystemLog\Events\SystemLogFailureRecorded;
use App\Engine\SystemLog\Models\SystemLogEntry;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordSystemLogEntryCommand::class)]
final class RecordSystemLogEntryTest extends EngineTestCase
{
    public function test_the_same_entry_logged_again_counts_up_and_keeps_its_newest_data(): void
    {
        $this->recordEvents();

        $this->record('refused', '{"try":1}');
        $this->record('refused', '{"try":2}');

        $entry = SystemLogEntry::query()->sole();

        $this->assertSame(2, $entry->times_logged);
        $this->assertSame('{"try":2}', $entry->data->get());
        $this->assertCount(2, $entry->logged_times);
        $this->assertRaised(SystemLogEntryRecorded::class);
    }

    public function test_messages_that_differ_in_ids_and_numbers_are_one_entry_with_the_newest_times_first(): void
    {
        $this->freezeSecond();

        $this->record('Container 3f2a9c1d77b0 of run 01maxrhhb4d8tw6jxh4fbyshz0 stopped after 12 seconds');

        $first = now()->toIso8601String();

        $this->travel(1)->minutes();

        $this->record('Container 9b07e4a2c5f1 of run 01maxrhhb26r8ghyqgjryyxt5a stopped after 3 seconds');

        $entry = SystemLogEntry::query()->sole();

        $this->assertSame([now()->toIso8601String(), $first], $entry->logged_times);
    }

    public function test_only_the_newest_times_of_an_entry_are_kept(): void
    {
        foreach (range(0, SystemLogEntry::KEPT_TIME_LIMIT) as $ignored) {
            $this->record('refused');
        }

        $entry = SystemLogEntry::query()->sole();

        $this->assertSame(SystemLogEntry::KEPT_TIME_LIMIT + 1, $entry->times_logged);
        $this->assertCount(SystemLogEntry::KEPT_TIME_LIMIT, $entry->logged_times);
    }

    /**
     * Writes a warning down.
     */
    public function test_faults_of_one_place_are_one_entry_only_when_they_say_the_same(): void
    {
        $fault = LoggedExceptionData::fromThrowable(new RuntimeException('The query failed.'));

        $this->record('Key (id)=(01maxrhhb4d8tw6jxh4fbyshz0) exists in "messages", try 1', exception: $fault);
        $this->record('Key (id)=(01maxrhhb26r8ghyqgjryyxt5a) exists in "messages", try 2', exception: $fault);
        $this->record('Key (id)=(01maxrhhb26r8ghyqgjryyxt5a) exists in "actor_frames", try 1', exception: $fault);

        $this->assertSame([1, 2], SystemLogEntry::query()->orderBy('times_logged')->pluck('times_logged')->all());
    }

    #[TestWith([LogSeverity::Error, null, true])]
    #[TestWith([LogSeverity::Notice, null, false])]
    #[TestWith([LogSeverity::Warning, '{"seconds":3}', false])]
    #[TestWith([LogSeverity::Warning, '{"couldNotWork":true}', true])]
    public function test_an_error_and_a_warning_that_says_something_could_not_work_are_told_as_failures(
        LogSeverity $severity,
        string|null $data,
        bool $isFailure,
    ): void {
        $this->recordEvents();

        $this->dispatch(new RecordSystemLogEntryCommand(RecordSystemLogEntryData::new($severity, 'It did.', data: $data)));

        if ($isFailure) {
            $this->assertRaised(SystemLogFailureRecorded::class);
        } else {
            $this->assertNotRaised(SystemLogFailureRecorded::class);
        }
    }

    private function record(
        string $message,
        string|null $data = null,
        LoggedExceptionData|null $exception = null,
    ): void {
        $data = RecordSystemLogEntryData::new(LogSeverity::Warning, $message, data: $data, exception: $exception);

        $this->dispatch(new RecordSystemLogEntryCommand($data));
    }
}
