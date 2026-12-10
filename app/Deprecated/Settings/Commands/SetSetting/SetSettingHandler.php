<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Commands\SetSetting;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Settings\Commands\ReviseSettings\ReviseSettingsCommand;
use App\Deprecated\Settings\Contracts\OptionSetting;
use App\Deprecated\Settings\Contracts\Setting;
use App\Deprecated\Settings\Contracts\SettingValue;
use App\Deprecated\Settings\Data\SettingsChange;
use App\Deprecated\Settings\Declarations\BooleanSetting;
use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Dtos\BooleanSettingValue;
use App\Deprecated\Settings\Dtos\DecimalSettingValue;
use App\Deprecated\Settings\Dtos\InheritedSettingValue;
use App\Deprecated\Settings\Dtos\IntegerChoiceValue;
use App\Deprecated\Settings\Dtos\IntegerSettingValue;
use App\Deprecated\Settings\Dtos\SettingReference;
use App\Deprecated\Settings\Dtos\TextChoiceValue;
use App\Deprecated\Settings\Dtos\TextSettingValue;
use App\Deprecated\Settings\Enums\SettingTarget;
use App\Deprecated\Settings\Enums\SettingType;
use App\Deprecated\Settings\Setting\SettingCodec;
use App\Deprecated\Settings\Setting\SettingQuery;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Settings\Storage\EncodedValue;
use Generator;
use LogicException;
use App\Deprecated\Settings\Commands\SetSetting\SetSettingCommand;

/**
 * Stores the value the command gives after checking what it names and that the value fits the setting; storing it
 * is the owner's settings' next revision.
 *
 * @deprecated
 */
final readonly class SetSettingHandler implements CommandHandler
{
    use InteractsWithBus;

    public function __construct(
        private SettingQuery $targets,
        private SettingCodec $codec,
        private SettingRegistry $registry,
    ) {}

    /**
     * @return Generator<int, ReviseSettingsCommand, mixed, SettingsChange>
     */
    public function handle(SetSettingCommand $command): Generator
    {
        [$setting, $encoded] = $this->storedFormOf($command->setting, $command->value);
        $owner = $this->registry->ownerOf($setting)->owner;

        return yield from $this->childResult(new ReviseSettingsCommand(
            SettingTarget::Setting,
            $owner,
            $setting->key(),
            $command->expectedRevision,
            $encoded,
        ));
    }

    /**
     * The setting the address names, checked to be of the kind the value fits, with the value as it is stored; no
     * value when the setting follows its default again.
     *
     * @return array{0: Setting, 1: EncodedValue|null}
     */
    private function storedFormOf(SettingReference $address, SettingValue $value): array
    {
        $owner = $address->owner;

        if ($this->isInheritedSettingValue($value)) {
            return [
                $this->targets->anySetting($address),
                null,
            ];
        }

        if ($this->isChoiceValue($value)) {
            $setting = $this->targets->setting($address, OptionSetting::class, SettingType::Choice);

            return [
                $setting,
                $this->codec->encodeOption($owner, $setting, $value->key),
            ];
        }

        if ($this->isBooleanSettingValue($value)) {
            $setting = $this->targets->setting($address, BooleanSetting::class, SettingType::Boolean);

            return [
                $setting,
                $this->codec->encodeBoolean($value->isEnabled),
            ];
        }

        if ($this->isDecimalSettingValue($value)) {
            $setting = $this->targets->setting($address, DecimalSetting::class, SettingType::Decimal);

            return [
                $setting,
                $this->codec->encodeDecimal($owner, $setting, $value->decimal),
            ];
        }

        if ($this->isIntegerSettingValue($value)) {
            $setting = $this->targets->setting($address, IntegerSetting::class, SettingType::Integer);

            return [
                $setting,
                $this->codec->encodeInteger($owner, $setting, $value->number),
            ];
        }

        if (! $this->isTextSettingValue($value)) {
            throw new LogicException('A setting value of '.$value::class.' has no stored form.');
        }

        $setting = $this->targets->setting($address, StringSetting::class, SettingType::String);

        return [
            $setting,
            $this->codec->encodeString($owner, $setting, $value->text),
        ];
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

    /** @phpstan-assert-if-true IntegerChoiceValue|TextChoiceValue $value */
    private function isChoiceValue(SettingValue $value): bool
    {
        return $value instanceof IntegerChoiceValue || $value instanceof TextChoiceValue;
    }
}
