<?php

declare(strict_types=1);

namespace Tests\Engine\SystemLog;

use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use App\Engine\SystemLog\Events\SystemLogEntryRecorded;
use App\Engine\SystemLog\Models\SystemLogEntry;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordSystemLogEntryCommand::class)]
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
    private function record(string $message, string|null $data = null): void
    {
        $data = RecordSystemLogEntryData::new(LogSeverity::Warning, $message, data: $data);

        $this->dispatch(new RecordSystemLogEntryCommand($data));
    }
}
