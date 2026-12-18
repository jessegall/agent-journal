<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\ResetSetting;

use App\Engine\Bus\Command;

/**
 * Removes a setting's value, so its default answers again.
 *
 * @extends Command<null>
 */
final readonly class ResetSettingCommand extends Command
{
    public function __construct(
        public string $key,
    ) {}
}
