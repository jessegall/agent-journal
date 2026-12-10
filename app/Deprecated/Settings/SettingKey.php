<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;

/**
 * The one check of a setting's or group's key and label: a key is lowercase letters, digits and underscores, starts
 * with a letter and has at most KEY_CHARACTERS; a label is not empty and has at most LABEL_CHARACTERS.
 *
 * @deprecated
 */
final class SettingKey
{
    public const int KEY_CHARACTERS = 64;

    public const string KEY_PATTERN = '/^[a-z][a-z0-9_]*$/';

    public const int LABEL_CHARACTERS = 200;

    /**
     * @throws SettingDeclarationInvalid
     */
    public static function assertValidDeclaration(string $key, string $label): void
    {
        if (! self::isValidKey($key)) {
            throw SettingDeclarationInvalid::badKey($key, self::KEY_CHARACTERS);
        }

        if (self::isBlankLabel($label)) {
            throw SettingDeclarationInvalid::emptyLabel($key);
        }

        if (! self::labelFits($label)) {
            throw SettingDeclarationInvalid::labelTooLong($key, self::LABEL_CHARACTERS);
        }
    }

    /**
     * Whether a key is lowercase letters, digits and underscores, starts with a letter and has at most KEY_CHARACTERS.
     */
    public static function isValidKey(string $key): bool
    {
        return preg_match(self::KEY_PATTERN, $key) === 1 && strlen($key) <= self::KEY_CHARACTERS;
    }

    /**
     * Whether a label is not empty and has at most LABEL_CHARACTERS.
     */
    public static function labelFits(string $label): bool
    {
        return trim($label) !== '' && mb_strlen($label) <= self::LABEL_CHARACTERS;
    }

    private static function isBlankLabel(string $label): bool
    {
        return trim($label) === '';
    }
}
