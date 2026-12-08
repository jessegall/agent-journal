<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Settings\Contracts\SettingsRepository;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<SettingsRepository>
 */
#[Scoped]
final class CurrentSettingsDataResolver extends PageDataResolver
{
    /**
     * @param  Closure(): SettingsRepository  $settings
     */
    private function __construct(private readonly Closure $settings) {}

    /**
     * @param  Closure(): SettingsRepository  $settings
     */
    public static function forSettings(Closure $settings): self
    {
        return self::construct(settings: $settings);
    }

    protected function resolveValue(): SettingsRepository
    {
        return ($this->settings)();
    }
}
