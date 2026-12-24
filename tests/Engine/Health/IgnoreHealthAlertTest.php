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
}
