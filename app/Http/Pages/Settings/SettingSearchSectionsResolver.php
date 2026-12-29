<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Layouts\Settings\JournalSectionRegistry;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\BundledExtensionReader;
use App\Http\Support\DomainSettingsAddress;
use App\Http\Support\DomainSwitchReader;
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
        private BundledExtensionReader $bundles,
    ) {}

    /**
     * The journal's own sections, then the domains in the order of their names, then those of extensions of several.
     *
     * @return list<SettingSearchSectionData>
     */
    #[Override]
    public function resolve(): array
    {
        $sections = $this->journalSections->all();
        $journalSections = array_map($this->journalSectionOf(...), array_keys($sections), $sections);
        $domainSections = array_map($this->domainSectionOf(...), $this->domains->switchableByTitle());

        $bundled = array_map($this->bundleSectionsOf(...), $this->bundles->all());

        return [...$journalSections, ...$domainSections, ...array_merge([], ...$bundled)];
    }

    /**
     * Each running domain of an extension of several, found on the extension's page.
     *
     * @param  Extension  $extension
     * @return list<SettingSearchSectionData>
     */
    private function bundleSectionsOf(Extension $extension): array
    {
        $href = route('settings.extensions.show', ['extension' => $extension->id]);

        $running = array_filter(
            $this->switches->domainsOfExtension($extension),
            fn (Domain $domain): bool => $this->domains->runs($domain::class),
        );

        return array_values(array_map(
            fn (Domain $domain): SettingSearchSectionData => SettingSearchSectionData::from([
                'title' => $domain->title(),
                'groupLabel' => __('core.pages.settings.search.extension_label'),
                'href' => $href,
                'settings' => $this->settings->ofDomain($domain),
            ]),
            $running,
        ));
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
