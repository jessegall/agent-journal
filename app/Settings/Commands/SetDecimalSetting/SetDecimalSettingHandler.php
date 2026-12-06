<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetDecimalSetting;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Declarations\DecimalSetting;
use App\Settings\Enums\SettingType;
use App\Settings\Setting\SettingCodec;
use App\Settings\Setting\SettingsWriter;
use App\Settings\Setting\SettingTargetResolver;
use App\Support\Resolver\Attributes\Bind;

/**
 * Stores an exact decimal setting's value after checking who asks, what it names and the value.
 */
final readonly class SetDecimalSettingHandler implements CommandHandler
{
    public function __construct(
        #[Bind('settingTargetId')]
        private SettingTargetResolver $targets,
        private SettingCodec $codec,
        private SettingsWriter $writer,
    ) {}

    public function handle(SetDecimalSettingCommand $command): SettingsChange
    {
        $setting = $this->targets->setting($command->setting, DecimalSetting::class, SettingType::Decimal);

        $encodedSetting = $this->codec->encodeDecimal($command->setting->owner, $setting, $command->settingDecimal);

        return $this->writer->setValue(
            $setting,
            $encodedSetting,
            $command->expectedRevision,
        );
    }
}
