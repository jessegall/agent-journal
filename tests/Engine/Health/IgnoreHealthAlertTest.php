<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\Commands\IgnoreHealthAlert\IgnoreHealthAlertCommand;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Events\HealthAlertIgnored;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[CommandTest(IgnoreHealthAlertCommand::class)]
final class IgnoreHealthAlertTest extends EngineTestCase
{
    use RecordsHealth;

    public function test_an_alert_is_kept_quiet_for_an_hour(): void
    {
        $alert = $this->showAlert(HealthMeasure::Queue);

        $this->recordEvents();
        $this->dispatch(new IgnoreHealthAlertCommand($alert->id));

        $this->assertRaisedTimes(HealthAlertIgnored::class, 1);
        $this->assertTrue($alert->refresh()->isIgnored());

        $this->travel(61)->minutes();

        $this->assertFalse($alert->refresh()->isIgnored());
    }

    public function test_a_new_alert_of_the_measure_stays_quiet_for_the_rest_of_the_hour(): void
    {
        $alert = $this->showAlert(HealthMeasure::Queue);

        $this->dispatch(new IgnoreHealthAlertCommand($alert->id));

        $this->travel(10)->minutes();
        $this->measure(HealthMeasure::Queue, 20);
        $this->travel(9)->minutes();

        $next = $this->showAlert(HealthMeasure::Queue);

        $this->assertNotSame($alert->id, $next->id);
        $this->assertTrue($next->isIgnored());

        $this->travel(45)->minutes();

        $this->assertFalse($next->refresh()->isIgnored());
    }
}
