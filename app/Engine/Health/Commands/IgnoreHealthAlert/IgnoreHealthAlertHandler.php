<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\IgnoreHealthAlert;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Health\Models\HealthAlert;
use Carbon\CarbonImmutable;

#[Handles(IgnoreHealthAlertCommand::class)]
final readonly class IgnoreHealthAlertHandler extends CommandHandler
{
    /**
     * Ignores the alert until an hour from now.
     */
    public function handle(HealthAlert $alert): HealthAlert
    {
        $alert->ignoreUntil(CarbonImmutable::now()->addHour());

        return $alert;
    }
}
