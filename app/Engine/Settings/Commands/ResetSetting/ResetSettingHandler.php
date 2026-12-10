<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\ResetSetting;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Models\SettingValue;

#[Handles(ResetSettingCommand::class)]
final readonly class ResetSettingHandler extends CommandHandler
{
    /**
     * Resets the setting to its default.
     */
    public function handle(ResetSettingCommand $command): void
    {
        SettingValue::reset($command->key);
    }
}
