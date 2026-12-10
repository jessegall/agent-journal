<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Settings\Contracts\SettingsSource;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<SettingsSource>
 */
#[Scoped]
final class CurrentSettingsDataResolver extends PageDataResolver
{
    /**
     * @param  Closure(): SettingsSource  $settings
     */
    private function __construct(private readonly Closure $settings) {}

    /**
     * @param  Closure(): SettingsSource  $settings
     */
    public static function forSettings(Closure $settings): self
    {
        return self::construct(settings: $settings);
    }

    protected function resolveValue(): SettingsSource
    {
        return ($this->settings)();
    }
}
