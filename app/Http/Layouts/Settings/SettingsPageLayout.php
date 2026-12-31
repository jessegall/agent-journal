<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Attributes\DataResolver;
use App\Http\Data\SectionLinkData;
use App\Http\Data\SectionLinkGroupData;
use App\Http\Pages\Contracts\SettingsSection;
use App\Http\Pages\PageObject;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Pages\Settings\SettingSearchSectionData;
use App\Http\Pages\Settings\SettingSearchSectionsResolver;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use App\Http\Support\BundledExtensionReader;
use App\Http\Support\DomainSettingsAddress;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object of one section of the settings: a link to every section beside it, the journal's own sections and
 * every domain, the open section's settings with their labels, values and defaults and the panels it offers beside it,
 * and every section's settings for the search in the header.
 */
abstract class SettingsPageLayout extends PageObject implements Screen
{
    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    #[Hidden, FromContainer(Settings::class)]
    public Settings $settings;

    #[Hidden, FromContainer(DomainRegistry::class)]
    public DomainRegistry $domains;

    #[Hidden, FromContainer(JournalSectionRegistry::class)]
    public JournalSectionRegistry $journalSections;

    #[Hidden, FromContainer(BundledExtensionReader::class)]
    public BundledExtensionReader $bundles;

    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => __('core.pages.settings.title'));
    }

    /**
     * The open section: its title, its line and its settings.
     */
    #[Computed]
    public LiveProp|SettingGroupData $section {
        get => DataResolver::liveReadOf($this->openSection(...), $this->sectionSignals());
    }

    /**
     * The links to every section in labelled groups, the open one marked, and to the setups.
     *
     * @var list<SectionLinkGroupData>
     */
    #[Computed, DataCollectionOf(SectionLinkGroupData::class)]
    public ClosureLazy|array $sectionGroups {
        get => Lazy::closure($this->sectionGroupsOf(...));
    }

    /**
     * What the open section shows at the right of its title; none for a section without it.
     *
     * @var ClosureLazy|Option<PageComponentData>
     */
    #[Computed]
    public ClosureLazy|Option $sectionHeaderComponent {
        get => DataResolver::lazyReadOf($this->sectionHeader(...));
    }

    /**
     * What the open section shows above its settings; none for a section with only its settings.
     *
     * @var ClosureLazy|Option<PageComponentData>
     */
    #[Computed]
    public ClosureLazy|Option $sectionComponent {
        get => DataResolver::lazyReadOf($this->sectionContent(...));
    }

    /**
     * What the open section shows between its own content and its settings; none for a section without it.
     *
     * @var ClosureLazy|Option<PageComponentData>
     */
    #[Computed]
    public ClosureLazy|Option $sectionBlockComponent {
        get => DataResolver::lazyReadOf($this->sectionBlock(...));
    }

    /**
     * What the open section shows below its settings; none for a section without it.
     *
     * @var ClosureLazy|Option<PageComponentData>
     */
    #[Computed]
    public ClosureLazy|Option $sectionFooterComponent {
        get => DataResolver::lazyReadOf($this->sectionFooter(...));
    }

    /**
     * The hidden words beside the mark of a setting a user changed.
     */
    #[Computed]
    public ClosureLazy|string $changedLabel {
        get => Lazy::closure(fn (): string => __('core.pages.settings.changed_label'));
    }

    /**
     * The hidden words while a setting's value is saved.
     */
    #[Computed]
    public ClosureLazy|string $savingLabel {
        get => Lazy::closure(fn (): string => __('core.pages.settings.saving_label'));
    }

    /**
     * The hidden words once a setting's value is saved.
     */
    #[Computed]
    public ClosureLazy|string $savedLabel {
        get => Lazy::closure(fn (): string => __('core.pages.settings.saved_label'));
    }

    /**
     * The label of the search in the page's header, which searches every section.
     */
    #[Computed]
    public ClosureLazy|string $searchLabel {
        get => Lazy::closure(fn (): string => __('core.pages.settings.search_label'));
    }

    /**
     * The label of the button that clears the search.
     */
    #[Computed]
    public ClosureLazy|string $clearSearchLabel {
        get => Lazy::closure(fn (): string => __('core.pages.settings.clear_search_label'));
    }

    /**
     * The label of the link from a section's search results to the section.
     */
    #[Computed]
    public ClosureLazy|string $openSectionLabel {
        get => Lazy::closure(fn (): string => __('core.pages.settings.open_section_label'));
    }

    /**
     * Every section with its settings, for the search in the page's header; read on its first keystroke.
     *
     * @var list<SettingSearchSectionData>
     */
    #[DataCollectionOf(SettingSearchSectionData::class)]
    #[DataResolver(SettingSearchSectionsResolver::class)]
    public OptionalProp|array $searchSections;

    /**
     * What the page says when the open section has no settings.
     */
    #[Computed]
    public ClosureLazy|string $emptyText {
        get => Lazy::closure(fn (): string => __('core.pages.settings.empty_text'));
    }

    /**
     * The panel beside the open section, with the panels the section offers as its tabs.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure($this->panelOf(...));
    }

    /**
     * The settings page under the app's pages.
     */
    #[Override]
    final public function component(): string
    {
        return 'settings/Index';
    }

    /**
     * The open section: its key, its title, its line and its settings.
     */
    abstract protected function openSection(): SettingGroupData;

    /**
     * The event groups after which the open section is read again; none while only a change of a setting changes it.
     *
     * @return list<class-string>
     */
    protected function sectionSignals(): array
    {
        return [];
    }

    /**
     * The address of the open section, whose link the sidebar marks.
     */
    abstract protected function openHref(): string;

    /**
     * The component the open section shows at the right of its title; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function sectionHeader(): Option
    {
        return None::create();
    }

    /**
     * The component the open section shows above its settings; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function sectionContent(): Option
    {
        return None::create();
    }

    /**
     * The component the open section shows between its own content and its settings; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function sectionBlock(): Option
    {
        return None::create();
    }

    /**
     * The component the open section shows below its settings; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function sectionFooter(): Option
    {
        return None::create();
    }

    /**
     * The panel the page has open; none for the section alone.
     *
     * @return Option<class-string>
     */
    protected function openPanelPage(): Option
    {
        return None::create();
    }

    /**
     * The tabs of the panels the open section offers beside it; none by default.
     *
     * @return list<ChildScreenTabData>
     */
    protected function panelTabs(): array
    {
        return [];
    }

    /**
     * The groups of links: the journal's own sections, then every domain without a section among those by its name, then
     * the extensions, then the sections that show what the journal is doing.
     *
     * @return list<SectionLinkGroupData>
     */
    private function sectionGroupsOf(): array
    {
        $journalLinks = [
            ...$this->sectionLinksOf($this->journalSections->all()),
            ...array_map($this->addedLinkOf(...), $this->journalSections->added()),
            ...$this->sectionLinksOf($this->journalSections->closing()),
        ];

        $switchable = $this->domains->switchableByTitle();
        $extensions = array_filter($switchable, DomainFolder::isPackage(...));
        $held = $this->domains->domainsOf(array_keys($this->journalSections->holdingDomains()));
        $own = array_udiff($switchable, $extensions, $held, self::compareByClass(...));
        $domainLinks = array_values(array_map($this->domainLinkOf(...), $own));

        $extensionLinks = [
            ...array_map($this->domainLinkOf(...), array_values($extensions)),
            ...array_map($this->bundleLinkOf(...), $this->bundles->all()),
        ];

        $diagnosticLinks = $this->sectionLinksOf($this->journalSections->diagnostics());

        $extensionGroups = $this->extensionGroups($extensionLinks);

        return [
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.journal'),
                'links' => $journalLinks,
            ]),
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.domains'),
                'links' => $domainLinks,
            ]),
            ...$extensionGroups,
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.diagnostics'),
                'links' => $diagnosticLinks,
            ]),
        ];
    }

    /**
     * Zero for two domains of one class.
     */
    private static function compareByClass(Domain $one, Domain $other): int
    {
        return strcmp($one::class, $other::class);
    }

    /**
     * The links to the sections, the open one marked.
     *
     * @param  array<string, SettingGroup>  $sections  each section by the name of its page's route
     * @return list<SectionLinkData>
     */
    private function sectionLinksOf(array $sections): array
    {
        return array_map($this->sectionLinkOf(...), array_keys($sections), $sections);
    }

    /**
     * The link to one of the journal's own sections, by the name of its page's route, marked when it is the open one.
     */
    private function sectionLinkOf(string $routeName, SettingGroup $group): SectionLinkData
    {
        $href = route($routeName);
        $isCurrent = $href === $this->openHref();

        return SectionLinkData::of($group->label(), $href, $isCurrent);
    }

    /**
     * The link to a section a domain added, marked when it is the open one and when it waits for the user.
     */
    private function addedLinkOf(SettingsSection $section): SectionLinkData
    {
        $href = route($section->routeName());
        $isCurrent = $href === $this->openHref();

        return SectionLinkData::of($section->label(), $href, $isCurrent, $section->needsUser());
    }

    /**
     * The link to a domain's page, marked when it is the open one.
     */
    private function domainLinkOf(Domain $domain): SectionLinkData
    {
        $href = DomainSettingsAddress::of($domain);
        $isCurrent = $href === $this->openHref();

        return SectionLinkData::of($domain->title(), $href, $isCurrent);
    }

    /**
     * The link to the page of an extension of several domains, marked when it is the open one.
     */
    private function bundleLinkOf(Extension $extension): SectionLinkData
    {
        $href = route('settings.extensions.show', ['extension' => $extension->id]);
        $isCurrent = $href === $this->openHref();

        return SectionLinkData::of($extension->title->getOrElse($extension->package), $href, $isCurrent);
    }

    /**
     * The panel beside the open section, which closes back to the section alone.
     */
    private function panelOf(): PagePanelData
    {
        return PagePanelData::ofChildScreens(
            'settings',
            __('core.pages.settings.panel_label'),
            $this->panelTabs(),
            $this->openPanelPage(),
            $this->openHref(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('core.pages.settings.title');
    }

    /**
     * The group of links to extensions, when there is any.
     *
     * @param  list<SectionLinkData>  $extensionLinks
     * @return list<SectionLinkGroupData>
     */
    private function extensionGroups(array $extensionLinks): array
    {
        if ($extensionLinks === []) {
            return [];
        }

        return [
            SectionLinkGroupData::from([
                'label' => __('core.pages.settings.groups.extensions'),
                'links' => $extensionLinks,
            ]),
        ];
    }
}
