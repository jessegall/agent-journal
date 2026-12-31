<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Settings\SettingDeclaration;
use App\Engine\Settings\SettingDeclarationRegistry;
use App\Http\Layouts\Settings\JournalSectionRegistry;
use Domain\Machines\Http\Settings\MachinesSection;
use Domain\Machines\MachinesDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalSectionRegistry::class)]
final class JournalSectionRegistryTest extends EngineTestCase
{
    public function test_every_setting_shows_on_a_page(): void
    {
        config(['app.env' => 'local']);

        $this->actingOwner();

        $sections = $this->app->make(JournalSectionRegistry::class);
        $groups = [...array_values($sections->all()), ...array_values($sections->diagnostics())];
        $ofDomains = [...$this->keysOfDomains(), ...$this->levelKeys()];

        $unseen = array_filter(
            $this->app->make(SettingDeclarationRegistry::class)->all(),
            static fn (SettingDeclaration $setting): bool => ! in_array($setting->key, $ofDomains, true)
                && ! in_array($setting->group, $groups, true),
        );

        $this->assertSame([], array_column($unseen, 'key'), 'A setting needs a group of its page, or a domain.');
    }

    public function test_a_section_that_holds_the_settings_of_a_domain_is_found_by_that_domain(): void
    {
        $this->actingOwner();

        $held = $this->app->make(JournalSectionRegistry::class)->holdingDomains();

        $this->assertSame([MachinesDomain::class], array_keys($held));
        $this->assertInstanceOf(MachinesSection::class, $held[MachinesDomain::class]);
    }

    /**
     * The keys of the level and the hardest task of each model, which the page of tasks shows for each driver.
     *
     * @return list<string>
     */
    private function levelKeys(): array
    {
        $models = array_merge(...array_map(
            static fn (AccountProvider $provider): array => $provider->models()->leveled(),
            array_values($this->app->make(AccountProviderRegistry::class)->all()),
        ));

        return [
            ...array_map(static fn (DriverModel $model): string => $model->levelSetting()->key, $models),
            ...array_map(static fn (DriverModel $model): string => $model->reachSetting()->key, $models),
        ];
    }

    /**
     * The keys of the settings that show on the page of a domain.
     *
     * @return list<string>
     */
    private function keysOfDomains(): array
    {
        $domains = $this->app->make(DomainRegistry::class)->domains();

        return array_merge(...array_map(self::keysOf(...), $domains));
    }

    /**
     * The keys of the settings the domain declares.
     *
     * @return list<string>
     */
    private static function keysOf(Domain $domain): array
    {
        return array_column($domain->settings(), 'key');
    }
}
