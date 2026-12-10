<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Settings;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Settings\Contracts\SettingsSource as SettingsSourceContract;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Exceptions\SettingHandleUnknown;
use App\Deprecated\Settings\Setting\SettingRegistry;
use App\Deprecated\Settings\SettingsSource;
use Tests\Fixtures\Domains\Reviews\ReviewsDomain;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;
use Tests\Deprecated\Support\CountsQueries;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The reader gives each setting its stored override or its default without an actor, reads each owner's record once
 * per request, reads a group that can be switched off only as a whole, and never turns a failure into a default.
 */
#[TestsMachinery(SettingsSource::class)]
final class SettingsSourceTest extends TestCase
{
    use CountsQueries;
    use RefreshHookDatabase;

    private SettingRegistry $registry;

    private CoreSettingCatalogue $core;

    private ReviewSetting $reviews;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registry = DomainRegistry::from([ReviewsDomain::class])->settingDeclarations(new CoreSettingCatalogue());
        $this->app->instance(SettingRegistry::class, $this->registry);
        $this->core = $this->registry->definition('Core');
        $this->reviews = $this->registry->definition('Reviews');
    }

    public function test_a_setting_built_outside_the_registered_definition_is_unknown(): void
    {
        $this->expectException(SettingHandleUnknown::class);

        $this->resolver()->integer(IntegerSetting::make('retry_limit', 'Retry limit', 3));
    }

    /**
     * The reader of a new request or job.
     */
    private function resolver(): SettingsSource
    {
        $this->app->forgetScopedInstances();
        $resolver = $this->app->make(SettingsSourceContract::class);
        $this->assertInstanceOf(SettingsSource::class, $resolver);

        return $resolver;
    }
}
