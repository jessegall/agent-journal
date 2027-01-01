<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\Option;
use App\Engine\Reflection\Reflector;
use App\Engine\Settings\AppEnvironment;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Pages\Contracts\SettingsSection;
use App\Http\Screens\Attributes\SettingsOf;
use App\Http\Support\OwnerCheck;

/**
 * The journal's own sections of the settings, in the order they show, by the name of their page's route: Health only for
 * an owner, Developer only while the journal is developed, and Appearance last.
 */
final readonly class JournalSectionRegistry
{
    public function __construct(
        private AppEnvironment $environment,
        private OwnerCheck $owner,
        private Journal $journal,
    ) {}

    /**
     * Every section the journal shows now.
     *
     * @return array<string, SettingGroup>
     */
    public function all(): array
    {
        $sections = [
            'settings' => SettingGroup::System,
            'settings.resources' => SettingGroup::Resources,
        ];

        if ($this->owner->passes()) {
            $sections['settings.storage'] = SettingGroup::Storage;
            $sections['settings.health'] = SettingGroup::Health;
        }

        if ($this->environment->isDevelopment()) {
            $sections['settings.developer'] = SettingGroup::Developer;
        }

        $sections['settings.appearance'] = SettingGroup::Appearance;

        return $sections;
    }

    /**
     * The sections the domains add to the journal's own ones, for the user to see.
     *
     * @return list<SettingsSection>
     */
    public function added(): array
    {
        $sections = $this->journal->extensions()->implementing(SettingsSection::class)->make();

        return array_values(array_filter($sections, static fn (SettingsSection $section): bool => $section->isShown()));
    }

    /**
     * The added sections that hold all settings of a domain, which has no other page for them.
     *
     * @return array<class-string<Domain>, SettingsSection>
     */
    #[KeyedByName('the class of the domain')]
    public function holdingDomains(): array
    {
        $sections = [];

        foreach ($this->added() as $section) {
            foreach (Reflector::of($section::class)->findAttribute(SettingsOf::class) as $held) {
                $sections[$held->domain] = $section;
            }
        }

        return $sections;
    }

    /**
     * The added section that holds all settings of the domain; none when it has no such page, or the user may not see it.
     *
     * @param  Domain  $domain
     * @return Option<SettingsSection>
     */
    public function sectionHolding(Domain $domain): Option
    {
        $sections = $this->journal->extensions()->implementing(SettingsSection::class)->make();
        $holding = array_find($sections, self::holds(?, $domain));

        return Option::fromValue($holding)
            ->filter(static fn (SettingsSection $section): bool => $section->isShown());
    }

    /**
     * Whether the section is the one page with the settings of the domain.
     */
    private static function holds(SettingsSection $section, Domain $domain): bool
    {
        return Reflector::of($section::class)
            ->findAttribute(SettingsOf::class)
            ->filter(static fn (SettingsOf $held): bool => $held->domain === $domain::class)
            ->isDefined();
    }

    /**
     * The sections that close the journal's own group, after those the domains add: Extensions for an owner.
     *
     * @return array<string, SettingGroup>
     */
    public function closing(): array
    {
        if ($this->owner->passes()) {
            return ['settings.extensions' => SettingGroup::Extensions];
        }

        return [];
    }

    /**
     * The sections that show what the journal is doing: all of them for an owner, and the processes of their own agents
     * for anyone else.
     *
     * @return array<string, SettingGroup>
     */
    #[KeyedByName('the name of the route of the section')]
    public function diagnostics(): array
    {
        $processes = ['settings.processes' => SettingGroup::Processes];

        if (! $this->owner->passes()) {
            return $processes;
        }

        return [
            'settings.system-log' => SettingGroup::SystemLog,
            'settings.request-log' => SettingGroup::RequestLog,
            'settings.services' => SettingGroup::Services,
            ...$processes,
        ];
    }
}
