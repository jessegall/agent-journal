<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\UpdateSetting;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Command;

/**
 * Gives a declared setting a value.
 */
final readonly class UpdateSettingCommand extends Command
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public string $key,
        public string|int|bool $value,
    ) {}
}
