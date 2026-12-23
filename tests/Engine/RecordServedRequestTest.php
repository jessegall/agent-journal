<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\RequestLog\Commands\RecordServedRequest\RecordServedRequestCommand;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RecordServedRequestCommand::class)]
final class RecordServedRequestTest extends EngineTestCase
{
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

    /**
     * The command of a GET that answered 200 in 12 milliseconds.
     */
    private function commandFor(string $path): RecordServedRequestCommand
    {
        $data = RecordServedRequestData::new('GET', $path, 200, 12);

        return new RecordServedRequestCommand($data);
    }
}
