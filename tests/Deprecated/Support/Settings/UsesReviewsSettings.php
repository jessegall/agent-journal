<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Settings;

use App\Deprecated\Access\AccessConfiguration;
use App\Deprecated\Domains\Bootstrap\Domain\DomainSwitchSetting;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Settings\Contracts\SettingCommandFactory as SettingCommandsContract;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Setting\SettingCommandFactory;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Engine\Reflection\CachedReflectorFactory;
use Tests\Fixtures\Domains\Reviews\ReviewsDomain;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Fixtures\Modules\NumberAllocation\NumberAllocationDomain;
use Tests\Deprecated\Support\TestId;

/**
 * The settings of the Reviews fixture domain alone, their commands, and test user 7 acting as the owner.
 */
trait UsesReviewsSettings
{
    private ReviewSetting $reviews;

    private SettingCommandsContract $commands;

    private string $ownerId;

    protected function setUpUsesReviewsSettings(): void
    {
        $this->holdSettings(DomainRegistry::from([ReviewsDomain::class])->settingDeclarations(new CoreSettingCatalogue()));
        $this->ownerId = TestId::of(7);
        $this->app->instance(AccessConfiguration::class, new AccessConfiguration($this->ownerId));
        $this->journal->actAsUserId(($this->ownerId));
    }

    /**
     * The settings of the installed domains, Reviews and the test modules, with their switches, as the application
     * registers them when the modules are installed beside Reviews.
     */
    private function useSettingsBesideTestModules(): void
    {
        $domains = DomainRegistry::from([
            ...DomainRegistry::installedClasses(base_path()),
            ReviewsDomain::class,
            DispatchFixtureDomain::class,
            NumberAllocationDomain::class,
            NotesDomain::class,
        ]);
        $switches = $domains->domainSwitches($this->app->make(FileService::class));
        $this->app->instance(DomainSwitchSetting::class, $switches);
        $this->holdSettings($domains->settingDeclarations(new CoreSettingCatalogue($switches->groups())));
    }

    /**
     * The given settings and their commands as the only ones registered.
     */
    private function holdSettings(SettingRegistry $registry): void
    {
        $this->app->instance(SettingRegistry::class, $registry);
        $this->reviews = $registry->definition('Reviews');
        $this->commands = new SettingCommandFactory($registry, new CachedReflectorFactory());
    }
}
