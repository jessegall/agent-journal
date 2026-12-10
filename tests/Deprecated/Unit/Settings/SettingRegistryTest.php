<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Settings;

use App\Deprecated\Settings\CoreSettingCatalogue;
use App\Deprecated\Settings\Declarations\SettingGroup;
use App\Deprecated\Settings\Declarations\StringSetting;
use App\Deprecated\Settings\Declarations\ToggleGroup;
use App\Deprecated\Settings\Exceptions\SettingDeclarationInvalid;
use App\Deprecated\Settings\Exceptions\SettingHandleUnknown;
use App\Deprecated\Settings\Setting\SettingRegistry;
use Tests\Fixtures\Domains\SettingDeclaration\GreetingDefinition;
use Tests\Fixtures\Settings\SettingsList;
use Tests\Deprecated\TestCase;

/**
 * The settings registry checks every owner's declarations together and knows a setting only as the exact object its
 * owner registered.
 */
final class SettingRegistryTest extends TestCase
{
    public function test_each_registered_setting_resolves_to_its_owner_and_key(): void
    {
        $core = new CoreSettingCatalogue();
        $declaration = new GreetingDefinition();
        $registry = SettingRegistry::from(['Core' => $core, 'SettingDeclaration' => $declaration]);

        $this->assertSame(
            ['Core', 'display_name'],
            [$registry->ownerOf($core->displayName)->owner, $registry->ownerOf($core->displayName)->key],
        );
        $this->assertSame(
            ['SettingDeclaration', 'greeting'],
            [$registry->ownerOf($declaration->greeting)->owner, $registry->ownerOf($declaration->greeting)->key],
        );
        $this->assertSame('service', $registry->ownerOf($declaration->service)->key);
        $this->assertSame($declaration, $registry->definition('SettingDeclaration'));
    }

    public function test_a_group_key_used_by_a_plain_and_a_toggle_group_is_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage(SettingDeclarationInvalid::groupTwice('SettingDeclaration', 'service')->getMessage());

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'SettingDeclaration' => new SettingsList([
            SettingGroup::make('service', 'Desk', []),
            ToggleGroup::make('service', 'Desk', true, []),
        ])]);
    }

    public function test_a_setting_in_a_plain_and_a_toggle_group_is_refused(): void
    {
        $greeting = StringSetting::make('greeting', 'Greeting', 'Hi');

        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage(SettingDeclarationInvalid::settingTwice('SettingDeclaration', 'greeting')->getMessage());

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'SettingDeclaration' => new SettingsList([
            SettingGroup::make('service', 'Desk', [$greeting]),
            ToggleGroup::make('door', 'Door', true, [$greeting]),
        ])]);
    }

    public function test_a_setting_from_another_instance_is_unknown(): void
    {
        $registry = SettingRegistry::from(['Core' => new CoreSettingCatalogue()]);

        $this->expectException(SettingHandleUnknown::class);
        $this->expectExceptionMessage('display_name');

        $registry->ownerOf(new CoreSettingCatalogue()->displayName);
    }

    public function test_an_owner_named_core_in_another_case_is_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage('core');

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'core' => new GreetingDefinition()]);
    }

    public function test_core_must_come_first(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);

        SettingRegistry::from(['SettingDeclaration' => new GreetingDefinition(), 'Core' => new CoreSettingCatalogue()]);
    }

    public function test_two_owners_differing_only_in_case_are_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage('settingdeclaration');

        SettingRegistry::from(
            ['Core' => new CoreSettingCatalogue(), 'SettingDeclaration' => new GreetingDefinition(), 'settingdeclaration' => new SettingsList([])],
        );
    }

    public function test_one_definition_class_for_two_owners_is_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage('Shelves');

        SettingRegistry::from(
            ['Core' => new CoreSettingCatalogue(), 'SettingDeclaration' => new GreetingDefinition(), 'Shelves' => new GreetingDefinition()],
        );
    }

    public function test_a_key_in_two_groups_is_refused_with_owner_and_key(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage(SettingDeclarationInvalid::settingTwice('SettingDeclaration', 'greeting')->getMessage());

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'SettingDeclaration' => new SettingsList([
            SettingGroup::make('service', 'Desk', [StringSetting::make('greeting', 'Greeting', 'Hi')]),
            SettingGroup::make('door', 'Door', [StringSetting::make('greeting', 'Greeting', 'Hi')]),
        ])]);
    }

    public function test_a_group_key_twice_is_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage('service');

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'SettingDeclaration' => new SettingsList([
            SettingGroup::make('service', 'Desk', []),
            SettingGroup::make('service', 'Desk', []),
        ])]);
    }

    public function test_settings_past_the_limit_per_owner_are_refused(): void
    {
        $settings = array_map(
            fn (int $number) => StringSetting::make("setting_{$number}", 'Setting', ''),
            range(1, SettingRegistry::SETTINGS_PER_OWNER + 1),
        );

        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage(
            SettingDeclarationInvalid::tooManySettings('SettingDeclaration', SettingRegistry::SETTINGS_PER_OWNER)->getMessage(),
        );

        SettingRegistry::from(
            [
                'Core' => new CoreSettingCatalogue(),
                'SettingDeclaration' => new SettingsList([SettingGroup::make('many', 'Many', $settings)]),
            ],
        );
    }

    public function test_the_journal_name_shows_the_installer_s_choice_until_the_owner_saves_another(): void
    {
        $core = new CoreSettingCatalogue([], 'Orchard');

        $this->assertSame('Orchard', $core->displayName->defaultValue);
    }
}
