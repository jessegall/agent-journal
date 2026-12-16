<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Listeners\ClearAgentActivity;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;

#[ListenerTest(ClearAgentActivity::class)]
final class ClearAgentActivityTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_a_new_turn_clears_what_the_agent_ran_and_leaves_another_agent_s_activity(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();
        $other = $this->newActor();

        $members = [
            $owner,
            $agent,
            $other,
        ];

        $chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), $members)->id;
        $feed = $this->app->make(AgentActivityFeed::class);

        $feed->add(ChatAgentActivityData::fromStored([
            'key' => 'call-1',
            'actorId' => $agent->getKey(),
            'program' => 'make',
            'arguments' => 'test',
        ]));

        $feed->add(ChatAgentActivityData::fromStored([
            'key' => 'call-2',
            'actorId' => $other->getKey(),
            'program' => 'make',
            'arguments' => 'build',
        ]));

        $this->assertCount(1, $feed->recentOf($agent->getKey()));

        $this->startChatRun($agent, $chatId);

        $this->assertSame([], $feed->recentOf($agent->getKey()));
        $this->assertCount(1, $feed->recentOf($other->getKey()));
    }
}
