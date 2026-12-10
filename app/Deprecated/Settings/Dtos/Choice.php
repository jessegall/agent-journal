<?php

declare(strict_types=1);

namespace App\Deprecated\Settings\Dtos;

use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\SettingKey;
use Spatie\LaravelData\Dto;

/**
 * One option of a choice setting: the text or whole number stored and the label shown for it.
 *
 * @template-covariant TValue of string|int
 *
 * @deprecated
 */
final class Choice extends Dto
{
    /**
     * @param  TValue  $optionKey
     */
    private function __construct(public readonly string|int $optionKey, public readonly string $label) {}

    /**
     * @template TOption of string|int
     *
     * @param  TOption  $optionKey
     * @return self<TOption>
     *
     * @throws SettingDeclarationInvalid
     */
    public static function make(string|int $optionKey, string $label): self
    {
        if (! SettingKey::labelFits($label)) {
            throw SettingDeclarationInvalid::badChoiceLabel(SettingKey::LABEL_CHARACTERS);
        }

        return new self($optionKey, $label);
    }
}
