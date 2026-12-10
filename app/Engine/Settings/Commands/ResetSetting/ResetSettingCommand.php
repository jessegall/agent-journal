<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\ResetSetting;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Removes a setting's value, so its default answers again.
 */
final readonly class ResetSettingCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public string $key,
    ) {}
}
