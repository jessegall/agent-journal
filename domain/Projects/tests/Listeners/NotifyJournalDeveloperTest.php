<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Listeners;

use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Data\HealthFactData;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\Health\Models\HealthAlert;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Projects\Listeners\NotifyJournalDeveloper;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[ListenerTest(NotifyJournalDeveloper::class)]
final class NotifyJournalDeveloperTest extends EngineTestCase
{
    use RecordsHealth;
    use SeedsNativeHosts;

    public function test_an_agent_at_work_on_the_journal_gets_an_alert_once_with_its_cause(): void
    {
        $worker = $this->workerOn('git@github.com:jessegall/agent-journal.git');
        $this->openInbox('Talk', $this->actor(), $worker);

        $cause = new HealthCauseData('Tests', '3 GB', [HealthFactData::ofPair('Container', 'night-test')]);

        $this->notifyOf(
            $this->showAlert(HealthMeasure::Memory, 120, $cause),
            $this->showAlert(HealthMeasure::Pages),
        );

        $this->assertRaisedTimes(AgentNoticeHeld::class, 1);

        $this->assertRaised(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $held): bool => $held->actorId === $worker->actorId
                && str_contains($held->text, HealthMeasure::Memory->alertTitle())
                && str_contains($held->text, 'Tests, 3 GB (Container: night-test)'),
        );
    }

    public function test_an_agent_on_another_project_gets_nothing(): void
    {
        $worker = $this->workerOn('git@github.com:someone/webshop.git');
        $this->openInbox('Talk', $this->actor(), $worker);

        $this->notifyOf($this->showAlert(HealthMeasure::Memory));

        $this->assertNotRaised(AgentNoticeHeld::class);
    }

    public function test_an_agent_that_talks_with_no_user_gets_nothing(): void
    {
        $this->workerOn('git@github.com:jessegall/agent-journal.git');

        $this->notifyOf($this->showAlert(HealthMeasure::Memory));

        $this->assertNotRaised(AgentNoticeHeld::class);
    }

    /**
     * Hands the alerts to the listener, and records what it raises for them.
     */
    private function notifyOf(HealthAlert ...$alerts): void
    {
        $this->recordEvents();

        $listener = $this->app->make(NotifyJournalDeveloper::class);

        foreach ($alerts as $alert) {
            $listener->handle(new HealthAlertShown($alert->id));
        }
    }

    /**
     * An agent whose turn runs in a project with the repository.
     */
    private function workerOn(string $repository): AgentResource
    {
        config(['journal.release.repository' => 'https://github.com/jessegall/agent-journal']);

        [$host, $checkout] = $this->hostWithCheckout();

        $this->mountedRunOf($host, 'claude');

        Project::query()->whereKey($checkout->project_id)->update(['remote' => $repository]);

        return $host;
    }
}
