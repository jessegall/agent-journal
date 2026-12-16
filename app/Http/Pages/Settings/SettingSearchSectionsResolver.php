<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Settings;
use App\Http\Layouts\Settings\SettingsPageLayout;
use App\Http\Pages\Contracts\PageResolver;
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
        private DomainSwitchDataResolver $switches,
    ) {}

    /**
     * The journal's own sections, then the domains in the order of their names.
     *
     * @return list<SettingSearchSectionData>
     */
    #[Override]
    public function resolve(): array
    {
        $sections = SettingsPageLayout::JOURNAL_SECTIONS;
        $journalSections = array_map($this->journalSectionOf(...), array_keys($sections), $sections);
        $domainSections = collect($this->domains->listed())->map($this->domainSectionOf(...))->sortBy('title');

        return [
            ...$journalSections,
            ...$domainSections->values()->all(),
        ];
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
            'domainSwitch' => null,
        ]);
    }

    /**
     * A domain with its switch, and its settings while it runs.
     */
    private function domainSectionOf(Domain $domain): SettingSearchSectionData
    {
        $key = DomainRegistry::keyOf($domain);

        return SettingSearchSectionData::from([
            'title' => $domain->title(),
            'groupLabel' => __('core.pages.settings.search.domain_label'),
            'href' => route('settings.domains.show', $key),
            'settings' => $this->settings->ofDomain($domain),
            'domainSwitch' => $this->switches->of($domain),
        ]);
    }
}
