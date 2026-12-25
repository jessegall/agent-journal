<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Refuses a model or an effort its provider does not offer.
 */
final class DriverSettingRefused extends DomainRefusal
{
    /**
     * Refuses a model the provider runs no model of.
     */
    public static function modelUnknown(string $provider, string $model): self
    {
        return new self('driver.model_unknown', __('core.engine.drivers.accounts.setting_refused.model_unknown', [
            'provider' => $provider,
            'model' => $model,
        ]), 'model');
    }

    /**
     * Refuses an effort the provider has no effort of.
     */
    public static function effortUnknown(string $provider, string $effort): self
    {
        return new self('driver.effort_unknown', __('core.engine.drivers.accounts.setting_refused.effort_unknown', [
            'provider' => $provider,
            'effort' => $effort,
        ]), 'effort');
    }

    /**
     * Refuses to compact at a size the provider does not offer for the model.
     */
    public static function compactWindowUnavailable(string $provider, string $model): self
    {
        $message = __('core.engine.drivers.accounts.setting_refused.compact_window_unavailable', [
            'provider' => $provider,
            'model' => $model,
        ]);

        return new self('driver.compact_window_unavailable', $message, 'compactWindow');
    }
}
