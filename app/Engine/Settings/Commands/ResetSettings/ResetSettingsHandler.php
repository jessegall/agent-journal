<?php

declare(strict_types=1);

namespace App\Engine\Settings\Commands\ResetSettings;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Settings\Events\SettingUpdated;
use App\Engine\Settings\Models\SettingValue;
use App\Engine\Settings\StoredSettingValues;
use Generator;

#[Handles(ResetSettingsCommand::class)]
final readonly class ResetSettingsHandler extends CommandHandler
{
    public function __construct(private StoredSettingValues $stored) {}

    /**
     * Resets each setting to its default, which those that read it learn as an update of each.
     */
    public function handle(ResetSettingsCommand $command): Generator
    {
        foreach ($command->keys as $key) {
            SettingValue::reset($key);

            $this->stored->forget();

            yield new SettingUpdated($key);
        }
    }
}
