<?php

declare(strict_types=1);

namespace App\Engine\Settings\Events;

/**
 * A setting got a value of its own, or went back to its default.
 */
final readonly class SettingUpdated implements SettingEvent
{
    public function __construct(public string $key) {}
}
