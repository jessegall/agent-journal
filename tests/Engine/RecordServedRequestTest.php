<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Models\RequestLogEntry;
use App\Engine\RequestLog\RequestLogReader;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;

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

    public function test_it_keeps_only_the_newest_entries(): void
    {
        config(['journal.request_log.entries_limit' => self::ENTRIES_LIMIT]);

        foreach ([
            '/one',
            '/two',
            '/three',
            '/four',
            '/five',
        ] as $path) {
            $this->dispatch($this->commandFor($path));
        }

        $paths = array_map(static fn ($entry): string => $entry->path, new RequestLogReader()->newest(10));

        $this->assertSame(self::ENTRIES_LIMIT, RequestLogEntry::query()->count());
        $this->assertSame(['/five', '/four', '/three'], $paths);
    }

    /**
     * The command of a GET that answered 200 in 12 milliseconds.
     */
    private function commandFor(string $path): RecordServedRequestCommand
    {
        $data = RecordServedRequestData::from([
            'method' => 'GET',
            'path' => $path,
            'status' => 200,
            'durationMs' => 12,
        ]);

        return new RecordServedRequestCommand($data);
    }
}
