<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Dto\OwnerGroup;
use App\Http\Enums\OwnerGroupRank;
use Domain\Chat\Support\ChatOwnerGroupSource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatOwnerGroupSource::class)]
final class ChatOwnerGroupSourceTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    public function test_an_agent_without_a_chat_stands_with_the_others_that_have_none(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Agents'));
        $group = $this->groupsOf($agent)[$agent->actorId];

        $this->assertSame(OwnerGroupRank::WithoutChat, $group->rank);
        $this->assertTrue($group->isNamedOnRecords($agent->actorId));
    }

    public function test_an_agent_and_its_children_stand_under_the_chat_with_the_user(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $grandchild = $this->childOf($child);
        $chat = $this->chatOf($user, 'Spring stock', $parent);

        $groups = $this->groupsOf($parent, $child, $grandchild);

        $this->assertSame([$chat->id], array_values(array_unique(array_column($groups, 'key'))));

        $group = $groups[$parent->actorId];

        $this->assertSame('Spring stock', $group->label);
        $this->assertSame($parent->name, $group->detail->get());
        $this->assertSame(OwnerGroupRank::Chat, $group->rank);
        $this->assertFalse($group->isNamedOnRecords($parent->actorId));
        $this->assertTrue($group->isNamedOnRecords($child->actorId));
    }

    public function test_the_agents_above_an_agent_come_with_one_question_however_many_levels(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $deepest = $this->childOf($this->childOf($child));

        $this->chatOf($user, 'Spring stock', $parent);

        $queries = $this->queriesOn('agents', fn (): mixed => $this->groupsOf($deepest));
        $byId = array_filter($queries, static fn (string $sql): bool => str_contains($sql, '"agents"."id" in'));

        $this->assertSame([], $byId);
    }

    public function test_an_agent_with_more_chats_stands_under_the_one_written_in_last(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Agents'));
        $first = $this->chatOf($user, 'Booking reminders', $agent);

        $this->chatOf($user, 'Spring rides', $agent);

        $this->travel(1)->minutes();
        $this->write($first->id, 'Go on here.');

        $this->assertSame($first->id, $this->groupsOf($agent)[$agent->actorId]->key);
    }

    public function test_two_main_agents_of_one_chat_share_its_group(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $older = $this->agentOn($accountId);
        $newer = $this->agentOn($accountId);

        $this->chatOf($user, 'Spring stock', $older, $newer);

        $groups = $this->groupsOf($newer, $older);

        $this->assertSame("{$older->name} +1", $groups[$newer->actorId]->detail->get());
        $this->assertSame($groups[$newer->actorId], $groups[$older->actorId]);
        $this->assertTrue($groups[$newer->actorId]->isNamedOnRecords($newer->actorId));
    }

    /**
     * The group of each actor, by the id of the actor.
     *
     * @param  Actor  ...$actors
     * @return array<string, OwnerGroup>
     */
    private function groupsOf(Actor ...$actors): array
    {
        $ids = array_map(static fn (Actor $actor): string => $actor->actorId(), $actors);

        return $this->app->make(ChatOwnerGroupSource::class)->groupsOf($ids);
    }

    /**
     * A chat of the user with the agents.
     */
    private function chatOf(Actor $user, string $label, Actor ...$agents): InboxContract
    {
        return $this->domain(InboxesApi::class)->createFor($user, $label, [$user, ...$agents]);
    }
}
