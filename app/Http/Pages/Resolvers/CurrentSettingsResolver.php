<?php

declare(strict_types=1);

namespace App\Http\Pages\Resolvers;

use App\Http\Pages\Resolver;
use App\Settings\Contracts\SettingsRepository;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<SettingsRepository>
 */
#[Scoped]
final class CurrentSettingsResolver extends Resolver
{
    /**
     * @param  Closure(): SettingsRepository  $settings
     */
    public function __construct(private readonly Closure $settings) {}

    protected function resolveValue(): SettingsRepository
    {
        return ($this->settings)();
    }
}
