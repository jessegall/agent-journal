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
        return new self('setting.undeclared', __('core.engine.settings.refused.undeclared', ['key' => $key]));
    }

    /**
     * Refuses an agent a setting only a user may change.
     */
    public static function forUsers(string $key): self
    {
        return new self('setting.for_users', __('core.engine.settings.refused.for_users', ['key' => $key]));
    }

    /**
     * Refuses an agent of a user who does not own the journal, as a setting counts for everyone.
     */
    public static function forOwners(string $key): self
    {
        return new self('setting.for_owners', __('core.engine.settings.refused.for_owners', ['key' => $key]));
    }

    /**
     * Refuses a value of the wrong type for the setting.
     */
    public static function wrongType(string $key, string $type): self
    {
        return new self('setting.wrong_type', __('core.engine.settings.refused.wrong_type', [
            'key' => $key,
            'type' => $type,
        ]), 'value');
    }

    /**
     * Refuses a number lower than the setting it may not go below.
     */
    public static function below(int $least): self
    {
        return new self('setting.below', __('core.engine.settings.refused.below', ['least' => $least]), 'value');
    }

    /**
     * Refuses a number higher than the setting it may not go above.
     */
    public static function above(int $most): self
    {
        return new self('setting.above', __('core.engine.settings.refused.above', ['most' => $most]), 'value');
    }
}
