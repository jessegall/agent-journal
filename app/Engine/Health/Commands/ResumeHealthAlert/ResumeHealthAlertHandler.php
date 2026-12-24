<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\ResumeHealthAlert;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Health\Models\HealthAlert;

#[Handles(ResumeHealthAlertCommand::class)]
final readonly class ResumeHealthAlertHandler extends CommandHandler
{
    /**
     * Ends the quiet of the alert.
     */
    public function handle(HealthAlert $alert): HealthAlert
    {
        $alert->resume();

        return $alert;
    }
}
