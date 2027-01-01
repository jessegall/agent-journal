<?php

declare(strict_types=1);

namespace Domain\Notifications\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Jobs\LookForUntakenNews;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Notifications\Listeners\WithdrawNotificationOfUntakenNews;
use Domain\Notifications\Models\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WithdrawNotificationOfUntakenNews::class)]
final class WithdrawNotificationOfUntakenNewsTest extends EngineTestCase
{
    use SeedsAssignments;

    private Actor $agent;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();

        Queue::fake([LookForUntakenNews::class, StartWithNotice::class]);

        $this->agent = $this->agentActor();
    }

    public function test_the_notification_is_gone_once_the_agent_takes_its_news_and_a_second_silence_makes_one(): void
    {
        $this->give('message:1');
        $this->passes(11);

        $first = Notification::query()->sole();

        $this->toolRequestOf($this->agent);

        $this->assertSame(0, Notification::query()->count());

        $this->give('message:2');
        $this->passes(11);

        $this->assertNotSame($first->id, Notification::query()->sole()->id);
    }

    public function test_the_second_notice_of_one_silence_takes_the_place_of_the_first(): void
    {
        $this->give('message:1');
        $this->passes(11);

        $first = Notification::query()->sole();

        $this->passes(61);

        $this->assertNotSame($first->id, Notification::query()->sole()->id);
    }

    /**
     * Gives the agent news that starts it, by its source.
     */
    private function give(string $source): void
    {
        $data = HoldAgentNoticeData::new($source, 'Something waits for you.');

        $this->dispatch(new StartWithNoticeCommand($this->agent->actorId(), $data));
    }

    /**
     * Lets the minutes pass while the agent stays connected, and runs the newest look once its time came.
     */
    private function passes(int $minutes): void
    {
        $this->travel($minutes)->minutes();
        $this->dispatch(new RecordActorPresenceCommand($this->agent->actorId()));

        $job = Queue::pushed(LookForUntakenNews::class)->last();

        if (! now()->isBefore($job->dueAt)) {
            $this->app->call([$job, 'handle']);
        }
    }
}
