<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Data\HealthFactData;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\Health\Models\HealthAlert;
use Domain\Core\Agents\Events\HealthAlertNoticed;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Listeners\NoticeHealthAlert;
use Domain\Core\Agents\Tests\Support\WorksOnJournal;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[TestSubject(NoticeHealthAlert::class)]
final class NoticeHealthAlertTest extends EngineTestCase
{
    use RecordsHealth;
    use WorksOnJournal;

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

        $this->assertRaisedTimes(HealthAlertNoticed::class, 1);

        $this->assertRaised(
            HealthAlertNoticed::class,
            static fn (HealthAlertNoticed $held): bool => $held->actorIds === [$worker->actorId()]
                && str_contains($held->line, HealthMeasure::Memory->alertTitle())
                && str_contains($held->line, 'Tests, 3 GB (Container: night-test)'),
        );
    }

    public function test_no_agent_is_told_to_stop_a_journal_that_is_not_its_own(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->letWorkOnJournal($this->workerTalkingWith($this->actor()));

        $cause = new HealthCauseData('Second journal', 'journal-copy');

        $this->notifyOf($this->showAlert(HealthMeasure::SecondJournal, 120, $cause));

        $this->assertRaised(
            HealthAlertNoticed::class,
            static fn (HealthAlertNoticed $held): bool => str_contains($held->line, 'journal-copy')
                && ! str_contains($held->line, __('agents.prompts.health_alert.act')),
        );
    }

    public function test_an_agent_on_another_project_gets_nothing(): void
    {
        $this->workerTalkingWith($this->actor());
        $this->letWorkOnJournal($this->newActor());

        $this->notifyOf($this->showAlert(HealthMeasure::Memory));

        $this->assertNotRaised(HealthAlertNoticed::class);
    }

    public function test_an_agent_that_talks_with_no_user_gets_nothing(): void
    {
        $worker = $this->workerTalkingWith($this->agentActor());

        $this->letWorkOnJournal($worker);

        $this->notifyOf($this->showAlert(HealthMeasure::Memory));

        $this->assertNotRaised(HealthAlertNoticed::class);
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
}
