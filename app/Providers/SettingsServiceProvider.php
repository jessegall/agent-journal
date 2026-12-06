<?php

declare(strict_types=1);

namespace App\Providers;

use App\Access\Contracts\PolicyCatalogue;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Http\Pages\Resolvers\CurrentSettingsResolver;
use App\Settings\ClosedSettingsAccess;
use App\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Settings\Contracts\SettingsAccessPolicy;
use App\Settings\Contracts\SettingsCatalogue as SettingsCatalogueContract;
use App\Settings\Contracts\SettingsRepository as SettingsResolverContract;
use App\Settings\Policies\SettingPolicy;
use App\Settings\Repositories\SettingsRepository;
use App\Settings\Setting\SettingCodec;
use App\Settings\Setting\SettingCommandFactory;
use App\Settings\Setting\SettingsCatalogue;
use Illuminate\Container\Container;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the settings services; access is refused to everyone unless another provider binds its own policy.
 */
final class SettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SettingCommandsContract::class, SettingCommandFactory::class);
        $this->app->bindIf(SettingsAccessPolicy::class, ClosedSettingsAccess::class);
        $this->app->singleton(SettingCodec::class);
        // One reader per request or job, so each owner's record is read once there; the writer forgets what it changes.
        $this->app->scoped(SettingsRepository::class);
        $this->app->alias(SettingsRepository::class, SettingsResolverContract::class);

        $this->app->bind(CurrentSettingsResolver::class, self::currentSettingsResolver(...));

        $this->app->scoped(SettingsCatalogueContract::class, SettingsCatalogue::class);
    }

    public function boot(PolicyCatalogue $policies): void
    {
        $policies->register('Core', new PolicyDefinition(
            SettingPolicy::class,
            [AccessType::Edit],
        ));
    }

    private static function currentSettingsResolver(): CurrentSettingsResolver
    {
        return CurrentSettingsResolver::forSettings(self::settings(...));
    }

    private static function settings(): SettingsResolverContract
    {
        return Container::getInstance()->make(SettingsResolverContract::class);
    }
}
