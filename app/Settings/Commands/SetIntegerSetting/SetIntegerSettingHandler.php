<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetIntegerSetting;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Enums\SettingType;
use App\Settings\Setting\SettingCodec;
use App\Settings\Setting\SettingQuery;
use App\Settings\Setting\SettingsWriter;
use App\Support\Resolver\Attributes\Bind;

/**
 * Stores a whole-number setting's value after checking who asks, what it names and the value.
 */
final readonly class SetIntegerSettingHandler implements CommandHandler
{
    public function __construct(
        #[Bind('settingTargetId')]
        private SettingQuery $targets,
        private SettingCodec $codec,
        private SettingsWriter $writer,
    ) {}

    public function handle(SetIntegerSettingCommand $command): SettingsChange
    {
        $address = $command->setting;

        $setting = $this->targets->setting($address, IntegerSetting::class, SettingType::Integer);

        $encodedSetting = $this->codec->encodeInteger($address->owner, $setting, $command->settingNumber);

        return $this->writer->setValue(
            $setting,
            $encodedSetting,
            $command->expectedRevision,
        );
    }
}
