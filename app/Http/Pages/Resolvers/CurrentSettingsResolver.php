<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Http\Pages\Resolver;
use App\Settings\Contracts\SettingsRepository;
use Closure;

/**
 * @extends Resolver<SettingsRepository>
 */
final class CurrentSettingsResolver extends Resolver
{
    /**
     * @param  Closure(): SettingsRepository  $settings
     */
    public function __construct(private readonly Closure $settings) {}

    public function resolve(): SettingsRepository
    {
        return ($this->settings)();
    }
}
