<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Exceptions;

use RuntimeException;

/**
 * Refuses a model or an effort its provider does not offer.
 */
final class DriverSettingRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * Refuses a model the provider runs no model of.
     */
    public static function modelUnknown(string $provider, string $model): self
    {
        return new self('driver.model_unknown', "The {$provider} provider runs no model named {$model}.");
    }

    /**
     * Refuses an effort the provider has no effort of.
     */
    public static function effortUnknown(string $provider, string $effort): self
    {
        return new self('driver.effort_unknown', "The {$provider} provider has no effort named {$effort}.");
    }
}
