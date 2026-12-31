<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\DomainRegistry;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\DomainSwitches\Jobs\ReloadServer;
use App\Engine\Settings\SettingDeclaration;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Layouts\Settings\JournalSectionRegistry;
use App\Http\Pages\Settings\DomainSettingsPage;
use Closure;
use Domain\Memory\MemoryDomain;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DomainSettingsPage::class)]
final class DomainSettingsPageTest extends EngineTestCase
{
    public function test_a_domain_that_is_on_shows_its_switch_and_its_settings(): void
    {
        $this->actor();

        $notice = __('core.pages.settings.domain_switch.switched_off', ['label' => __('memory.domain.title')]);

        $values = [
            'domain' => 'memory',
            'isOn' => 0,
            'notice' => $notice,
        ];

        $href = ReaderActionAddress::withoutRecord(UpdateDomainSwitchCommand::class, $values);

        $this->get(route('settings.domains.show', 'memory'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('section.key', 'memory')
            ->where('section.title', __('memory.domain.title'))
            ->where('section.line', __('memory.domain.description'))
            ->where('section.settings', self::holdsMemorySettings(...))
            ->where('section.settingsLabel', __('core.pages.settings.domain.settings_label'))
            ->where('sectionComponent.path', 'pages/settings/partials/DomainSwitch')
            ->where('domainSwitch.label', __('memory.domain.title'))
            ->where('domainSwitch.isCore', false)
            ->where('domainSwitch.isOn', true)
            ->where('domainSwitch.line', trans_choice('core.pages.settings.domain_switch.off_line', 0, ['names' => '']))
            ->where('domainSwitch.action.href', $href)
            ->where('domainSwitch.action.method', 'post')
            ->where('sectionGroups.1.links', self::marksLinkTo('memory'))
            ->etc());
    }

    public function test_the_address_a_domain_had_before_leads_on_to_the_one_it_chose(): void
    {
        $this->actor();

        $this->get('/settings/domains/journal-links')->assertRedirect('/settings/domains/shared-chats');

        $this->get('/settings/domains/shared-chats')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('section.title', __('journal-links.domain.title'))
            ->etc());
    }

    public function test_a_domain_with_a_section_of_its_own_has_one_page_while_it_is_on(): void
    {
        $this->actor();

        $this->get('/settings/domains/machines')->assertRedirect('/settings/machines');

        $this->switchOff('machines');

        $this->get('/settings/domains/machines')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('section.title', __('machines.domain.title'))
            ->where('domainSwitch.isOn', false)
            ->where('sectionGroups.1.links', self::marksLinkTo('machines'))
            ->etc());
    }

    public function test_settings_with_a_group_of_their_own_show_below_the_domains_own_ones(): void
    {
        $this->actor();

        $this->get(route('settings.domains.show', 'agents'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('section.settings', 9)
            ->has('section.groups', 1)
            ->where('section.groups.0.title', __('core.engine.settings.group.disposable_agents.label'))
            ->where('section.groups.0.line', __('core.engine.settings.group.disposable_agents.line'))
            ->has('section.groups.0.settings', 3)
            ->where('section.groups.0.settings.1.value', 'automatic')
            ->where('section.groups.0.settings.1.choices.0.value', 'automatic')
            ->etc());
    }

    public function test_the_domains_group_lists_every_domain_by_its_name(): void
    {
        $this->actor();

        $held = $this->app->make(JournalSectionRegistry::class)->holdingDomains();
        $count = count($this->app->make(DomainRegistry::class)->listed()) - count($held);

        $this->get(route('settings.domains.show', 'memory'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sectionGroups.1.label', __('core.pages.settings.groups.domains'))
            ->has('sectionGroups.1.links', $count)
            ->where('sectionGroups.1.links', self::isSortedByLabel(...))
            ->etc());
    }

    public function test_switching_off_a_domain_names_the_domains_that_go_off_with_it(): void
    {
        $this->actor();

        $names = implode(', ', [
            __('profiles.domain.title'),
            __('delegation.domain.title'),
            __('terminals.domain.title'),
        ]);

        $line = trans_choice('core.pages.settings.domain_switch.off_line', 3, ['names' => $names]);
        $title = __('core.pages.settings.domain_switch.confirm_title', ['label' => __('notifications.domain.title')]);

        $this->get(route('settings.domains.show', 'notifications'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('domainSwitch.isOn', true)
            ->where('domainSwitch.line', $line)
            ->where('domainSwitch.confirmTitle', $title)
            ->etc());
    }

    public function test_a_core_domain_has_no_switch_and_is_always_on(): void
    {
        $this->actor();

        $this->get(route('settings.domains.show', 'agents'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('section.title', __('agents.domain.title'))
            ->where('section.line', __('agents.domain.description'))
            ->where('domainSwitch.isCore', true)
            ->where('domainSwitch.alwaysOnLabel', __('core.pages.settings.domain_switch.always_on_label'))
            ->where('domainSwitch.line', __('core.pages.settings.domain_switch.always_on'))
            ->etc());
    }

    public function test_a_switched_off_domain_still_opens_and_names_the_domains_that_come_on_with_it(): void
    {
        $this->actor();

        $this->switchOff('notifications');

        $names = implode(', ', [
            __('notifications.domain.title'),
            __('profiles.domain.title'),
        ]);

        $line = trans_choice('core.pages.settings.domain_switch.on_line', 2, ['names' => $names]);
        $notice = __('core.pages.settings.domain_switch.switched_on', ['label' => __('terminals.domain.title')]);

        $this->get(route('settings.domains.show', 'terminals'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('section.title', __('terminals.domain.title'))
            ->where('domainSwitch.isOn', false)
            ->where('domainSwitch.line', $line)
            ->where('domainSwitch.action.href', fn (string $href): bool => str_contains($href, rawurlencode($notice)))
            ->etc());
    }

    public function test_a_switched_off_domain_shows_no_settings(): void
    {
        $this->actor();

        $this->switchOff('memory');

        $this->get(route('settings.domains.show', 'memory'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('domainSwitch.isOn', false)
            ->where('section.settings', [])
            ->etc());
    }

    public function test_an_unknown_domain_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/settings/domains/nothing-here')->assertNotFound();
    }

    /**
     * Switches the domain off, and has the journal read its domains again as a new worker would.
     */
    private function switchOff(string $domain): void
    {
        Bus::fake([ReloadServer::class]);

        $this->app->forgetInstance(CommandBus::class);

        $data = UpdateDomainSwitchData::new(false);

        $this->dispatch(new UpdateDomainSwitchCommand($domain, $data));

        $this->restartDomains();
    }

    /**
     * Whether the section holds the Memory domain's settings, in the order it declares them.
     *
     * @param  Collection<int, array<string, mixed>>  $settings
     * @return bool
     */
    private static function holdsMemorySettings(Collection $settings): bool
    {
        $keys = array_map(self::keyOf(...), new MemoryDomain()->settings());

        return $settings->pluck('key')->all() === $keys;
    }

    /**
     * The key of a declared setting.
     */
    private static function keyOf(SettingDeclaration $declaration): string
    {
        return $declaration->key;
    }

    /**
     * Whether the link to the domain is the one marked as open.
     *
     * @param  string  $domain
     * @return Closure(Collection<int, array<string, mixed>>): bool
     */
    private static function marksLinkTo(string $domain): Closure
    {
        $href = route('settings.domains.show', $domain);

        return static fn (Collection $links): bool => $links->where('isCurrent', true)->pluck('href')->all() === [$href];
    }

    /**
     * Whether the links stand in the order of their labels.
     *
     * @param  Collection<int, array<string, mixed>>  $links
     * @return bool
     */
    private static function isSortedByLabel(Collection $links): bool
    {
        $labels = $links->pluck('label')->all();
        $sorted = $labels;

        sort($sorted);

        return $labels === $sorted;
    }
}
