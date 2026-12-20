<?php

declare(strict_types=1);

namespace Tests\Engine\SystemLog;

use App\Engine\SystemLog\Commands\RecordSystemLogEntry\RecordSystemLogEntryCommand;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use App\Engine\SystemLog\Enums\LogSeverity;
use App\Engine\SystemLog\Events\SystemLogEntryRecorded;
use App\Engine\SystemLog\Models\SystemLogEntry;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

#[CommandTest(RecordSystemLogEntryCommand::class)]
final class RecordSystemLogEntryTest extends EngineTestCase
{
    /**
     * How many entries the tests keep.
     */
    private const int ENTRIES_LIMIT = 2;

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

    public function test_only_the_newest_entries_are_kept(): void
    {
        config(['journal.system_log.entries_limit' => self::ENTRIES_LIMIT]);

        foreach (['first', 'second', 'third'] as $message) {
            $this->record($message);

            $this->travel(1)->seconds();
        }

        $this->assertSame(['third', 'second'], SystemLogEntry::query()->newestFirst()->pluck('message')->all());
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
