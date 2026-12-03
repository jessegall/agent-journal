<?php

declare(strict_types=1);

namespace App\Settings;

use App\Settings\Contracts\SettingsLookup;
use Illuminate\Container\Container;

/**
 * Hands out the settings reader of the request or job running now. An object that outlives one request, such as a
 * state factory, keeps this instead of a reader, so each request reads its own settings.
 */
final readonly class CurrentSettingsLookup
{
    public function resolver(): SettingsLookup
    {
        return Container::getInstance()->make(SettingsLookup::class);
    }
}
