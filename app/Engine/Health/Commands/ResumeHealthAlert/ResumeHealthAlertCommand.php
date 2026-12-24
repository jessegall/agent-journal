<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\ResumeHealthAlert;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Resources\HealthAlertResource;

/**
 * Shows an alert on the journal's health again before its hour of quiet is over.
 *
 * @extends Command<HealthAlertResource>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class ResumeHealthAlertCommand extends Command
{
    public function __construct(
        #[Target(HealthAlert::class)]
        public string $alertId,
    ) {}
}
