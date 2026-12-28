<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\ClosedWorkActorIds;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ClosedWorkActorIds::class)]
final class ClosedWorkActorIdsTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_work_is_over_once_its_inbox_closed_one_of_the_two_left_it_or_its_brief_is_gone(): void
    {
        $this->actor();

        [, $open] = $this->assignedFamily();
        [, $archived, $archivedId] = $this->assignedFamily();
        [$parent, $left, $leftId] = $this->assignedFamily();
        [$writer, $withoutBrief, $inboxId, $messageId] = $this->assignedFamily();

        $this->dispatch(new ArchiveInboxCommand($archivedId));
        $this->asActor($parent, fn () => $this->dispatch(new RemoveInboxMemberCommand($leftId, $left->actorId)));
        $this->asActor($writer, fn () => $this->dispatch(new DeleteMessageCommand($inboxId, $messageId)));

        $closedIds = [$archived->actorId, $left->actorId, $withoutBrief->actorId];

        $this->assertEqualsCanonicalizing(
            $closedIds,
            $this->closedAmong($open->actorId, $parent->actorId, ...$closedIds),
        );
    }

    public function test_it_asks_as_often_for_one_agent_as_for_three(): void
    {
        $this->actor();

        $actorIds = array_map(fn (): string => $this->assignedFamily()[1]->actorId, range(1, 3));

        $queriesFor = function (string ...$asked): int {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->closedAmong(...$asked);

            return count(DB::getQueryLog());
        };

        $this->assertSame($queriesFor($actorIds[0]), $queriesFor(...$actorIds));
    }

    /**
     * Those of the agents whose work is over.
     *
     * @return list<string>
     */
    private function closedAmong(string ...$actorIds): array
    {
        $filters = AgentFilters::forActors(array_values($actorIds));

        return $this->domain(AgentsApi::class)->findMany($filters, $this->app->make(ClosedWorkActorIds::class));
    }
}
