<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetStringSetting;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Declarations\StringSetting;
use App\Settings\Enums\SettingType;
use App\Settings\Setting\SettingCodec;
use App\Settings\Setting\SettingsWriter;
use App\Settings\Setting\SettingTargetResolver;
use App\Support\Resolver\Attributes\Bind;

/**
 * Stores a text setting's value after checking who asks, what it names and the value.
 */
final readonly class SetStringSettingHandler implements CommandHandler
{
    public function __construct(
        #[Bind('settingTargetId')]
        private SettingTargetResolver $targets,
        private SettingCodec $codec,
        private SettingsWriter $writer,
    ) {}

    public function handle(SetStringSettingCommand $command): SettingsChange
    {
        $setting = $this->targets->setting($command->setting, StringSetting::class, SettingType::String);

        $encodedSetting = $this->codec->encodeString($command->setting->owner, $setting, $command->settingText);

        return $this->writer->setValue(
            $setting,
            $encodedSetting,
            $command->expectedRevision,
        );
    }
}
