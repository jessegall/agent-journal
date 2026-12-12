<?php

declare(strict_types=1);

namespace App\Engine\Settings\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A setting refused, with the refusal code a caller answers by.
 */
final class SettingRefused extends DomainRefusal
{
    /**
     * Refuses a setting no domain declares.
     */
    public static function undeclared(string $key): self
    {
        return new self('setting.undeclared', "No domain declares a setting \"{$key}\".");
    }

    /**
     * Refuses a value of the wrong type for the setting.
     */
    public static function wrongType(string $key, string $type): self
    {
        return new self('setting.wrong_type', "The setting \"{$key}\" holds a {$type}.", 'value');
    }
}
