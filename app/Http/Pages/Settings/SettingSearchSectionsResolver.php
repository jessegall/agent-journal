<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Support\DomainSwitchReader;
use App\Http\Layouts\Settings\JournalSectionRegistry;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\DomainSettingsAddress;
use Override;

/**
 * Every section of the settings the search in the header looks through: the journal's own sections with their
 * settings, then every domain by its name with its switch and, while it runs, its settings.
 *
 * @implements PageResolver<list<SettingSearchSectionData>>
 */
final readonly class SettingSearchSectionsResolver implements PageResolver
{
    public function __construct(
        private Settings $settings,
        private DomainRegistry $domains,
        private DomainSwitchReader $switches,
        private JournalSectionRegistry $journalSections,
    ) {}

    /**
     * The journal's own sections, then the domains in the order of their names.
     *
     * @return list<SettingSearchSectionData>
     */
    #[Override]
    public function resolve(): array
    {
        $sections = $this->journalSections->all();
        $journalSections = array_map($this->journalSectionOf(...), array_keys($sections), $sections);
        $domainSections = array_map($this->domainSectionOf(...), $this->domains->switchableByTitle());

        return [...$journalSections, ...$domainSections];
    }

    /**
     * One of the journal's own sections, by the name of its page's route, with its settings.
     */
    private function journalSectionOf(string $routeName, SettingGroup $group): SettingSearchSectionData
    {
        return SettingSearchSectionData::from([
            'title' => $group->label(),
            'groupLabel' => __('core.pages.settings.search.journal_label'),
            'href' => route($routeName),
            'settings' => $this->settings->ofGroup($group),
        ]);
    }

    /**
     * What a domain is called in the search: an extension, or a part of the journal.
     */
    private function groupLabelOf(Domain $domain): string
    {
        if (DomainFolder::isPackage($domain)) {
            return __('core.pages.settings.search.extension_label');
        }

        return __('core.pages.settings.search.domain_label');
    }

    /**
     * A domain with its switch, and its settings while it runs.
     */
    private function domainSectionOf(Domain $domain): SettingSearchSectionData
    {
        return SettingSearchSectionData::from([
            'title' => $domain->title(),
            'groupLabel' => $this->groupLabelOf($domain),
            'href' => DomainSettingsAddress::of($domain),
            'settings' => $this->settings->ofDomain($domain),
            'domainSwitch' => $this->switches->of($domain),
        ]);
    }
}
