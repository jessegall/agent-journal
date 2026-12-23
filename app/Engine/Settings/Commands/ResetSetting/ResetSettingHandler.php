<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\ResetSetting;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\StoredSettingValues;
use Generator;

#[Handles(ResetSettingCommand::class)]
final readonly class ResetSettingHandler extends CommandHandler
{
    public function __construct(private StoredSettingValues $stored) {}

    /**
     * Resets the setting to its default, which those that read it learn as an update.
     */
    public function handle(ResetSettingCommand $command): Generator
    {
        SettingValue::reset($command->key);

        $this->stored->forget();

        yield new SettingUpdated($command->key);
    }
}
