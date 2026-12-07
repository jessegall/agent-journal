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

        if ($this->isInheritedSettingValue($value)) {
            return $this->writer->reset($this->targets->anySetting($address), $revision);
        }

        if ($this->isChoiceValue($value)) {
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
        if ($this->isBooleanSettingValue($value)) {
            $setting = $this->targets->setting($address, BooleanSetting::class, SettingType::Boolean);

            return $this->writer->setValue($setting, $this->codec->encodeBoolean($value->isEnabled), $revision);
        }

        if ($this->isDecimalSettingValue($value)) {
            $setting = $this->targets->setting($address, DecimalSetting::class, SettingType::Decimal);
            $encoded = $this->codec->encodeDecimal($address->owner, $setting, $value->decimal);

            return $this->writer->setValue($setting, $encoded, $revision);
        }

        if ($this->isIntegerSettingValue($value)) {
            $setting = $this->targets->setting($address, IntegerSetting::class, SettingType::Integer);
            $encoded = $this->codec->encodeInteger($address->owner, $setting, $value->number);

            return $this->writer->setValue($setting, $encoded, $revision);
        }

        if (! $this->isTextSettingValue($value)) {
            throw new LogicException('A setting value of '.$value::class.' has no stored form.');
        }

        $setting = $this->targets->setting($address, StringSetting::class, SettingType::String);
        $encoded = $this->codec->encodeString($address->owner, $setting, $value->text);

        return $this->writer->setValue($setting, $encoded, $revision);
    }

    /** @phpstan-assert-if-true InheritedSettingValue $value */
    private function isInheritedSettingValue(mixed $value): bool
    {
        return $value instanceof InheritedSettingValue;
    }

    /** @phpstan-assert-if-true BooleanSettingValue $value */
    private function isBooleanSettingValue(SettingValue $value): bool
    {
        return $value instanceof BooleanSettingValue;
    }

    /** @phpstan-assert-if-true DecimalSettingValue $value */
    private function isDecimalSettingValue(SettingValue $value): bool
    {
        return $value instanceof DecimalSettingValue;
    }

    /** @phpstan-assert-if-true IntegerSettingValue $value */
    private function isIntegerSettingValue(SettingValue $value): bool
    {
        return $value instanceof IntegerSettingValue;
    }

    /** @phpstan-assert-if-true TextSettingValue $value */
    private function isTextSettingValue(SettingValue $value): bool
    {
        return $value instanceof TextSettingValue;
    }

    /** @phpstan-assert-if-false !=\App\Settings\Dtos\IntegerChoiceValue $value */
    private function isChoiceValue(\App\Settings\Contracts\SettingValue $value): bool
    {
        return $value instanceof IntegerChoiceValue || $value instanceof TextChoiceValue;
    }
}
