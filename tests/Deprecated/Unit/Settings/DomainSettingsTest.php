<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Settings;

use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Http\Navigation\Contracts\GroupDeclaration;
use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\Setting\SettingRegistry;
use Tests\Fixtures\Domains\BadSettings\BadSettingsDomain;
use Tests\Fixtures\Domains\Reviews\ReviewsDomain;
use Tests\Fixtures\Domains\Reviews\Settings\ReviewSetting;
use Tests\Fixtures\Domains\SettingDeclaration\GreetingDefinition;
use Tests\Fixtures\Domains\SettingDeclaration\SettingDeclarationDomain;
use Tests\Deprecated\TestCase;

/**
 * A domain's settings are collected once from its Domain class, registered under the domain's name beside Core's,
 * and the registered definition is the object the container hands out.
 */
final class DomainSettingsTest extends TestCase
{
    public function test_a_domain_declaring_settings_is_registered_under_its_name_built_once(): void
    {
        GreetingDefinition::$built = 0;
        $registry = DomainRegistry::from([SettingDeclarationDomain::class])->settingDeclarations(new CoreSettingCatalogue());

        $this->assertSame(['Core', 'SettingDeclaration'], array_keys($registry->definitions()));
        $this->assertInstanceOf(GreetingDefinition::class, $registry->definition('SettingDeclaration'));
        $this->assertSame(1, GreetingDefinition::$built);
    }

    public function test_a_domain_declaring_every_type_registers_both_types_of_group(): void
    {
        $registry = DomainRegistry::from([ReviewsDomain::class])->settingDeclarations(new CoreSettingCatalogue());
        $reviews = $registry->definition('Reviews');

        $this->assertInstanceOf(ReviewSetting::class, $reviews);

        $actual = array_map(fn (GroupDeclaration $group) => $group->key(), $reviews->groups());
        $this->assertSame(
            ['general', 'review'],
            $actual,
        );

        $this->assertTrue($registry->isInToggleGroup($reviews->reviewMode));
        $this->assertFalse($registry->isInToggleGroup($reviews->title));
        $this->assertSame('Reviews', $registry->ownerOf($reviews->review)->owner);
    }

    public function test_a_domain_with_a_bad_setting_key_stops_registration(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage('Greeting');

        DomainRegistry::from([BadSettingsDomain::class]);
    }

    public function test_the_container_hands_out_the_registered_core_definition(): void
    {
        $registry = $this->app->make(SettingRegistry::class);
        $core = $this->app->make(CoreSettingCatalogue::class);

        $this->assertSame($registry->definition('Core'), $core);
        $this->assertSame('display_name', $registry->ownerOf($core->displayName)->key);
    }
}
