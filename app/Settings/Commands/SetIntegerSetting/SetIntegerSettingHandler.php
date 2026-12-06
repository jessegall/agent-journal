<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetIntegerSetting;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Enums\SettingType;
use App\Settings\Setting\SettingCodec;
use App\Settings\Setting\SettingsWriter;
use App\Settings\Setting\SettingTargetResolver;
use App\Support\Resolver\Attributes\Bind;

/**
 * Stores a whole-number setting's value after checking who asks, what it names and the value.
 */
final readonly class SetIntegerSettingHandler implements CommandHandler
{
    public function __construct(
        #[Bind('settingTargetId')]
        private SettingTargetResolver $targets,
        private SettingCodec $codec,
        private SettingsWriter $writer,
    ) {}

    public function handle(SetIntegerSettingCommand $command): SettingsChange
    {
        $setting = $this->targets->setting($command->setting, IntegerSetting::class, SettingType::Integer);

        $encodedSetting = $this->codec->encodeInteger($command->setting->owner, $setting, $command->settingNumber);

        return $this->writer->setValue(
            $setting,
            $encodedSetting,
            $command->expectedRevision,
        );
    }
}
