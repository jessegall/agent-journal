<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\UnreadReportState;
use Domain\Core\Agents\Tests\Fixtures\ReportDue;
use Domain\Core\Agents\Tests\Fixtures\ReportRead;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UnreadReportState::class)]
final class UnreadReportStateTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_duty_stays_until_every_line_was_given_in_any_order(): void
    {
        Queue::fake([ReplyToMessage::class]);

        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $due = new ReportDue($briefId, $inboxId, $child->actorId(), [$parent->actorId()]);

        $this->journal->dispatched([$due, new ReportRead($parent->actorId(), 4, 6)], function () use ($parent): void {
            $this->assertSame(1, $this->dutyCountOf($parent));
        });

        $this->journal->dispatched([new ReportRead($parent->actorId(), 1, 5)], function () use ($parent): void {
            $this->assertSame(1, $this->dutyCountOf($parent));
        });

        $this->journal->dispatched([new ReportRead($parent->actorId(), 7, 10)], function () use ($parent): void {
            $this->assertSame(0, $this->dutyCountOf($parent));
        });
    }

    /**
     * How many messages the agent owes something about.
     */
    private function dutyCountOf(Actor $agent): int
    {
        return count($this->domain(RequiredGoals::class)->of($agent->actorId()));
    }
}
