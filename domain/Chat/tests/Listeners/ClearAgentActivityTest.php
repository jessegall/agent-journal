<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Dto\PreviewLine;
use Domain\Chat\Listeners\ClearAgentActivity;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ClearAgentActivity::class)]
final class ClearAgentActivityTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    public function test_a_new_run_shows_nothing_of_the_last_and_leaves_another_agent_s_activity(): void
    {
        $owner = $this->actor();
        $agent = $this->newActor();
        $other = $this->newActor();

        $members = [$owner, $agent, $other];

        $chatId = $this->openInbox('Talk', $members)->id;
        $subject = InboxSubject::of($chatId);
        $feed = $this->app->make(AgentActivityFeed::class);
        $runs = $this->app->make(DriverRunStore::class);
        $line = new PreviewLine('make');

        $agentRunId = $this->startChatRun($agent, $chatId);
        $secondRunId = $this->startChatRun($other, $chatId, 'other');
        $secondOrigin = new RunOrigin($secondRunId, $other->actorId(), $subject);

        $feed->add(
            new RunOrigin($agentRunId, $agent->actorId(), $subject),
            ChatAgentActivityData::ofLine('call-1', $agent->actorId(), $line),
        );

        $feed->add($secondOrigin, ChatAgentActivityData::ofLine('call-2', $other->actorId(), $line));

        $this->startChatRun($agent, $chatId, 'next');

        $newest = $runs->findFirst(DriverRunFilters::byActors($agent->actorId())->forSubjects($subject))->get()->origin();

        $this->assertSame([], $feed->recentOf($newest));
        $this->assertCount(1, $feed->recentOf($secondOrigin));
    }
}
