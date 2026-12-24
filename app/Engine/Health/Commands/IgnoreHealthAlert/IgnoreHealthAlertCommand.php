<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\IgnoreHealthAlert;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Resources\HealthAlertResource;

/**
 * Keeps an alert on the journal's health quiet for an hour, for every owner.
 *
 * @extends Command<HealthAlertResource>
 */
#[PageCommand(PageAccess::Owners)]
final readonly class IgnoreHealthAlertCommand extends Command
{
    public function __construct(
        #[Target(HealthAlert::class)]
        public string $alertId,
    ) {}
}
