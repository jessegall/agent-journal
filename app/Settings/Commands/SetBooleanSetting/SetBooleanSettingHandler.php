<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetBooleanSetting;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Data\SettingsChange;
use App\Settings\Declarations\BooleanSetting;
use App\Settings\Enums\SettingType;
use App\Settings\Setting\SettingCodec;
use App\Settings\Setting\SettingsWriter;
use App\Settings\Setting\SettingTargetResolver;
use App\Support\Resolver\Attributes\Bind;

/**
 * Stores an on-or-off setting's value after checking who asks and what it names.
 */
final readonly class SetBooleanSettingHandler implements CommandHandler
{
    public function __construct(
        #[Bind('settingTargetId')]
        private SettingTargetResolver $targets,
        private SettingCodec $codec,
        private SettingsWriter $writer,
    ) {}

    public function handle(SetBooleanSettingCommand $command): SettingsChange
    {
        $setting = $this->targets->setting($command->setting, BooleanSetting::class, SettingType::Boolean);

        $encodedSetting = $this->codec->encodeBoolean($command->isEnabled);

        return $this->writer->setValue(
            $setting,
            $encodedSetting,
            $command->expectedRevision,
        );
    }
}
