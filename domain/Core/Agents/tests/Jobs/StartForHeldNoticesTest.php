<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\StartForHeldNotices;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartForHeldNotices::class)]
final class StartForHeldNoticesTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_only_a_notice_the_agent_is_to_be_started_for_is_tried_again(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $waiting = $this->agentActor();
        $listening = $this->agentActor();
        $inbox = $this->openInbox('Talk', $user, $waiting);

        $this->openInbox('Other talk', $user, $listening);

        $this->dispatch(new StartWithNoticeCommand($waiting->actorId(), HoldAgentNoticeData::new('plan:1', 'Go.')));
        $this->dispatch(new HoldAgentNoticeCommand($listening->actorId(), HoldAgentNoticeData::new('task:1', 'Own.')));

        $this->app->call([new StartForHeldNotices(), 'handle']);

        $rounds = Queue::pushed(StartWithNotice::class, static fn (StartWithNotice $job): bool => $job->isRetriedByRound);

        $this->assertCount(1, $rounds);

        $this->assertSame([$waiting->actorId(), $inbox->id, 'plan:1'], [
            $rounds[0]->actorId,
            $rounds[0]->inboxId,
            $rounds[0]->source,
        ]);
    }
}
