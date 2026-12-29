<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use Domain\Core\Agents\Support\JournalDeveloperReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalDeveloperReader::class)]
final class JournalDeveloperReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_no_active_runs_means_no_chats_or_agents_are_read(): void
    {
        $reader = $this->app->make(JournalDeveloperReader::class);
        $tables = $this->tablesAskedBy(fn () => $this->assertTrue($reader->atWork()->isEmpty()));

        $this->assertNotContains('inboxes', $tables);
        $this->assertNotContains('inbox_members', $tables);
        $this->assertNotContains('agents', $tables);
    }
}
