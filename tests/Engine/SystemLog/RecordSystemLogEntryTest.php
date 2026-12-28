<?php

declare(strict_types=1);

namespace Tests\Engine\SystemLog;

use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\LoggedExceptionData;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use App\Engine\SystemLog\Events\SystemLogEntryRecorded;
use App\Engine\SystemLog\Models\SystemLogEntry;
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
        $this->assertRaised(SystemLogEntryRecorded::class);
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

    private function record(
        string $message,
        string|null $data = null,
        LoggedExceptionData|null $exception = null,
    ): void {
        $data = RecordSystemLogEntryData::new(LogSeverity::Warning, $message, data: $data, exception: $exception);

        $this->dispatch(new RecordSystemLogEntryCommand($data));
    }
}
