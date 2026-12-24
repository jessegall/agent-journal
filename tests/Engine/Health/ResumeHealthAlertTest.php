<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\Commands\IgnoreHealthAlert\IgnoreHealthAlertCommand;
use App\Engine\Health\Commands\ResumeHealthAlert\ResumeHealthAlertCommand;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Events\HealthAlertReturned;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[CommandTest(ResumeHealthAlertCommand::class)]
final class ResumeHealthAlertTest extends EngineTestCase
{
    use RecordsHealth;

    public function test_an_alert_that_was_kept_quiet_shows_again(): void
    {
        $alert = $this->showAlert(HealthMeasure::Queue);

        $this->dispatch(new IgnoreHealthAlertCommand($alert->id));
        $this->recordEvents();
        $this->dispatch(new ResumeHealthAlertCommand($alert->id));

        $this->assertRaisedTimes(HealthAlertReturned::class, 1);
        $this->assertFalse($alert->refresh()->isIgnored());
    }
}
