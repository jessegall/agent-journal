<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Data\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Settings\ClosedSettingsAccess;
use App\Settings\Contracts\SettingCommands as SettingCommandsContract;
use App\Settings\Contracts\SettingsAccessPolicy;
use App\Settings\Contracts\SettingsCatalogue as SettingsCatalogueContract;
use App\Settings\Contracts\SettingsLookup as SettingsResolverContract;
use App\Settings\Policies\SettingPolicy;
use App\Settings\SettingCodec;
use App\Settings\SettingCommands;
use App\Settings\SettingsCatalogue;
use App\Settings\SettingsLookup;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the settings services; access is refused to everyone unless another provider binds its own policy.
 */
final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SettingCommandsContract::class, SettingCommands::class);
        $this->app->bindIf(SettingsAccessPolicy::class, ClosedSettingsAccess::class);
        $this->app->singleton(SettingCodec::class);
        // One reader per request or job, so each owner's record is read once there; the writer forgets what it changes.
        $this->app->scoped(SettingsLookup::class);
        $this->app->alias(SettingsLookup::class, SettingsResolverContract::class);
        $this->app->scoped(SettingsCatalogueContract::class, SettingsCatalogue::class);
    }

    public function boot(PolicyCatalogue $policies): void
    {
        $policies->register('Core', new PolicyDefinition(
            SettingPolicy::class,
            [AccessType::Edit],
        ));
    }
}
