<?php

declare(strict_types=1);

namespace Tests\Unit\Settings;

use App\Settings\CoreSettingCatalogue;
use App\Settings\Declarations\SettingGroup;
use App\Settings\Declarations\StringSetting;
use App\Settings\Declarations\ToggleGroup;
use App\Settings\Exceptions\SettingDeclarationInvalid;
use App\Settings\Exceptions\SettingHandleUnknown;
use App\Settings\Setting\SettingRegistry;
use Tests\Fixtures\Domains\Library\LibrarySetting;
use Tests\Fixtures\Settings\SettingsList;
use Tests\TestCase;

/**
 * The settings registry checks every owner's declarations together and knows a setting only as the exact object its
 * owner registered.
 */
final class SettingRegistryTest extends TestCase
{
    public function test_each_registered_setting_resolves_to_its_owner_and_key(): void
    {
        $core = new CoreSettingCatalogue();
        $library = new LibrarySetting();
        $registry = SettingRegistry::from(['Core' => $core, 'Library' => $library]);

        $this->assertSame(
            ['Core', 'display_name'],
            [$registry->ownerOf($core->displayName)->owner, $registry->ownerOf($core->displayName)->key],
        );
        $this->assertSame(
            ['Library', 'greeting'],
            [$registry->ownerOf($library->greeting)->owner, $registry->ownerOf($library->greeting)->key],
        );
        $this->assertSame('service', $registry->ownerOf($library->service)->key);
        $this->assertSame($library, $registry->definition('Library'));
    }

    public function test_a_group_key_used_by_a_plain_and_a_toggle_group_is_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage(SettingDeclarationInvalid::groupTwice('Library', 'service')->getMessage());

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'Library' => new SettingsList([
            SettingGroup::make('service', 'Desk', []),
            ToggleGroup::make('service', 'Desk', true, []),
        ])]);
    }

    public function test_a_setting_in_a_plain_and_a_toggle_group_is_refused(): void
    {
        $greeting = StringSetting::make('greeting', 'Greeting', 'Hi');

        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage(SettingDeclarationInvalid::settingTwice('Library', 'greeting')->getMessage());

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'Library' => new SettingsList([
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

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'core' => new LibrarySetting()]);
    }

    public function test_core_must_come_first(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);

        SettingRegistry::from(['Library' => new LibrarySetting(), 'Core' => new CoreSettingCatalogue()]);
    }

    public function test_two_owners_differing_only_in_case_are_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage('library');

        SettingRegistry::from(
            ['Core' => new CoreSettingCatalogue(), 'Library' => new LibrarySetting(), 'library' => new SettingsList([])],
        );
    }

    public function test_one_definition_class_for_two_owners_is_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage('Shelves');

        SettingRegistry::from(
            ['Core' => new CoreSettingCatalogue(), 'Library' => new LibrarySetting(), 'Shelves' => new LibrarySetting()],
        );
    }

    public function test_a_key_in_two_groups_is_refused_with_owner_and_key(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage(SettingDeclarationInvalid::settingTwice('Library', 'greeting')->getMessage());

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'Library' => new SettingsList([
            SettingGroup::make('service', 'Desk', [StringSetting::make('greeting', 'Greeting', 'Hi')]),
            SettingGroup::make('door', 'Door', [StringSetting::make('greeting', 'Greeting', 'Hi')]),
        ])]);
    }

    public function test_a_group_key_twice_is_refused(): void
    {
        $this->expectException(SettingDeclarationInvalid::class);
        $this->expectExceptionMessage('service');

        SettingRegistry::from(['Core' => new CoreSettingCatalogue(), 'Library' => new SettingsList([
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
            SettingDeclarationInvalid::tooManySettings('Library', SettingRegistry::SETTINGS_PER_OWNER)->getMessage(),
        );

        SettingRegistry::from(
            [
                'Core' => new CoreSettingCatalogue(),
                'Library' => new SettingsList([SettingGroup::make('many', 'Many', $settings)]),
            ],
        );
    }

    public function test_the_journal_name_shows_the_installer_s_choice_until_the_owner_saves_another(): void
    {
        $core = new CoreSettingCatalogue([], 'Orchard');

        $this->assertSame('Orchard', $core->displayName->defaultValue);
    }
}
