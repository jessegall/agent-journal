<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Domain\Core\Agents\Support\BusyAgentReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(BusyAgentReader::class)]
final class BusyAgentReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_busy_children_of_many_parents_are_read_together(): void
    {
        $this->actor();
        [$first, $firstChild, $firstInbox] = $this->assignedFamily();
        [$second, $secondChild, $secondInbox] = $this->assignedFamily();
        [$third, $thirdChild, $thirdInbox] = $this->assignedFamily();
        [$idle] = $this->assignedFamily();
        $this->openRun($firstChild, $firstInbox);
        $this->openRun($secondChild, $secondInbox);
        $this->openRun($thirdChild, $thirdInbox);
        $reader = $this->app->make(BusyAgentReader::class);

        $one = $this->questionsOf(fn () => $reader->parentsAmong([$first->id]));
        $this->forgetSharedServices();
        $reader = $this->app->make(BusyAgentReader::class);
        $ids = [$first->id, $second->id, $third->id];
        $candidates = [...$ids, $idle->id];
        $many = $this->questionsOf(fn () => $this->assertEqualsCanonicalizing($ids, $reader->parentsAmong($candidates)));

        $this->assertCount(count($one), $many);
    }
}
