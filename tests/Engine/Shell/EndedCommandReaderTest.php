<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\EndedCommandReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(EndedCommandReader::class)]
final class EndedCommandReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_an_empty_inventory_reads_no_processes_or_calls(): void
    {
        $reader = $this->app->make(EndedCommandReader::class);
        $queries = $this->questionsOf(fn () => $this->assertSame([], $reader->endedAmong([])));

        $this->assertSame([], $queries);
    }
}
