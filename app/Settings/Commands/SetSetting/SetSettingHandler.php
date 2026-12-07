<?php

declare(strict_types=1);

namespace App\Settings\Commands\SetSetting;

use App\Bus\Contracts\CommandHandler;
use App\Settings\Contracts\SettingValue;
use App\Settings\Data\SettingsChange;
use App\Settings\Declarations\BooleanSetting;
use App\Settings\Declarations\DecimalSetting;
use App\Settings\Declarations\IntegerSetting;
use App\Settings\Declarations\StringSetting;
use App\Settings\Dtos\BooleanSettingValue;
use App\Settings\Dtos\DecimalSettingValue;
use App\Settings\Dtos\InheritedSettingValue;
use App\Settings\Dtos\IntegerChoiceValue;
use App\Settings\Dtos\IntegerSettingValue;
use App\Settings\Dtos\SettingReference;
use App\Settings\Dtos\TextChoiceValue;
use App\Settings\Dtos\TextSettingValue;
use App\Settings\Enums\SettingType;
use App\Settings\Setting\OptionChangeStore;
use App\Settings\Setting\SettingCodec;
use App\Settings\Setting\SettingQuery;
use App\Settings\Setting\SettingsWriter;
use LogicException;

/**
 * Stores the value the command gives after checking who asks, what it names and that the value fits the setting.
 */
final readonly class SetSettingHandler implements CommandHandler
{
    public function __construct(
        private SettingQuery $targets,
        private SettingCodec $codec,
        private SettingsWriter $writer,
        private OptionChangeStore $options,
    ) {}

    public function handle(SetSettingCommand $command): SettingsChange
    {
        $address = $command->setting;
        $value = $command->value;
        $revision = $command->expectedRevision;

        if ($value instanceof InheritedSettingValue) {
            return $this->writer->reset($this->targets->anySetting($address), $revision);
        }

        if ($value instanceof IntegerChoiceValue || $value instanceof TextChoiceValue) {
            return $this->options->choose($address, $value->key, $revision);
        }

        return $this->stored($address, $value, $revision);
    }

    /**
     * Writes a value of the setting's own type, encoded as the setting declares.
     */
    private function stored(
        SettingReference $address,
        SettingValue $value,
        int $revision,
    ): SettingsChange {
        if ($value instanceof BooleanSettingValue) {
            $setting = $this->targets->setting($address, BooleanSetting::class, SettingType::Boolean);

            return $this->writer->setValue($setting, $this->codec->encodeBoolean($value->isEnabled), $revision);
        }

        if ($value instanceof DecimalSettingValue) {
            $setting = $this->targets->setting($address, DecimalSetting::class, SettingType::Decimal);
            $encoded = $this->codec->encodeDecimal($address->owner, $setting, $value->decimal);

            return $this->writer->setValue($setting, $encoded, $revision);
        }

        if ($value instanceof IntegerSettingValue) {
            $setting = $this->targets->setting($address, IntegerSetting::class, SettingType::Integer);
            $encoded = $this->codec->encodeInteger($address->owner, $setting, $value->number);

            return $this->writer->setValue($setting, $encoded, $revision);
        }

        if (! $value instanceof TextSettingValue) {
            throw new LogicException('A setting value of '.$value::class.' has no stored form.');
        }

        $setting = $this->targets->setting($address, StringSetting::class, SettingType::String);
        $encoded = $this->codec->encodeString($address->owner, $setting, $value->text);

        return $this->writer->setValue($setting, $encoded, $revision);
    }
}
