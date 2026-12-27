<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Data\HealthFactData;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Listeners\NoticeHealthAlert;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[ListenerTest(NoticeHealthAlert::class)]
final class NoticeHealthAlertTest extends EngineTestCase
{
    use RecordsHealth;
    use SeedsAccounts;
    use SeedsInbox;

    /**
     * The repository of the journal, as the release names it.
     */
    private const string REPOSITORY = 'https://github.com/jessegall/agent-journal';

    public function test_an_agent_at_work_on_the_journal_gets_an_alert_once_with_its_cause(): void
    {
        Queue::fake([StartWithNotice::class]);

        $worker = $this->workerTalkingWith($this->actor());
        $this->letWorkOnJournal($worker);

        $cause = new HealthCauseData('Tests', '3 GB', [HealthFactData::ofPair('Container', 'night-test')]);

        $this->notifyOf(
            $this->showAlert(HealthMeasure::Memory, 120, $cause),
            $this->showAlert(HealthMeasure::Pages),
        );

        $this->assertRaisedTimes(AgentNoticeHeld::class, 1);

        $this->assertRaised(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $held): bool => $held->actorId === $worker->actorId()
                && str_contains($held->text, HealthMeasure::Memory->alertTitle())
                && str_contains($held->text, 'Tests, 3 GB (Container: night-test)'),
        );
    }

    public function test_an_agent_on_another_project_gets_nothing(): void
    {
        $this->workerTalkingWith($this->actor());
        $this->letWorkOnJournal($this->newActor());

        $this->notifyOf($this->showAlert(HealthMeasure::Memory));

        $this->assertNotRaised(AgentNoticeHeld::class);
    }

    public function test_an_agent_that_talks_with_no_user_gets_nothing(): void
    {
        $worker = $this->workerTalkingWith($this->agentActor());
        $this->letWorkOnJournal($worker);

        $this->notifyOf($this->showAlert(HealthMeasure::Memory));

        $this->assertNotRaised(AgentNoticeHeld::class);
    }

    /**
     * Hands the alerts to the listener, and records what it raises for them.
     */
    private function notifyOf(HealthAlert ...$alerts): void
    {
        $this->recordEvents();

        $listener = $this->app->make(NoticeHealthAlert::class);

        foreach ($alerts as $alert) {
            $listener->handle(new HealthAlertShown($alert->id));
        }
    }

    /**
     * An agent whose turn runs in a chat with the other.
     */
    private function workerTalkingWith(Actor $other): Actor
    {
        $worker = $this->agentActor();

        $this->workInRun($worker, $this->openInbox('Talk', $other, $worker)->id);

        return $worker;
    }

    /**
     * Has only this actor work on the code of the journal.
     */
    private function letWorkOnJournal(Actor $developer): void
    {
        config(['journal.release.repository' => self::REPOSITORY]);

        $folders = $this->createStub(WorkingFolderReader::class);

        $folders->method('worksOnRepository')->willReturnCallback(
            static fn (Actor $actor, string $address): bool => $address === self::REPOSITORY
                && $actor->actorId() === $developer->actorId(),
        );

        $this->app->instance(WorkingFolderReader::class, $folders);
    }
}
