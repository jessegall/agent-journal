<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Dto\PreviewLine;
use Domain\Chat\Listeners\ClearAgentActivity;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use PhpOption\None;

#[ListenerTest(ClearAgentActivity::class)]
final class ClearAgentActivityTest extends EngineTestCase
{
    use SeedsToolCalls;

    public function test_a_new_run_shows_nothing_of_the_last_and_leaves_another_agent_s_activity(): void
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
        $subject = InboxSubject::of($chatId);
        $feed = $this->app->make(AgentActivityFeed::class);
        $runs = $this->app->make(DriverRunStore::class);
        $line = new PreviewLine('make', None::create());

        $agentRunId = $this->startChatRun($agent, $chatId);
        $otherRunId = $this->startChatRun($other, $chatId, 'other');
        $otherOrigin = new RunOrigin($otherRunId, $other->getKey(), $subject);

        $feed->add(new RunOrigin($agentRunId, $agent->getKey(), $subject), ChatAgentActivityData::ofLine('call-1', $agent->getKey(), $line));
        $feed->add($otherOrigin, ChatAgentActivityData::ofLine('call-2', $other->getKey(), $line));

        $this->startChatRun($agent, $chatId, 'next');

        $newest = $runs->newestOriginOf($agent->getKey(), $subject)->get();

        $this->assertSame([], $feed->recentOf($newest));
        $this->assertCount(1, $feed->recentOf($otherOrigin));
    }
}
