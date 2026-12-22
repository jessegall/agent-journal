<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Models\RequestLogEntry;
use Illuminate\Support\Lottery;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordServedRequestCommand::class)]
final class RecordServedRequestTest extends EngineTestCase
{
    /**
     * The entries limit.
     */
    private const int ENTRIES_LIMIT = 3;

    public function test_it_creates_the_entry_of_the_request(): void
    {
        $this->dispatch($this->commandFor('/tasks'));

        $this->assertDatabaseHas('request_log_entries', [
            'method' => 'GET',
            'path' => '/tasks',
            'status' => 200,
            'duration_ms' => 12,
        ]);
    }

    public function test_a_trim_keeps_only_the_newest_entries(): void
    {
        config(['journal.request_log.entries_limit' => self::ENTRIES_LIMIT]);
        Lottery::alwaysWin();
        $this->beforeApplicationDestroyed(static fn () => Lottery::determineResultNormally());

        foreach (['/one', '/two', '/three', '/four', '/five'] as $path) {
            $this->dispatch($this->commandFor($path));
        }

        $paths = RequestLogEntry::query()->newestFirst()->pluck('path')->all();

        $this->assertSame(self::ENTRIES_LIMIT, RequestLogEntry::query()->count());
        $this->assertSame(['/five', '/four', '/three'], $paths);
    }

    public function test_the_log_is_trimmed_only_now_and_then_so_most_entries_write_one_row(): void
    {
        config(['journal.request_log.entries_limit' => self::ENTRIES_LIMIT]);
        Lottery::alwaysLose();
        $this->beforeApplicationDestroyed(static fn () => Lottery::determineResultNormally());

        foreach (['/one', '/two', '/three', '/four', '/five'] as $path) {
            $this->dispatch($this->commandFor($path));
        }

        $this->assertSame(5, RequestLogEntry::query()->count());
    }

    /**
     * The command of a GET that answered 200 in 12 milliseconds.
     */
    private function commandFor(string $path): RecordServedRequestCommand
    {
        $data = RecordServedRequestData::new('GET', $path, 200, 12);

        return new RecordServedRequestCommand($data);
    }
}
