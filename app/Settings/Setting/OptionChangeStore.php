<?php

declare(strict_types=1);

namespace App\Settings\Setting;

use App\Settings\Contracts\OptionSetting;
use App\Settings\Data\SettingsChange;
use App\Settings\Dtos\SettingReference;
use App\Settings\Enums\SettingType;
use App\Settings\Exceptions\SettingsAccessRefused;
use App\Settings\Exceptions\SettingUnavailable;
use App\Settings\Exceptions\SettingValueInvalid;

/**
 * Stores the chosen option of a choice or backed enum setting after checking who asks, what it names and that the
 * option is one of its own.
 */
final readonly class OptionChangeStore
{
    public function __construct(
        private SettingTargetResolver $targets,
        private SettingCodec $codec,
        private SettingsWriter $writer,
    ) {}

    /**
     * @throws SettingsAccessRefused
     * @throws SettingUnavailable
     * @throws SettingValueInvalid
     */
    public function choose(SettingReference $reference, string|int $option, int $expectedRevision): SettingsChange
    {
        $setting = $this->targets->setting($reference, OptionSetting::class, SettingType::Choice);

        $encodedOption = $this->codec->encodeOption($reference->owner, $setting, $option);

        return $this->writer->setValue($setting, $encodedOption, $expectedRevision);
    }
}
