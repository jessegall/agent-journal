<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Overview\AssignedWorkSection;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AssignedWorkSection::class)]
final class AssignedWorkSectionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_a_child_that_has_not_reported_reads_which_message_is_its_brief_however_old(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [, $child, , $briefId] = $this->assignedFamily();

        $this->travel(2)->days();

        $lines = $this->app->make(AssignedWorkSection::class)->linesFor($child);

        $this->assertStringContainsString($briefId, implode("\n", $lines));
    }
}
